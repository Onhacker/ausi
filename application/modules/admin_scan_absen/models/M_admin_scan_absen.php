<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class M_admin_scan_absen extends CI_Model {

    private $tblKaryawan = 'karyawan';
    private $tblAbsensi  = 'absensi_karyawan';
    private $tblSetting  = 'setting_absensi';

    public function get_karyawan_by_token($kode){
        $kode = trim((string)$kode);
        if ($kode === '') return null;

        return $this->db
            ->from($this->tblKaryawan)
            ->where('status', 'aktif')
            ->group_start()
                ->where('qr_token', $kode)
                ->or_where('kode_karyawan', $kode)
            ->group_end()
            ->limit(1)
            ->get()
            ->row();
    }

    public function get_setting(){
        $row = $this->db
            ->where('aktif', 'ya')
            ->order_by('id_setting', 'DESC')
            ->limit(1)
            ->get($this->tblSetting)
            ->row();

        if ($row) return $row;

        $data = [
            'jam_masuk'           => '08:00:00',
            'batas_terlambat'     => '08:15:00',
            'jam_pulang'          => '17:00:00',
            'batas_pulang_cepat'  => '16:30:00',
            'aktif'               => 'ya',
        ];

        $this->db->insert($this->tblSetting, $data);
        return (object)$data;
    }

    public function get_absensi_hari_ini($id_karyawan, $tanggal = null){
        $tanggal = $tanggal ?: date('Y-m-d');
        return $this->db
            ->where('id_karyawan', (int)$id_karyawan)
            ->where('tanggal', $tanggal)
            ->limit(1)
            ->get($this->tblAbsensi)
            ->row();
    }

    public function simpan_absen($id_karyawan, $mode, $fotoPath){
        $id_karyawan = (int)$id_karyawan;
        $mode        = trim((string)$mode);
        $tanggal     = date('Y-m-d');
        $jam         = date('H:i:s');
        $setting     = $this->get_setting();
        $absen       = $this->get_absensi_hari_ini($id_karyawan, $tanggal);

        $this->db->trans_begin();

        if ($mode === 'checkin') {
            if ($absen && !empty($absen->jam_masuk)) {
                $this->db->trans_commit();
                return [
                    'ok'      => true,
                    'already' => true,
                    'msg'     => 'Karyawan sudah check-in hari ini.',
                    'data'    => $this->response_data($id_karyawan, $tanggal),
                ];
            }

            $statusMasuk = ($jam > $setting->batas_terlambat) ? 'terlambat' : 'tepat_waktu';
            $data = [
                'id_karyawan'    => $id_karyawan,
                'tanggal'        => $tanggal,
                'jam_masuk'      => $jam,
                'foto_masuk'     => $fotoPath,
                'status_masuk'   => $statusMasuk,
                'status_absensi' => 'hadir',
                'updated_at'     => date('Y-m-d H:i:s'),
            ];

            if ($absen) {
                $this->db->where('id_absensi', $absen->id_absensi)->update($this->tblAbsensi, $data);
            } else {
                $data['created_at'] = date('Y-m-d H:i:s');
                $this->db->insert($this->tblAbsensi, $data);
            }

        } elseif ($mode === 'checkout') {
            if (!$absen || empty($absen->jam_masuk)) {
                $this->db->trans_rollback();
                return [
                    'ok'  => false,
                    'msg' => 'Karyawan belum check-in hari ini. Checkout tidak bisa dilakukan.',
                ];
            }

            if (!empty($absen->jam_pulang)) {
                $this->db->trans_commit();
                return [
                    'ok'      => true,
                    'already' => true,
                    'msg'     => 'Karyawan sudah checkout hari ini.',
                    'data'    => $this->response_data($id_karyawan, $tanggal),
                ];
            }

            $statusPulang = ($jam < $setting->batas_pulang_cepat) ? 'pulang_cepat' : 'normal';
            $this->db->where('id_absensi', $absen->id_absensi)->update($this->tblAbsensi, [
                'jam_pulang'     => $jam,
                'foto_pulang'    => $fotoPath,
                'status_pulang'  => $statusPulang,
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);
        } else {
            $this->db->trans_rollback();
            return ['ok' => false, 'msg' => 'Mode absen tidak valid.'];
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'msg' => 'Data absensi gagal disimpan.'];
        }

        $this->db->trans_commit();

        return [
            'ok'      => true,
            'already' => false,
            'msg'     => ($mode === 'checkin') ? 'Check-in berhasil disimpan.' : 'Checkout berhasil disimpan.',
            'data'    => $this->response_data($id_karyawan, $tanggal),
        ];
    }

    public function response_data($id_karyawan, $tanggal){
        return $this->db
            ->select('a.*, k.nama, k.kode_karyawan, k.jabatan, k.no_hp')
            ->from($this->tblAbsensi.' a')
            ->join($this->tblKaryawan.' k', 'k.id = a.id_karyawan', 'left')
            ->where('a.id_karyawan', (int)$id_karyawan)
            ->where('a.tanggal', $tanggal)
            ->limit(1)
            ->get()
            ->row();
    }
}
