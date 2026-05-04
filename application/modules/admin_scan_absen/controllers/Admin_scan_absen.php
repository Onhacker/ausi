<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin_scan_absen extends Admin_Controller {

    public function __construct(){
        parent::__construct();
        $this->load->model('M_admin_scan_absen', 'dm');
        cek_session_akses(get_class($this), $this->session->userdata('admin_session'));
    }

    private function json_exit($payload, int $status = 200, array $headers = []){
        if (!is_string($payload)) {
            $payload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        foreach ($headers as $k => $v) {
            $this->output->set_header($k.': '.$v);
        }
        $this->output
            ->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output($payload)
            ->_display();
        exit;
    }

    public function index(){
        $data['controller'] = get_class($this);
        $data['title']      = 'Scan Absensi';
        $data['subtitle']   = 'Scan QR Absensi Karyawan';

        if (isset($this->om) && method_exists($this->om, 'engine_nama_menu')) {
            $nama_menu = $this->om->engine_nama_menu(get_class($this));
            if (!empty($nama_menu)) $data['subtitle'] = $nama_menu;
        }

        $data['content'] = $this->load->view('Admin_scan_absen_view', $data, true);
        $this->render($data);
    }

    public function cek_qr(){
        $kode = trim((string)$this->input->post('kode', true));
        if ($kode === '') $kode = trim((string)$this->input->post('qr_token', true));

        $kode = $this->_sanitize_kode($kode);
        if ($kode === '') {
            return $this->json_exit(['ok'=>false, 'msg'=>'Kode QR kosong atau tidak valid.'], 400);
        }

        $row = $this->dm->get_karyawan_by_token($kode);
        if (!$row) {
            return $this->json_exit([
                'ok'  => false,
                'msg' => 'Data karyawan tidak ditemukan atau status karyawan tidak aktif.'
            ], 404);
        }

        return $this->json_exit([
            'ok'   => true,
            'msg'  => 'Karyawan ditemukan. Silakan ambil foto selfie.',
            'data' => [
                'id_karyawan'   => (int)$row->id,
                'kode_karyawan' => (string)$row->kode_karyawan,
                'kode'          => (string)$row->kode_karyawan,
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
            return $this->json_exit(['ok'=>false, 'msg'=>'ID karyawan tidak valid.'], 400);
        }
        if (!in_array($mode, ['checkin','checkout'], true)) {
            return $this->json_exit(['ok'=>false, 'msg'=>'Mode absensi tidak valid.'], 400);
        }
        if (trim($fotoBase64) === '') {
            return $this->json_exit(['ok'=>false, 'msg'=>'Foto selfie wajib diambil terlebih dahulu.'], 400);
        }

        $karyawan = $this->db->get_where('karyawan', ['id'=>$id_karyawan, 'status'=>'aktif'])->row();
        if (!$karyawan) {
            return $this->json_exit(['ok'=>false, 'msg'=>'Karyawan tidak ditemukan atau tidak aktif.'], 404);
        }

        $fotoPath = $this->_save_base64_image($fotoBase64, $id_karyawan, $mode);
        if (!$fotoPath) {
            return $this->json_exit(['ok'=>false, 'msg'=>'Foto selfie gagal disimpan. Pastikan folder uploads/absensi/karyawan bisa ditulis.'], 500);
        }

        $res = $this->dm->simpan_absen($id_karyawan, $mode, $fotoPath);
        return $this->json_exit($res, !empty($res['ok']) ? 200 : 409);
    }

    private function _sanitize_kode($kode){
        $kode = trim((string)$kode);
        preg_match_all('/[A-Za-z0-9_\-]+/', $kode, $m);
        return isset($m[0]) ? implode('', $m[0]) : '';
    }

    private function _save_base64_image($base64, $id_karyawan, $mode){
        $base64 = trim((string)$base64);

        if (preg_match('/^data:image\/(png|jpe?g|webp);base64,/i', $base64)) {
            $base64 = substr($base64, strpos($base64, ',') + 1);
        }

        $binary = base64_decode($base64, true);
        if ($binary === false || strlen($binary) < 100) return false;

        if (!function_exists('imagecreatefromstring')) return false;

        $img = @imagecreatefromstring($binary);
        if (!$img) return false;

        $dirRel = 'uploads/absensi/karyawan/'.date('Y').'/'.date('m').'/';
        $dirAbs = FCPATH.$dirRel;
        if (!is_dir($dirAbs)) @mkdir($dirAbs, 0775, true);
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
}
