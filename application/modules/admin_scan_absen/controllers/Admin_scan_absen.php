<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin_scan_absen extends Admin_Controller {

    public function __construct(){
        parent::__construct();
        $this->_allow_camera_permissions_policy();
        $this->load->model('M_admin_scan_absen', 'dm');

        if (function_exists('cek_session_akses')) {
            cek_session_akses(get_class($this), $this->session->userdata('admin_session'));
        }
    }

    public function index(){
        $data['controller'] = get_class($this);
        $data['title']      = 'Absensi';
        $data['subtitle']   = 'Scan Absensi Karyawan';

        if (isset($this->om) && method_exists($this->om, 'engine_nama_menu')) {
            $namaMenu = $this->om->engine_nama_menu(get_class($this));
            if (!empty($namaMenu)) $data['subtitle'] = $namaMenu;
        }

        $data['content'] = $this->load->view('Admin_scan_absen_view', $data, true);
        $this->render($data);
    }

    public function cek_qr(){
        if (!$this->input->is_ajax_request()) {
            // tetap izinkan fetch biasa, tapi jangan tampilkan HTML
        }

        $kode = trim((string)$this->input->post('kode', true));
        if ($kode === '') {
            $kode = trim((string)$this->input->post('qr_token', true));
        }

        $kode = $this->_sanitize_kode($kode);
        if ($kode === '') {
            return $this->_json([
                'ok'  => false,
                'msg' => 'Kode QR kosong atau tidak valid.'
            ]);
        }

        $row = $this->dm->get_karyawan_by_token($kode);
        if (!$row) {
            return $this->_json([
                'ok'  => false,
                'msg' => 'Data karyawan tidak ditemukan atau status karyawan tidak aktif.'
            ]);
        }

        return $this->_json([
            'ok'   => true,
            'msg'  => 'Karyawan ditemukan.',
            'data' => [
                'id_karyawan'   => (int)$row->id,
                'kode_karyawan' => (string)$row->kode_karyawan,
                'nama'          => (string)$row->nama,
                'jabatan'       => (string)$row->jabatan,
                'no_hp'         => (string)$row->no_hp,
            ]
        ]);
    }

    public function simpan_absen(){
        $id_karyawan = (int)$this->input->post('id_karyawan', true);
        $mode        = trim((string)$this->input->post('mode', true));
        $fotoBase64  = (string)$this->input->post('foto_base64');

        if ($id_karyawan <= 0) {
            return $this->_json(['ok' => false, 'msg' => 'ID karyawan tidak valid.']);
        }

        if (!in_array($mode, ['checkin', 'checkout'], true)) {
            return $this->_json(['ok' => false, 'msg' => 'Mode absen tidak valid.']);
        }

        if (trim($fotoBase64) === '') {
            return $this->_json(['ok' => false, 'msg' => 'Foto selfie wajib diambil terlebih dahulu.']);
        }

        $karyawan = $this->db->get_where('karyawan', ['id' => $id_karyawan, 'status' => 'aktif'])->row();
        if (!$karyawan) {
            return $this->_json(['ok' => false, 'msg' => 'Karyawan tidak ditemukan atau tidak aktif.']);
        }

        $fotoPath = $this->_save_base64_image($fotoBase64, $id_karyawan, $mode);
        if (!$fotoPath) {
            return $this->_json(['ok' => false, 'msg' => 'Foto selfie gagal disimpan.']);
        }

        $res = $this->dm->simpan_absen($id_karyawan, $mode, $fotoPath);

        return $this->_json($res);
    }

    /**
     * Izinkan akses kamera untuk halaman scanner.
     * Catatan: jika ada header global yang mengirim camera=(), header global itu tetap harus dihapus/diganti.
     */
    private function _allow_camera_permissions_policy(){
        if (isset($this->output)) {
            $this->output->set_header('Permissions-Policy: camera=(self), microphone=(), geolocation=()');
            $this->output->set_header("Feature-Policy: camera 'self'; microphone 'none'; geolocation 'none'");
        }
    }

    private function _sanitize_kode($kode){
        $kode = trim((string)$kode);
        preg_match_all('/[A-Za-z0-9_\-]+/', $kode, $m);
        return isset($m[0]) ? implode('', $m[0]) : '';
    }

    private function _save_base64_image($base64, $id_karyawan, $mode){
        $base64 = trim((string)$base64);

        if (preg_match('/^data:image\/(png|jpe?g|webp);base64,/i', $base64, $m)) {
            $base64 = substr($base64, strpos($base64, ',') + 1);
        }

        $binary = base64_decode($base64, true);
        if ($binary === false || strlen($binary) < 100) {
            return false;
        }

        $img = @imagecreatefromstring($binary);
        if (!$img) {
            return false;
        }

        $dirRel = 'uploads/absensi/karyawan/'.date('Y').'/'.date('m').'/';
        $dirAbs = FCPATH.$dirRel;
        if (!is_dir($dirAbs)) {
            @mkdir($dirAbs, 0775, true);
        }
        if (!is_dir($dirAbs) || !is_writable($dirAbs)) {
            imagedestroy($img);
            return false;
        }

        $filename = $mode.'-'.$id_karyawan.'-'.date('Ymd-His').'-'.substr(md5(uniqid('', true)), 0, 8).'.jpg';
        $pathAbs  = $dirAbs.$filename;
        $pathRel  = $dirRel.$filename;

        $ok = imagejpeg($img, $pathAbs, 86);
        imagedestroy($img);

        return $ok ? $pathRel : false;
    }

    private function _json($arr){
        if (config_item('csrf_protection')) {
            $arr['_csrf'] = [
                'name' => $this->security->get_csrf_token_name(),
                'hash' => $this->security->get_csrf_hash(),
            ];
        }
        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($arr));
    }
}
