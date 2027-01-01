<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Mutasi transaksi dan poin per sesi untuk PS dan kursi pijat. */
trait TransaksiSesi
{
    private function transaksiAtomik(callable $proses): array
    {
        $db = $this->db;
        $debug = $db->db_debug;
        $db->db_debug = false;
        $aktif = false;
        try {
            $aktif = $db->trans_begin();
            if (!$aktif) throw new RuntimeException();
            $pesan = $proses();
            if (!$db->trans_status() || !$db->trans_commit()) throw new RuntimeException();
            return ['success'=>true, 'title'=>'Berhasil', 'pesan'=>$pesan];
        } catch (Throwable $e) {
            if ($aktif) $db->trans_rollback();
            return [
                'success'=>false, 'title'=>'Gagal',
                'pesan'=>$e instanceof DomainException ? $e->getMessage() : 'Gagal menyimpan transaksi dan poin voucher.'
            ];
        } finally {
            $db->db_debug = $debug;
        }
    }

    private function kunciTransaksi(int $id): object
    {
        $tabel = self::LAYANAN.'_transaksi';
        $row = $this->db->query("SELECT * FROM $tabel WHERE id_transaksi=? FOR UPDATE", [$id])->row();
        if (!$row) throw new DomainException('Data tidak ditemukan.');
        return $row;
    }

    private function sinkronPoin(int $id, object $row, bool $aktif): void
    {
        $db = $this->db;
        $tabel = 'voucher_'.self::LAYANAN;
        $poin = $db->query("SELECT id, no_hp, claime FROM $tabel WHERE id_transaksi=? ORDER BY id FOR UPDATE", [$id])->result();
        $jumlah = ($row->status === 'batal' || !$row->no_hp) ? 0 : (int)$row->sesi;
        // Jika program dinonaktifkan, pertahankan poin lama tanpa menerbitkan poin baru.
        if (!$aktif) $jumlah = min($jumlah, count($poin));

        $bebas = [];
        foreach ($poin as $p) {
            if ((int)$p->claime === 0) {
                $bebas[] = (int)$p->id;
            } elseif ((string)$p->no_hp !== (string)$row->no_hp || --$jumlah < 0) {
                throw new DomainException('Perubahan akan menghapus atau memindahkan poin yang sudah diklaim.');
            }
        }

        // Pertahankan ID dan urutan klaim. Hapus hanya kelebihan poin paling baru.
        $hapus = array_slice($bebas, $jumlah);
        if ($hapus) {
            $db->where_in('id', $hapus)->where('claime', 0)->delete($tabel);
            if ($db->affected_rows() !== count($hapus)) throw new RuntimeException();
        }
        if (!$jumlah) return;
        $pemilik = ['nama'=>$row->nama, 'no_hp'=>$row->no_hp];
        if ($bebas) $db->update($tabel, $pemilik, ['id_transaksi'=>$id, 'claime'=>0]);
        $tambah = $jumlah - count($bebas);
        if ($tambah > 0) {
            $baru = $pemilik + ['id_transaksi'=>$id, 'claime'=>0, 'created_at'=>date('Y-m-d H:i:s')];
            if ($db->insert_batch($tabel, array_fill(0, $tambah, $baru)) !== $tambah) throw new RuntimeException();
        }
    }

