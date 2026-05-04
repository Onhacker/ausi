<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin_scan_absen extends Admin_Controller {

    public function __construct(){
        parent::__construct();
        $this->load->model('M_admin_scan_absen', 'dm');
        cek_session_akses(get_class($this), $this->session->userdata('admin_session'));
    }

    private function _nocache_headers(){
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        $this->output->set_header('Cache-Control: post-check=0, pre-check=0', false);
        $this->output->set_header('Pragma: no-cache');
        $this->output->set_header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
    }

    private function json_exit($payload, $status = 200, $headers = array()){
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
        $this->_nocache_headers();
        // Mengikuti pola scanner yang sudah berjalan.
        $this->output->set_header('Permissions-Policy: camera=(self)');
        $this->output->set_header("Feature-Policy: camera 'self'");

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

    /**
     * POST: kode
     * Kode adalah qr_token dari tabel karyawan. Fallback juga bisa kode_karyawan.
     */
    public function cek_qr()
{
    $kode = trim($this->input->post('kode', true));

    if ($kode === '') {
        echo json_encode([
            'ok'  => false,
            'msg' => 'Kode QR kosong.'
        ]);
        return;
    }

    // Kalau QR berisi URL, coba ambil token/kode dari query string
    if (filter_var($kode, FILTER_VALIDATE_URL)) {
        $parts = parse_url($kode);

        if (!empty($parts['query'])) {
            parse_str($parts['query'], $query);

            if (!empty($query['token'])) {
                $kode = trim($query['token']);
            } elseif (!empty($query['kode'])) {
                $kode = trim($query['kode']);
            }
        }
    }

    $row = $this->db
        ->from('karyawan')
        ->group_start()
            ->where('qr_token', $kode)
            ->or_where('kode_karyawan', $kode)
        ->group_end()
        ->where('status', 'aktif')
        ->get()
        ->row();

    if (!$row) {
        echo json_encode([
            'ok'  => false,
            'msg' => 'Karyawan tidak ditemukan. Kode yang terbaca: <code>' . htmlspecialchars($kode, ENT_QUOTES, 'UTF-8') . '</code>'
        ]);
        return;
    }

    echo json_encode([
        'ok' => true,
        'data' => [
            'id_karyawan'   => (int) $row->id,
            'kode_karyawan' => $row->kode_karyawan,
            'nama'          => $row->nama,
            'jabatan'       => $row->jabatan,
            'no_hp'         => $row->no_hp,
        ]
    ]);
}

    /**
     * POST: id_karyawan, mode(checkin|checkout), foto_base64
     */
    public function simpan_absen(){
        $this->_nocache_headers();
        $id_karyawan = (int)$this->input->post('id_karyawan', true);
        $mode        = trim((string)$this->input->post('mode', true));
        $fotoBase64  = (string)$this->input->post('foto_base64');

        if ($id_karyawan <= 0) {
            return $this->json_exit(array('ok'=>false, 'msg'=>'ID karyawan tidak valid.'), 400);
        }
        if (!in_array($mode, array('checkin','checkout'), true)) {
            return $this->json_exit(array('ok'=>false, 'msg'=>'Mode absensi tidak valid.'), 400);
        }
        if (trim($fotoBase64) === '') {
            return $this->json_exit(array('ok'=>false, 'msg'=>'Foto selfie wajib diambil terlebih dahulu.'), 400);
        }

        $karyawan = $this->db->get_where('karyawan', array('id'=>$id_karyawan, 'status'=>'aktif'))->row();
        if (!$karyawan) {
            return $this->json_exit(array('ok'=>false, 'msg'=>'Karyawan tidak ditemukan atau tidak aktif.'), 404);
        }

        $fotoPath = $this->_save_base64_image($fotoBase64, $id_karyawan, $mode);
        if (!$fotoPath) {
            return $this->json_exit(array('ok'=>false, 'msg'=>'Foto selfie gagal disimpan. Pastikan folder uploads/absensi/karyawan bisa ditulis.'), 500);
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

        $dirRel = 'uploads/absensi/karyawan/'.date('Y').'/'.date('m').'/';
        $dirAbs = FCPATH.$dirRel;
        if (!is_dir($dirAbs)) @mkdir($dirAbs, 0775, true);
        if (!is_dir($dirAbs) || !is_writable($dirAbs)) return false;

        $filename = $mode.'-'.$id_karyawan.'-'.date('Ymd-His').'-'.substr(md5(uniqid('', true)), 0, 8).'.jpg';
        $pathAbs  = $dirAbs.$filename;
        $pathRel  = $dirRel.$filename;

        // Simpan ulang sebagai JPG jika GD tersedia. Jika tidak, simpan binary apa adanya.
        if (function_exists('imagecreatefromstring')) {
            $img = @imagecreatefromstring($binary);
            if ($img) {
                $ok = imagejpeg($img, $pathAbs, 86);
                imagedestroy($img);
                return $ok ? $pathRel : false;
            }
        }

        return file_put_contents($pathAbs, $binary) ? $pathRel : false;
    }
}
