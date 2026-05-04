<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin_data_absen extends Admin_Controller {

    public function __construct(){
        parent::__construct();
        $this->load->model('M_admin_data_absen', 'dm');
        cek_session_akses(get_class($this), $this->session->userdata('admin_session'));
    }

    public function index(){
        $data['controller'] = get_class($this);
        $data['title']      = 'Absensi';
        $data['subtitle']   = 'Data Absensi Karyawan';

        if (isset($this->om) && method_exists($this->om, 'engine_nama_menu')) {
            $menu = $this->om->engine_nama_menu(get_class($this));
            if (!empty($menu)) $data['subtitle'] = $menu;
        }

        $data['content'] = $this->load->view('Admin_data_absen_view', $data, true);
        $this->render($data);
    }

    /** DataTables server-side */
    public function get_data(){
        try {
            $filters = $this->_filters_from_post();
            $this->dm->set_filters($filters);
            $list = $this->dm->get_data();

            $data = array();
            foreach ($list as $r) {
                $id = (int)$r->id_absensi;
                $row = array();
                $row['no'] = '';
                $row['tanggal'] = $this->_tgl_id($r->tanggal, false);
                $row['karyawan'] = '<div class="font-weight-bold">'.htmlspecialchars($r->nama ?: '-', ENT_QUOTES, 'UTF-8').'</div>'
                    .'<small class="text-muted"><code>'.htmlspecialchars($r->kode_karyawan ?: '-', ENT_QUOTES, 'UTF-8').'</code> · '.htmlspecialchars($r->jabatan ?: '-', ENT_QUOTES, 'UTF-8').'</small>';
                $row['jam_masuk'] = $this->_jam_badge($r->jam_masuk, $r->status_masuk, 'masuk');
                $row['jam_pulang'] = $this->_jam_badge($r->jam_pulang, $r->status_pulang, 'pulang');
                $row['durasi'] = $this->_durasi($r->jam_masuk, $r->jam_pulang);
                $row['status'] = $this->_status_html($r);
                $row['foto'] = $this->_foto_thumb($r->foto_masuk, 'Masuk').' '.$this->_foto_thumb($r->foto_pulang, 'Pulang');
                $row['aksi'] = '<div class="btn-group btn-group-sm" role="group">'
                    .'<button type="button" class="btn btn-info" onclick="show_detail('.$id.')" title="Detail"><i class="fe-eye"></i></button>'
                    .'<a class="btn btn-secondary ml-1" target="_blank" href="'.site_url('admin_data_absen/cetak_detail/'.$id).'" title="Cetak Detail"><i class="fe-printer"></i></a>'
                    .'</div>';
                $data[] = $row;
            }

            $out = array(
                'draw'            => (int)$this->input->post('draw'),
                'recordsTotal'    => $this->dm->count_all(),
                'recordsFiltered' => $this->dm->count_filtered(),
                'data'            => $data,
            );
            return $this->output->set_content_type('application/json')->set_output(json_encode($out));
        } catch (Throwable $e) {
            return $this->output->set_content_type('application/json')->set_output(json_encode(array(
                'draw' => (int)$this->input->post('draw'),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => array(),
                'error' => 'Server error: '.$e->getMessage(),
            )));
        }
    }

    /** Detail modal */
    public function detail($id = null){
        $id = (int)$id;
        $row = $this->dm->get_row($id);
        if (!$row) {
            echo json_encode(array('success'=>false, 'title'=>'Gagal', 'pesan'=>'Data absensi tidak ditemukan'));
            return;
        }

        $html = '<div class="row">';
        $html .= '<div class="col-md-7"><div class="table-responsive"><table class="table table-sm table-striped mb-0">';
        $add = function($k, $v) use (&$html){
            $html .= '<tr><th style="width:170px">'.$k.'</th><td>'.$v.'</td></tr>';
        };

        $add('Tanggal', $this->_tgl_id($row->tanggal, false));
        $add('Kode Karyawan', '<code>'.htmlspecialchars($row->kode_karyawan ?: '-', ENT_QUOTES, 'UTF-8').'</code>');
        $add('Nama', htmlspecialchars($row->nama ?: '-', ENT_QUOTES, 'UTF-8'));
        $add('Jabatan', htmlspecialchars($row->jabatan ?: '-', ENT_QUOTES, 'UTF-8'));
        $add('No HP', htmlspecialchars($row->no_hp ?: '-', ENT_QUOTES, 'UTF-8'));
        $add('Jam Masuk', $this->_jam_badge($row->jam_masuk, $row->status_masuk, 'masuk'));
        $add('Jam Pulang', $this->_jam_badge($row->jam_pulang, $row->status_pulang, 'pulang'));
        $add('Durasi Kerja', $this->_durasi($row->jam_masuk, $row->jam_pulang));
        $add('Status Absensi', $this->_status_html($row));
        if (!empty($row->keterangan)) $add('Keterangan', nl2br(htmlspecialchars($row->keterangan, ENT_QUOTES, 'UTF-8')));
        $add('Dibuat', htmlspecialchars($row->created_at ?: '-', ENT_QUOTES, 'UTF-8'));
        $add('Update Terakhir', htmlspecialchars($row->updated_at ?: '-', ENT_QUOTES, 'UTF-8'));
        $html .= '</table></div></div>';

        $html .= '<div class="col-md-5">';
        $html .= '<div class="mb-2"><b>Foto Masuk</b><br>'.$this->_foto_detail($row->foto_masuk).'</div>';
        $html .= '<div><b>Foto Pulang</b><br>'.$this->_foto_detail($row->foto_pulang).'</div>';
        $html .= '</div></div>';

        echo json_encode(array(
            'success' => true,
            'title'   => 'Detail Absensi - '.($row->nama ?: '-'),
            'html'    => $html,
        ));
    }

    /** Cetak laporan berdasarkan waktu/filter */
    public function cetak(){
        $filters = $this->_filters_from_get();
        $this->dm->set_filters($filters);
        $rows = $this->dm->get_all_for_print($filters['q']);

        $sum = $this->_summary($rows);
        $data = array(
            'title'        => 'Laporan Absensi Karyawan',
            'rows'         => $rows,
            'sum'          => $sum,
            'periode_text' => $this->_periode_text($filters['date_from'], $filters['date_to']),
            'filter_text'  => $this->_filter_text($filters),
            'tgl_indo'     => function($date, $withTime = false){ return $this->_tgl_id($date, $withTime); },
            'durasi'       => function($m, $p){ return $this->_durasi_plain($m, $p); },
            'status_text'  => function($r){ return $this->_status_text($r); },
            'foto_url'     => function($path){ return $this->_safe_file_url($path); },
        );

        $html = $this->load->view('Admin_data_absen_pdf', $data, true);
        $filename = 'absensi-'.$this->_safe_filename($filters['date_from'] ?: 'all').'-'.$this->_safe_filename($filters['date_to'] ?: 'all').'.pdf';
        $this->_pdf('Laporan Absensi Karyawan', $html, $filename);
    }

    /** Cetak detail satu data */
    public function cetak_detail($id = null){
        $id = (int)$id;
        $row = $this->dm->get_row($id);
        if (!$row) show_404();

        $data = array(
            'title'       => 'Detail Absensi Karyawan',
            'row'         => $row,
            'tgl_indo'    => function($date, $withTime = false){ return $this->_tgl_id($date, $withTime); },
            'durasi'      => function($m, $p){ return $this->_durasi_plain($m, $p); },
            'status_text' => function($r){ return $this->_status_text($r); },
            'foto_url'    => function($path){ return $this->_safe_file_url($path); },
            'detail_mode' => true,
        );
        $html = $this->load->view('Admin_data_absen_pdf', $data, true);
        $filename = 'detail-absensi-'.$this->_safe_filename($row->kode_karyawan ?: $row->id_absensi).'-'.$this->_safe_filename($row->tanggal).'.pdf';
        $this->_pdf('Detail Absensi Karyawan', $html, $filename);
    }

    private function _filters_from_post(){
        return array(
            'date_from' => $this->input->post('date_from', true) ?: '',
            'date_to'   => $this->input->post('date_to', true) ?: '',
            'status'    => $this->input->post('status', true) ?: 'all',
            'karyawan'  => $this->input->post('karyawan', true) ?: 'all',
            'q'         => trim((string)$this->input->post('q', true)),
        );
    }

    private function _filters_from_get(){
        return array(
            'date_from' => $this->input->get('date_from', true) ?: '',
            'date_to'   => $this->input->get('date_to', true) ?: '',
            'status'    => $this->input->get('status', true) ?: 'all',
            'karyawan'  => $this->input->get('karyawan', true) ?: 'all',
            'q'         => trim((string)$this->input->get('q', true)),
        );
    }

    private function _pdf($title, $html, $filename = 'laporan.pdf'){
        $this->load->library('pdf');
        $pdf = new Pdf('L', PDF_UNIT, 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('AusiApp');
        $pdf->SetAuthor('AusiApp');
        $pdf->SetTitle($title);
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(TRUE, 10);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage('L', 'A4');
        $pdf->SetFont('dejavusans','',8);
        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->Output($filename, 'I');
        exit;
    }

    private function _summary($rows){
        $sum = array(
            'count' => 0,
            'hadir' => 0,
            'terlambat' => 0,
            'pulang_cepat' => 0,
            'belum_checkout' => 0,
            'lengkap' => 0,
            'by_karyawan' => array(),
        );
        foreach ($rows as $r) {
            $sum['count']++;
            if (($r->status_absensi ?: '') === 'hadir') $sum['hadir']++;
            if (($r->status_masuk ?: '') === 'terlambat') $sum['terlambat']++;
            if (($r->status_pulang ?: '') === 'pulang_cepat') $sum['pulang_cepat']++;
            if (!empty($r->jam_masuk) && empty($r->jam_pulang)) $sum['belum_checkout']++;
            if (!empty($r->jam_masuk) && !empty($r->jam_pulang)) $sum['lengkap']++;
            $key = $r->nama ?: 'Tanpa Nama';
            if (!isset($sum['by_karyawan'][$key])) $sum['by_karyawan'][$key] = 0;
            $sum['by_karyawan'][$key]++;
        }
        return $sum;
    }

    private function _periode_text($from, $to){
        if ($from || $to) {
            $a = $from ? $this->_tgl_id($from, false) : '...';
            $b = $to ? $this->_tgl_id($to, false) : '...';
            return $a.' s.d '.$b;
        }
        return 'Semua tanggal';
    }

    private function _filter_text($filters){
        $statusMap = $this->_status_filter_options();
        $status = isset($statusMap[$filters['status']]) ? $statusMap[$filters['status']] : 'Semua Status';
        $txt = 'Status: '.$status;
        if (!empty($filters['q'])) $txt .= ' | Pencarian: "'.$filters['q'].'"';
        if (!empty($filters['karyawan']) && $filters['karyawan'] !== 'all') $txt .= ' | ID Karyawan: '.$filters['karyawan'];
        return $txt;
    }

    private function _status_filter_options(){
        return array(
            'all' => 'Semua Status',
            'hadir' => 'Hadir',
            'lengkap' => 'Check-in & Checkout Lengkap',
            'belum_checkout' => 'Belum Checkout',
            'terlambat' => 'Terlambat',
            'pulang_cepat' => 'Pulang Cepat',
            'izin' => 'Izin',
            'sakit' => 'Sakit',
            'cuti' => 'Cuti',
            'alpha' => 'Alpha',
        );
    }

    private function _jam_badge($jam, $status, $tipe){
        if (empty($jam)) return '<span class="badge badge-secondary">-</span>';
        $label = substr($jam, 0, 5);
        $status = (string)$status;
        if ($status === 'terlambat') return '<span class="badge badge-danger">'.$label.' · Terlambat</span>';
        if ($status === 'tepat_waktu') return '<span class="badge badge-success">'.$label.' · Tepat</span>';
        if ($status === 'pulang_cepat') return '<span class="badge badge-warning">'.$label.' · Cepat</span>';
        if ($status === 'normal') return '<span class="badge badge-success">'.$label.' · Normal</span>';
        return '<span class="badge badge-info">'.$label.'</span>';
    }

    private function _status_html($r){
        $txt = $this->_status_text($r);
        $cls = 'secondary';
        if (stripos($txt, 'Terlambat') !== false || stripos($txt, 'Pulang Cepat') !== false) $cls = 'warning';
        if (stripos($txt, 'Belum Checkout') !== false) $cls = 'info';
        if (stripos($txt, 'Lengkap') !== false) $cls = 'success';
        if (stripos($txt, 'Alpha') !== false) $cls = 'danger';
        return '<span class="badge badge-'.$cls.'">'.htmlspecialchars($txt, ENT_QUOTES, 'UTF-8').'</span>';
    }

    private function _status_text($r){
        $base = $r->status_absensi ?: 'hadir';
        if ($base !== 'hadir') return ucfirst($base);
        $parts = array();
        if (!empty($r->jam_masuk) && !empty($r->jam_pulang)) $parts[] = 'Lengkap';
        elseif (!empty($r->jam_masuk)) $parts[] = 'Belum Checkout';
        else $parts[] = 'Belum Check-in';
        if (($r->status_masuk ?: '') === 'terlambat') $parts[] = 'Terlambat';
        if (($r->status_pulang ?: '') === 'pulang_cepat') $parts[] = 'Pulang Cepat';
        return implode(' · ', $parts);
    }

    private function _durasi($masuk, $pulang){
        $plain = $this->_durasi_plain($masuk, $pulang);
        return htmlspecialchars($plain, ENT_QUOTES, 'UTF-8');
    }

    private function _durasi_plain($masuk, $pulang){
        if (empty($masuk) || empty($pulang)) return '-';
        $a = strtotime('2000-01-01 '.$masuk);
        $b = strtotime('2000-01-01 '.$pulang);
        if ($a === false || $b === false || $b < $a) return '-';
        $diff = $b - $a;
        $h = floor($diff / 3600);
        $m = floor(($diff % 3600) / 60);
        return $h.' jam '.$m.' menit';
    }

    private function _foto_thumb($path, $label){
        $url = $this->_safe_file_url($path);
        if (!$url) return '<span class="badge badge-light">'.$label.': -</span>';
        return '<a href="'.$url.'" target="_blank" class="badge badge-primary">'.$label.'</a>';
    }

    private function _foto_detail($path){
        $url = $this->_safe_file_url($path);
        if (!$url) return '<div class="text-muted small">Tidak ada foto</div>';
        return '<a href="'.$url.'" target="_blank"><img src="'.$url.'" style="max-width:100%;border-radius:10px;border:1px solid #ddd"></a>';
    }

    private function _safe_file_url($path){
        $path = trim((string)$path);
        if ($path === '') return '';
        $path = ltrim($path, '/');
        if (preg_match('#^https?://#i', $path)) return $path;
        if (!file_exists(FCPATH.$path)) return base_url($path);
        return base_url($path);
    }

    private function _tgl_id($date, $withTime = false){
        if (empty($date)) return '-';
        $ts = strtotime($date);
        if ($ts === false) return '-';
        $bulan = array(1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agus','Sept','Okt','Nov','Des');
        $res = date('d', $ts).' '.$bulan[(int)date('n', $ts)].' '.date('Y', $ts);
        if ($withTime) $res .= ' '.date('H:i', $ts);
        return $res;
    }

    private function _safe_filename($s){
        $s = preg_replace('/[^A-Za-z0-9_\-]+/', '_', (string)$s);
        return trim($s, '_') ?: 'file';
    }
}
