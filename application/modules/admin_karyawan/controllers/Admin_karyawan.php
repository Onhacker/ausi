<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin_karyawan extends Admin_Controller {

    public function __construct(){
        parent::__construct();
        $this->load->model('M_admin_karyawan', 'dm');
        cek_session_akses(get_class($this), $this->session->userdata('admin_session'));
    }

    public function index(){
        $data["controller"] = get_class($this);
        $data["title"]      = "Master";
        $data["subtitle"]   = $this->om->engine_nama_menu(get_class($this));
        $data["content"]    = $this->load->view($data["controller"]."_view", $data, true);
        $this->render($data);
    }

    /** DataTables server-side */
    public function get_dataa(){
        $list = $this->dm->get_data();
        $data = [];

        foreach ($list as $r) {
            $qr = $r->qrcode
                ? '<a class="badge badge-info" target="_blank" href="'.base_url($r->qrcode).'">QR</a>'
                : '<span class="badge badge-secondary">-</span>';

            $btns  = '<button type="button" class="btn btn-sm btn-warning mr-1" onclick="edit('.(int)$r->id.')"><i class="fe-edit"></i> Edit</button>';
            $btns .= '<button type="button" class="btn btn-sm btn-primary mr-1" onclick="print_qr('.(int)$r->id.')"><i class="fe-printer"></i> Print QR</button>';

            $row                    = [];
            $row['cek']             = '<div class="checkbox checkbox-primary checkbox-single"><input type="checkbox" class="data-check" value="'.$r->id.'"><label></label></div>';
            $row['no']              = '';
            $row['nama']            = htmlspecialchars($r->nama, ENT_QUOTES, 'UTF-8');
            $row['kode_karyawan']   = '<code>'.htmlspecialchars($r->kode_karyawan, ENT_QUOTES, 'UTF-8').'</code>';
            $row['jabatan']         = htmlspecialchars($r->jabatan, ENT_QUOTES, 'UTF-8');
            $row['no_hp']           = htmlspecialchars($r->no_hp, ENT_QUOTES, 'UTF-8');
            $row['status']          = $r->status === 'aktif'
                                      ? '<span class="badge badge-success">Aktif</span>'
                                      : '<span class="badge badge-danger">Nonaktif</span>';
            $row['qr']              = $qr;
            $row['aksi']            = $btns;
            $data[] = $row;
        }

        $out = [
            "draw"            => (int)$this->input->post('draw'),
            "recordsTotal"    => $this->dm->count_all(),
            "recordsFiltered" => $this->dm->count_filtered(),
            "data"            => $data,
        ];
        $this->output->set_content_type('application/json')->set_output(json_encode($out));
    }

    /** Ambil satu data */
    public function get_one($id){
        $id = (int)$id;
        $row = $this->db->get_where('karyawan', ['id' => $id])->row();
        if (!$row) {
            echo json_encode(["success" => false, "title" => "Gagal", "pesan" => "Data tidak ditemukan"]);
            return;
        }
        echo json_encode(["success" => true, "data" => $row]);
    }

    /** Tambah karyawan */
    public function add(){
        $this->load->library('form_validation');
        $this->form_validation->set_rules('nama', 'Nama', 'trim|required|min_length[2]|max_length[100]');
        $this->form_validation->set_rules('jabatan', 'Jabatan', 'trim|required|max_length[100]');
        $this->form_validation->set_rules('no_hp', 'No HP', 'trim|required|max_length[20]');
        $this->form_validation->set_rules('status', 'Status', 'trim|required|in_list[aktif,nonaktif]');

        if ($this->form_validation->run() !== TRUE) {
            echo json_encode(["success" => false, "title" => "Validasi Gagal", "pesan" => validation_errors()]);
            return;
        }

        $nama    = $this->input->post('nama', true);
        $jabatan = $this->input->post('jabatan', true);
        $no_hp   = $this->input->post('no_hp', true);
        $status  = $this->input->post('status', true);

        $kode_karyawan = $this->dm->generate_unique_kode();
        $qr_token      = $this->_gen_token();

        $ok = $this->db->insert('karyawan', [
            'kode_karyawan' => $kode_karyawan,
            'nama'          => $nama,
            'jabatan'       => $jabatan,
            'no_hp'         => $no_hp,
            'status'        => $status,
            'qr_token'      => $qr_token,
        ]);

        if ($ok) {
            $id = $this->db->insert_id();
            $qrPath = $this->_generate_qr($id);
            if ($qrPath) {
                $this->db->where('id', $id)->update('karyawan', ['qrcode' => $qrPath]);
            }
        }

        echo json_encode([
            "success" => $ok,
            "title"   => $ok ? "Berhasil" : "Gagal",
            "pesan"   => $ok ? "Data karyawan berhasil disimpan" : "Data karyawan gagal disimpan"
        ]);
    }

    /** Update karyawan */
    public function update(){
        $this->load->library('form_validation');
        $this->form_validation->set_rules('id', 'ID', 'required|integer');
        $this->form_validation->set_rules('nama', 'Nama', 'trim|required|min_length[2]|max_length[100]');
        $this->form_validation->set_rules('jabatan', 'Jabatan', 'trim|required|max_length[100]');
        $this->form_validation->set_rules('no_hp', 'No HP', 'trim|required|max_length[20]');
        $this->form_validation->set_rules('status', 'Status', 'trim|required|in_list[aktif,nonaktif]');

        if ($this->form_validation->run() !== TRUE) {
            echo json_encode(["success" => false, "title" => "Validasi Gagal", "pesan" => validation_errors()]);
            return;
        }

        $id = (int)$this->input->post('id', true);
        $row = $this->db->get_where('karyawan', ['id' => $id])->row();
        if (!$row) {
            echo json_encode(["success" => false, "title" => "Gagal", "pesan" => "Data tidak ditemukan"]);
            return;
        }

        $nama    = $this->input->post('nama', true);
        $jabatan = $this->input->post('jabatan', true);
        $no_hp   = $this->input->post('no_hp', true);
        $status  = $this->input->post('status', true);

        $data = [
            'nama'    => $nama,
            'jabatan' => $jabatan,
            'no_hp'   => $no_hp,
            'status'  => $status,
        ];

        if (empty($row->kode_karyawan)) {
            $data['kode_karyawan'] = $this->dm->generate_unique_kode($id);
        }

        // if (empty($row->qr_token)) {
        //     $data['qr_token'] = $this->_gen_token();
        // }

        // Jangan ubah qr_token saat update biasa.
// Token hanya boleh berubah lewat tombol Regenerate QR.

        $ok = $this->db->where('id', $id)->update('karyawan', $data);

        if ($ok) {
            $fresh = $this->db->get_where('karyawan', ['id' => $id])->row();

            if (
                empty($fresh->qrcode) ||
                !file_exists(FCPATH . $fresh->qrcode) ||
                empty($fresh->qr_token)
            ) {
                $qrPath = $this->_generate_qr($id, true);

                if ($qrPath) {
                    $this->db->where('id', $id)->update('karyawan', ['qrcode' => $qrPath]);
                }
            }
        }

        echo json_encode([
            "success" => $ok,
            "title"   => $ok ? "Berhasil" : "Gagal",
            "pesan"   => $ok ? "Data karyawan berhasil diupdate" : "Data karyawan gagal diupdate"
        ]);
    }

    /** Hapus data karyawan */
    public function hapus_data(){
        $ids = $this->input->post('id');
        if (!is_array($ids) || count($ids) === 0) {
            echo json_encode(["success" => false, "title" => "Gagal", "pesan" => "Tidak ada data yang dipilih"]);
            return;
        }

        $ok = true;
        foreach ($ids as $id) {
            $id = (int)$id;
            if ($id <= 0) continue;

            $row = $this->db->get_where('karyawan', ['id' => $id])->row();
            if ($row && $row->qrcode && file_exists(FCPATH.$row->qrcode)) {
                @unlink(FCPATH.$row->qrcode);
            }

            $ok = $ok && $this->db->delete('karyawan', ['id' => $id]);
        }

        echo json_encode([
            "success" => $ok,
            "title"   => $ok ? "Berhasil" : "Gagal",
            "pesan"   => $ok ? "Data karyawan berhasil dihapus" : "Sebagian data gagal dihapus"
        ]);
    }

    /** Halaman cetak QR karyawan */
    public function print_qr($id){
        $id = (int)$id;
        $row = $this->db->get_where('karyawan', ['id' => $id])->row();
        if (!$row) show_404();

        if (!$row->qrcode || !file_exists(FCPATH.$row->qrcode)) {
            $qrPath = $this->_generate_qr($id, true);
            if ($qrPath) {
                $row->qrcode = $qrPath;
                $this->db->where('id', $id)->update('karyawan', ['qrcode' => $qrPath]);
            }
        }

        $data = [
            'row'    => $row,
            'qr_url' => base_url($row->qrcode),
        ];
        $this->load->view('admin_karyawan_print_qr', $data);
    }


    /** Download file QR asli agar tidak blank karena html2canvas */
    public function download_qr($id){
        $id = (int)$id;
        $row = $this->db->get_where('karyawan', ['id' => $id])->row();
        if (!$row) show_404();

        if (!$row->qrcode || !file_exists(FCPATH.$row->qrcode)) {
            $qrPath = $this->_generate_qr($id, true);
            if ($qrPath) {
                $row->qrcode = $qrPath;
                $this->db->where('id', $id)->update('karyawan', ['qrcode' => $qrPath]);
            }
        }

        $file = FCPATH.$row->qrcode;
        if (!$row->qrcode || !file_exists($file) || filesize($file) <= 0) {
            show_error('File QR belum berhasil dibuat. Coba regenerate QR terlebih dahulu.', 500);
            return;
        }

        $safeKode = preg_replace('/[^A-Za-z0-9\-_]/', '', $row->kode_karyawan);
        $filename = 'QR-'.$safeKode.'.png';

        if (ob_get_level()) {
            @ob_end_clean();
        }

        header('Content-Type: image/png');
        header('Content-Disposition: attachment; filename="'.$filename.'"');
        header('Content-Length: '.filesize($file));
        header('Cache-Control: private, max-age=0, must-revalidate');
        readfile($file);
        exit;
    }

    /** Regenerate QR jika kartu bocor/hilang */
    public function regenerate_qr($id){
        $id = (int)$id;
        $row = $this->db->get_where('karyawan', ['id' => $id])->row();
        if (!$row) {
            echo json_encode(["success" => false, "title" => "Gagal", "pesan" => "Data tidak ditemukan"]);
            return;
        }

        if ($row->qrcode && file_exists(FCPATH.$row->qrcode)) {
            @unlink(FCPATH.$row->qrcode);
        }

        $qr_token = $this->_gen_token();
        $this->db->where('id', $id)->update('karyawan', ['qr_token' => $qr_token, 'qrcode' => null]);
        $qrPath = $this->_generate_qr($id, true);
        if ($qrPath) {
            $this->db->where('id', $id)->update('karyawan', ['qrcode' => $qrPath]);
        }

        echo json_encode([
            "success" => (bool)$qrPath,
            "title"   => $qrPath ? "Berhasil" : "Gagal",
            "pesan"   => $qrPath ? "QR karyawan berhasil dibuat ulang" : "QR karyawan gagal dibuat ulang"
        ]);
    }

    /** QR generator */
    private function _generate_qr($id, $force = false){
        $row = $this->db->get_where('karyawan', ['id' => $id])->row();
        if (!$row) return null;

        $this->_ensure_upload_dir();

        $kode = trim((string)$row->kode_karyawan);
        if ($kode === '') {
            $kode = $this->dm->generate_unique_kode($id);
            $this->db->where('id', $id)->update('karyawan', ['kode_karyawan' => $kode]);
        }

        $qr_token = trim((string)$row->qr_token);
        if ($qr_token === '') {
            $qr_token = $this->_gen_token();
            $this->db->where('id', $id)->update('karyawan', ['qr_token' => $qr_token]);
        }

        $safeKode = preg_replace('/[^A-Z0-9\-_]/i', '', $kode);
        $qrRel = 'uploads/qrcodes/karyawan/'.$safeKode.'.png';
        $qrAbs = FCPATH.$qrRel;

        if (file_exists($qrAbs) && !$force) {
            return $qrRel;
        }

        // Isi QR cukup token rahasia. Nanti halaman scan absensi membaca token ini,
        // lalu server mencari karyawan berdasarkan kolom qr_token.
        $dataQr = $qr_token;

        $this->load->library('ciqrcode');
        $params = [
            'data'     => $dataQr,
            'level'    => 'H',
            'size'     => 12,
            'savename' => $qrAbs
        ];

        // Beberapa versi library ciqrcode tidak mengembalikan TRUE/FALSE,
        // jadi jangan validasi dari return value. Cukup cek file PNG-nya benar-benar terbentuk.
        $this->ciqrcode->generate($params);
        if (!file_exists($qrAbs) || filesize($qrAbs) <= 0) {
            return null;
        }

        $this->_overlay_logo($qrAbs, 'assets/images/logo_admin.png');

        return $qrRel;
    }

    /** Logo overlay opsional di tengah QR */
    private function _overlay_logo($qrAbs, $logoRel){
        if (!function_exists('imagecreatetruecolor')) return false;

        $logoAbs = FCPATH.$logoRel;
        if (!file_exists($qrAbs) || !file_exists($logoAbs)) return false;

        $qr = @imagecreatefrompng($qrAbs);
        if (!$qr) return false;
        imagesavealpha($qr, true);

        $qrW = imagesx($qr);
        $qrH = imagesy($qr);

        $ext = strtolower(pathinfo($logoAbs, PATHINFO_EXTENSION));
        if ($ext === 'png') {
            $logoSrc = @imagecreatefrompng($logoAbs);
        } elseif ($ext === 'jpg' || $ext === 'jpeg') {
            $logoSrc = @imagecreatefromjpeg($logoAbs);
        } elseif ($ext === 'gif') {
            $logoSrc = @imagecreatefromgif($logoAbs);
        } else {
            imagedestroy($qr);
            return false;
        }

        if (!$logoSrc) {
            imagedestroy($qr);
            return false;
        }
        imagesavealpha($logoSrc, true);

        $logoW = imagesx($logoSrc);
        $logoH = imagesy($logoSrc);

        $ratio   = 0.20;
        $targetW = (int)round($qrW * $ratio);
        $targetH = (int)round($logoH * ($targetW / max(1, $logoW)));
        $pad     = max(6, (int)round($targetW * 0.18));
        $bgW     = $targetW + 2 * $pad;
        $bgH     = $targetH + 2 * $pad;
        $radius  = (int)round(min($bgW, $bgH) * 0.20);
        $border  = 4;

        $bg = imagecreatetruecolor($bgW, $bgH);
        imagesavealpha($bg, true);
        $trans = imagecolorallocatealpha($bg, 0, 0, 0, 127);
        imagefill($bg, 0, 0, $trans);

        $strokeCol = imagecolorallocatealpha($bg, 0, 0, 0, 0);
        $fillCol   = imagecolorallocatealpha($bg, 255, 255, 255, 0);

        $drawRounded = function($im, $x, $y, $w, $h, $r, $col){
            imagefilledrectangle($im, $x+$r, $y, $x+$w-$r, $y+$h, $col);
            imagefilledrectangle($im, $x, $y+$r, $x+$w, $y+$h-$r, $col);
            imagefilledellipse($im, $x+$r, $y+$r, 2*$r, 2*$r, $col);
            imagefilledellipse($im, $x+$w-$r, $y+$r, 2*$r, 2*$r, $col);
            imagefilledellipse($im, $x+$r, $y+$h-$r, 2*$r, 2*$r, $col);
            imagefilledellipse($im, $x+$w-$r, $y+$h-$r, 2*$r, 2*$r, $col);
        };

        $drawRounded($bg, 0, 0, $bgW, $bgH, $radius+2, $strokeCol);

        $innerX = $border;
        $innerY = $border;
        $innerW = $bgW - 2 * $border;
        $innerH = $bgH - 2 * $border;
        $drawRounded($bg, $innerX, $innerY, $innerW, $innerH, max(1, $radius-2), $fillCol);

        $logoResized = imagecreatetruecolor($targetW, $targetH);
        imagesavealpha($logoResized, true);
        $transparent = imagecolorallocatealpha($logoResized, 0, 0, 0, 127);
        imagefill($logoResized, 0, 0, $transparent);

        imagecopyresampled($logoResized, $logoSrc, 0, 0, 0, 0, $targetW, $targetH, $logoW, $logoH);

        $logoDstX = $innerX + (int)(($innerW - $targetW) / 2);
        $logoDstY = $innerY + (int)(($innerH - $targetH) / 2);
        imagecopy($bg, $logoResized, $logoDstX, $logoDstY, 0, 0, $targetW, $targetH);

        $dstX = (int)(($qrW - $bgW) / 2);
        $dstY = (int)(($qrH - $bgH) / 2);
        imagecopy($qr, $bg, $dstX, $dstY, 0, 0, $bgW, $bgH);

        imagepng($qr, $qrAbs, 6);

        imagedestroy($logoSrc);
        imagedestroy($logoResized);
        imagedestroy($bg);
        imagedestroy($qr);

        return true;
    }

    private function _ensure_upload_dir(){
        $dir = FCPATH.'uploads/qrcodes/karyawan';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        if (!file_exists($dir.'/index.html')) @file_put_contents($dir.'/index.html', '');
    }

    private function _gen_token($lenBytes = 16){
        if (function_exists('random_bytes')) {
            return bin2hex(random_bytes($lenBytes));
        }
        if (function_exists('openssl_random_pseudo_bytes')) {
            return bin2hex(openssl_random_pseudo_bytes($lenBytes));
        }
        return md5(uniqid('', true).mt_rand());
    }
}