    private function simpanSesi(bool $edit): void
    {
        $p = $this->input->post(NULL, TRUE);
        $this->load->library('form_validation');
        $v = $this->form_validation;
        if ($edit) $v->set_rules('id_transaksi','ID','required|integer|greater_than[0]');
        $v->set_rules('nama','Nama','trim|required|min_length[2]|max_length[100]');
        $v->set_rules('no_hp','No. HP','trim|max_length[20]');
        $v->set_rules('durasi_menit','Durasi (menit)','required|integer|greater_than[0]');
        $v->set_rules('status','Status','trim|required|in_list[baru,selesai,batal]');
        $v->set_error_delimiters('<br> ', ' ');
        if ($v->run() !== TRUE) {
            echo json_encode(['success'=>false,'title'=>'Gagal','pesan'=>validation_errors()]);
            return;
        }

        echo json_encode($this->transaksiAtomik(function () use ($p,$edit) {
            $id = $edit ? (int)$p['id_transaksi'] : 0;
            $lama = $edit ? $this->kunciTransaksi($id) : null;
            $status = trim($p['status']);
            if ($lama && $lama->status === 'selesai' && $status !== 'selesai') {
                throw new DomainException('Status transaksi yang sudah lunas tidak dapat diubah.');
            }
            $hp = trim($p['no_hp'] ?? $lama->no_hp ?? '');
            $nomor = $this->_normalize_hp($hp);
            if ($hp !== '' && $nomor === null) throw new DomainException('Nomor HP tidak valid.');

            $data = [
                'nama'=>trim($p['nama']), 'no_hp'=>$nomor, 'status'=>$status,
                'catatan'=>$p['catatan'] ?? $lama->catatan ?? null,
            ];
            $now = date('Y-m-d H:i:s');
            $set = $this->_get_setting();
            $durasi = (int)$p['durasi_menit'];
            // Perubahan identitas, catatan atau status tidak menghitung ulang tarif lama.
            if (!$lama || $durasi !== (int)$lama->durasi_menit) {
                $unit = (int)$set->durasi_unit;
                $harga = (int)$set->harga_satuan;
                if ($unit <= 0 || $harga < 0) throw new DomainException('Periksa pengaturan durasi dan harga.');
                $sesi = (int)ceil($durasi / $unit);
                if ($sesi < 1 || $sesi > self::MAKS_SESI) throw new DomainException('Jumlah sesi di luar pilihan yang tersedia.');
                $mulai = $lama ? $lama->mulai : $now;
                $selesai = $mulai ? strtotime($mulai.' +'.$durasi.' minutes') : null;
                if ($selesai === false) throw new DomainException('Durasi tidak valid.');
                $data += [
                    'durasi_menit'=>$durasi, 'sesi'=>$sesi, 'harga_satuan'=>$harga,
                    'total_harga'=>$sesi * $harga, 'selesai'=>$selesai ? date('Y-m-d H:i:s', $selesai) : null,
                ];
            }
            if (self::LAYANAN === 'kursi_pijat') $data['updated_at'] = $now;
            $tabel = self::LAYANAN.'_transaksi';
            if ($edit) {
                if (!$this->db->update($tabel, $data, ['id_transaksi'=>$id])) throw new RuntimeException();
            } else {
                $data += ['mulai'=>$now, 'created_at'=>$now];
                if (!$this->db->insert($tabel, $data)) throw new RuntimeException();
                $id = (int)$this->db->insert_id();
            }
            $row = (object)($data + (array)$lama);
            $this->sinkronPoin($id, $row, (int)$set->free_main_threshold > 0);
            return $edit ? 'Data berhasil diupdate' : 'Data berhasil disimpan';
        }));
    }

    private function ubahStatusSesi(string $status): void
    {
        $id = (int)$this->input->post('id');
        echo json_encode($this->transaksiAtomik(function () use ($id,$status) {
            $row = $this->kunciTransaksi($id);
            if ($row->status === $status) return $status === 'batal' ? 'Transaksi sudah dibatalkan' : 'Sudah Lunas';
            if ($row->status !== 'baru') throw new DomainException('Status transaksi sudah berubah. Muat ulang data.');
            $row->status = $status;
            $this->db->update(self::LAYANAN.'_transaksi', ['status'=>$status], ['id_transaksi'=>$id]);
            $this->sinkronPoin($id, $row, (int)$this->_get_setting()->free_main_threshold > 0);
            return $status === 'batal' ? 'Transaksi dibatalkan' : 'Transaksi ditandai Lunas';
        }));
    }

    private function hapusSesi(array $ids): array
    {
        return $this->transaksiAtomik(function () use ($ids) {
            $tabel = self::LAYANAN.'_transaksi';
            $voucher = 'voucher_'.self::LAYANAN;
            $rows = $this->db->query("SELECT id_transaksi FROM $tabel WHERE id_transaksi IN ? ORDER BY id_transaksi FOR UPDATE", [$ids])->result();
            if (!$rows) throw new DomainException('Data tidak ditemukan atau sudah dihapus.');
            $ids = array_column($rows, 'id_transaksi');
            $poin = $this->db->query("SELECT claime FROM $voucher WHERE id_transaksi IN ? FOR UPDATE", [$ids])->result();
            foreach ($poin as $p) {
                if ($p->claime) throw new DomainException('Transaksi dengan poin yang sudah diklaim tidak dapat dihapus.');
            }
            $this->db->where_in('id_transaksi', $ids)->delete($voucher);
            $this->db->where_in('id_transaksi', $ids)->delete($tabel);
            return 'Data berhasil dihapus';
        });
    }
}
