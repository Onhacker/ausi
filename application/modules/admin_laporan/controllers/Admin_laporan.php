<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin_laporan extends Admin_Controller
{
    private $gemini_api_key;
    private $gemini_model;

    public function __construct(){
        parent::__construct();
        $this->load->helper('menu');
        $this->load->model('M_admin_laporan', 'lm');

        $this->load->config('gemini', false, true);
        $this->gemini_api_key = (string) $this->config->item('gemini_api_key');
        $this->gemini_model   = (string) ($this->config->item('gemini_model') ?: 'gemini-2.5-flash');

        // kalau perlu batasi akses:
        cek_session_akses(get_class($this), $this->session->userdata('admin_session'));
    }

    public function index(){
        $data["controller"] = get_class($this);
        $data["title"]      = "Laporan Keuangan";
        $data["subtitle"]   = "Ringkasan & Cetak";
        $data["content"]    = $this->load->view('Admin_laporan_view',$data,true);
        $this->render($data);
    }

    private function _sanitize_enum($v, array $allowed, $fallback){
        $v = strtolower(trim((string)$v));
        return in_array($v, $allowed, true) ? $v : $fallback;
    }


    /** ====== AJAX: ringkasan angka (POS / Billiard / Pengeluaran / Laba) ====== */
  // === RINGKASAN DASHBOARD (tetap: Laba = POS + Billiard - Pengeluaran) ===
public function summary_json(){
    $f = $this->_parse_filter();

    $pos  = $this->lm->sum_pos($f)          ?: ['count'=>0,'total'=>0,'by_method'=>[]];
    $bil  = $this->lm->sum_billiard($f)     ?: ['count'=>0,'total'=>0,'by_method'=>[]];
    $peng = $this->lm->sum_pengeluaran($f)  ?: ['count'=>0,'total'=>0,'by_kategori'=>[]];
    $kur  = $this->lm->sum_kurir($f)        ?: ['count'=>0,'total_fee'=>0,'by_method'=>[]];
    $kp   = $this->lm->sum_kursi_pijat($f)  ?: ['count'=>0,'total'=>0];
    $ps   = $this->lm->sum_ps($f)           ?: ['count'=>0,'total'=>0];

    $pos  = ['count'=>(int)($pos['count']??0),'total'=>(int)($pos['total']??0),'by_method'=>(array)($pos['by_method']??[])];
    $bil  = ['count'=>(int)($bil['count']??0),'total'=>(int)($bil['total']??0),'by_method'=>(array)($bil['by_method']??[])];
    $peng = ['refund'=>(int)($peng['refund']??0),'count'=>(int)($peng['count']??0),'total'=>(int)($peng['total']??0),'by_kategori'=>(array)($peng['by_kategori']??[])];
    $kur  = ['count'=>(int)($kur['count']??0),'total_fee'=>(int)($kur['total_fee']??0),'by_method'=>(array)($kur['by_method']??[])];
    $kp   = ['count'=>(int)($kp['count']??0),'total'=>(int)($kp['total']??0)];
    $ps   = ['count'=>(int)($ps['count']??0),'total'=>(int)($ps['total']??0)];

    $labaTotal = $pos['total'] + $bil['total'] + $kp['total'] + $ps['total'] - $peng['total'];

    $out = [
        'success'     => true,
        'filter'      => $f,
        'pos'         => $pos,
        'billiard'    => $bil,
        'pengeluaran' => $peng,
        'kurir'       => $kur,
        'kursi_pijat' => $kp,
        'ps'          => $ps,
        'meta'        => [
            'kurir_subset_of_pos' => true,
            'laba_formula'        => 'pos + billiard + kursi_pijat + ps - pengeluaran',
        ],
        'laba'        => ['total' => $labaTotal],
    ];
    return $this->output
        ->set_content_type('application/json','utf-8')
        ->set_output(json_encode($out));
}



public function print_kursi_pijat(){
    $f = $this->_parse_filter();

    $rows = $this->lm->fetch_kursi_pijat($f);
    $sum  = $this->lm->sum_kursi_pijat($f);

    $data = [
        'method_note' => true,
        'title'  => 'Laporan Kursi Pijat',
        'period' => $this->_period_label($f),
        'rows'   => $rows,
        'sum'    => $sum,
        'f'      => $f,
        'idr'    => function($x){ return $this->_idr($x); },
    ];

    $safePeriod = preg_replace('/[^0-9A-Za-z_-]+/', '_', (string)$data['period']);
    $safePeriod = trim($safePeriod, '_');
    if ($safePeriod === '') $safePeriod = date('Ymd');
    $filename = 'laporan_kursi_pijat_' . $safePeriod . '.pdf';

    $html = $this->load->view('admin_laporan/pdf_kursi_pijat', $data, true);
    $this->_pdf($data['title'], $html, $filename);
}


// === CETAK POS (pakai grand_total_net) ===
public function print_pos(){
    $f = $this->_parse_filter();

    // rakit data buat view
    $data = [
        'title'  => 'Laporan Cafe (Transaksi Lunas)',
        'period' => $this->_period_label($f),
        'rows'   => $this->lm->fetch_pos($f),    // sudah ada grand_total_net
        'sum'    => $this->lm->sum_pos($f),      // sudah net ongkir=1
        'f'      => $f,
        'idr'    => function($x){ return $this->_idr($x); },
    ];

    // bikin nama file PDF pakai periode
    // contoh period: "01 Okt 2025 s.d 30 Okt 2025"
    // kita sanitize biar aman jadi: "01_Okt_2025_s_d_30_Okt_2025"
    $safePeriod = preg_replace('/[^0-9A-Za-z_-]+/', '_', $data['period']);
    $safePeriod = trim($safePeriod, '_'); // buang _ di awal/akhir kalau ada

    $filename = 'laporan_cafe_' . $safePeriod . '.pdf';

    // render HTML view jadi string
    $html = $this->load->view('admin_laporan/pdf_pos', $data, true);

    // kirim ke generator PDF
    $this->_pdf($data['title'], $html, $filename);
}


// === CETAK KURIR (tampilkan semua; ongkir=1 dianggap 0; skip kurir invalid) ===
public function print_kurir(){
    $f = $this->_parse_filter();
    $f['mode'] = 'delivery';

    $rows = $this->lm->fetch_pos($f); // ada delivery_fee_net

    $rows_out   = [];
    $total_fee  = 0;
    $by_method  = [];

    if (!empty($rows)){
        foreach ($rows as $r){
            // Ambil metode bayar (paid_method / paid_methode)
            $pmKeyRaw = $r->paid_method ?? $r->paid_methode ?? '';
            $k = strtolower(trim((string)$pmKeyRaw));

            // Hitung feeNet (support ongkir = 1 => gratis)
            $feeRaw = (int)($r->delivery_fee ?? 0);
            $feeNet = (int)($r->delivery_fee_net ?? (($feeRaw===1 && ($k==='transfer'||$k==='qris')) ? 0 : $feeRaw));

            $cid   = (int)($r->courier_id   ?? 0);
            $cname = trim((string)($r->courier_name ?? ''));
            if ($cid <= 0 && $cname === '') continue; // kurir invalid → skip

            // pastikan feeNet final
            $feeNet = (int)($r->delivery_fee_net ?? (((int)($r->delivery_fee ?? 0) === 1) ? 0 : (int)($r->delivery_fee ?? 0)));

            $pmKeyRaw = $r->paid_method ?? $r->paid_methode ?? '';
            $k = strtolower(trim((string)$pmKeyRaw)) ?: '-';
            if (!isset($by_method[$k])) $by_method[$k] = 0;
            $by_method[$k] += $feeNet;

            $rows_out[] = $r;
            $total_fee  += $feeNet;
        }
    }

    $data = [
        'title'  => 'Laporan Kurir (Delivery)',
        'period' => $this->_period_label($f),
        'rows'   => $rows_out,
        'sum'    => [
            'count'     => count($rows_out),
            'total_fee' => $total_fee,
            'by_method' => $by_method
        ],
        'f'      => $f,
        'idr'    => function($x){ return $this->_idr($x); },
    ];

    // build nama file pakai period
    $safePeriod = preg_replace('/[^0-9A-Za-z_-]+/', '_', (string)$data['period']);
    $safePeriod = trim($safePeriod, '_');
    if ($safePeriod === '') {
        $safePeriod = date('Ymd');
    }
    $filename = 'laporan_kurir_' . $safePeriod . '.pdf';

    $html = $this->load->view('admin_laporan/pdf_kurir', $data, true);
    $this->_pdf($data['title'], $html, $filename);
}


public function print_billiard(){
    $f = $this->_parse_filter();
    $data = [
        'title'  => 'Laporan Billiard (Terkonfirmasi)',
        'period' => $this->_period_label($f),
        'rows'   => $this->lm->fetch_billiard($f),
        'sum'    => $this->lm->sum_billiard($f),
        'f'      => $f,
        'idr'    => function($x){ return $this->_idr($x); },
    ];

    // nama file dinamis
    $safePeriod = preg_replace('/[^0-9A-Za-z_-]+/', '_', (string)$data['period']);
    $safePeriod = trim($safePeriod, '_');
    if ($safePeriod === '') {
        $safePeriod = date('Ymd');
    }
    $filename = 'laporan_billiard_' . $safePeriod . '.pdf';

    $html = $this->load->view('admin_laporan/pdf_billiard', $data, true);
    $this->_pdf($data['title'], $html, $filename);
}


public function print_refund(){
    if (!user_can_mod('admin_refund')) show_error('Akses laporan refund ditolak.',403);
    $f = $this->_parse_filter();
    $rows = $this->lm->fetch_refund($f);
    $total = $manual = 0;
    foreach ($rows as $r) {
        $total += (int)$r->jumlah;
        if (!$r->refund_id) $manual += (int)$r->jumlah;
    }
    $title = 'Laporan Refund';
    $period = $this->_period_label($f);
    $idr = function($n){ return $this->_idr($n); };
    $html = $this->load->view('admin_laporan/pdf_refund',
        compact('title','period','rows','total','manual','idr','f'),true);
    $filename = 'refund_'.date('Ymd_Hi',strtotime($f['date_from'])).'_'.date('Ymd_Hi',strtotime($f['date_to'])).'.pdf';
    $this->_pdf($title,$html,$filename);
}

public function print_pengeluaran(){
    $f = $this->_parse_filter();
    $data = [
        'title'  => 'Laporan Pengeluaran',
        'period' => $this->_period_label($f),
        'rows'   => $this->lm->fetch_pengeluaran($f),
        'sum'    => $this->lm->sum_pengeluaran($f),
        'f'      => $f,
        'idr'    => function($x){ return $this->_idr($x); },
    ];

    // nama file dinamis
    $safePeriod = preg_replace('/[^0-9A-Za-z_-]+/', '_', (string)$data['period']);
    $safePeriod = trim($safePeriod, '_');
    if ($safePeriod === '') {
        $safePeriod = date('Ymd');
    }
    $filename = 'laporan_pengeluaran_' . $safePeriod . '.pdf';

    $html = $this->load->view('admin_laporan/pdf_pengeluaran', $data, true);
    $this->_pdf($data['title'], $html, $filename);
}

// aktifan ini bulan depan
// public function print_laba(){
//     $f = $this->_parse_filter();

//     $sumPos = $this->lm->sum_pos($f);
//     $sumBil = $this->lm->sum_billiard($f);
//     $sumPen = $this->lm->sum_pengeluaran($f);
//     $sumKP  = $this->lm->sum_kursi_pijat($f);

//     // Laba final: Cafe + Billiard + Kursi Pijat - Pengeluaran
//     $laba = (int)$sumPos['total'] + (int)$sumBil['total'] + (int)$sumKP['total']  - (int)$sumPen['total'];

//     $data = [
//         'title'  => 'Laporan Laba',
//         'period' => $this->_period_label($f),
//         'sumPos' => $sumPos,
//         'sumBil' => $sumBil,
//         'sumPen' => $sumPen,
//         'sumKP'  => $sumKP,
//         'laba'   => $laba,
//         'f'      => $f,
//         'idr'    => function($x){ return $this->_idr($x); },
//     ];

//     $safePeriod = preg_replace('/[^0-9A-Za-z_-]+/', '_', (string)$data['period']);
//     $safePeriod = trim($safePeriod, '_');
//     if ($safePeriod === '') $safePeriod = date('Ymd');
//     $filename = 'laporan_laba_' . $safePeriod . '.pdf';

//     $html = $this->load->view('admin_laporan/pdf_laba', $data, true);
//     $this->_pdf($data['title'], $html, $filename);
// }

public function print_laba(){
    $f = $this->_parse_filter();

    // ===== SUM ASAL SISTEM =====
    $sumPos = $this->lm->sum_pos($f);
    $sumBil = $this->lm->sum_billiard($f);
    $sumPen = $this->lm->sum_pengeluaran($f);
    $sumKP  = $this->lm->sum_kursi_pijat($f);
    $sumPS  = $this->lm->sum_ps($f);

    // ===== LABA FINAL =====
    // Laba final: Cafe + Billiard + Kursi Pijat + PS − Pengeluaran
    $laba = (int)($sumPos['total'] ?? 0)
          + (int)($sumBil['total'] ?? 0)
          + (int)($sumKP['total']  ?? 0)
          + (int)($sumPS['total']  ?? 0)
          - (int)($sumPen['total'] ?? 0);

    $data = [
        'method_note' => true,
        'title'        => 'Laporan Laba',
        'period'       => $this->_period_label($f),
        'sumPos'       => $sumPos,
        'sumBil'       => $sumBil,
        'sumPen'       => $sumPen,
        'sumKP'        => $sumKP,
        'sumPS'        => $sumPS,
        // 'manualInput' dihapus, tidak dipakai lagi
        'laba'         => $laba,
        'f'            => $f,
        'idr'          => function($x){ return $this->_idr($x); },
    ];

    $safePeriod = preg_replace('/[^0-9A-Za-z_-]+/', '_', (string)$data['period']);
    $safePeriod = trim($safePeriod, '_');
    if ($safePeriod === '') $safePeriod = date('Ymd');
    $filename = 'laporan_laba_' . $safePeriod . '.pdf';

    $html = $this->load->view('admin_laporan/pdf_laba', $data, true);
    $this->_pdf($data['title'], $html, $filename);
}



    /* ===================== Helpers ===================== */

    private function _parse_filter(): array {
        $date_from = trim((string)$this->input->get_post('date_from'));
        $date_to   = trim((string)$this->input->get_post('date_to'));
         $preset = $this->_sanitize_enum($this->input->get_post('preset'),
        ['today','yesterday','this_week','this_month','range'],'today');
        $metode = $this->_sanitize_enum($this->input->get_post('metode'),
            ['all','cash','qris','transfer'],'all');
        $mode   = $this->_sanitize_enum($this->input->get_post('mode'),
            ['all','walkin','dinein','delivery'],'all');
        $status = $this->_sanitize_enum($this->input->get_post('status'),
            ['all','paid','unpaid','void','cancel','done'],'all');

        // ====== NEW: ambil jam dari request ======
        $time_from = trim((string)$this->input->get_post('time_from')) ?: '00:00';
        $time_to   = trim((string)$this->input->get_post('time_to'))   ?: '23:59';
        // validasi format HH:MM
        $reHHMM = '/^(2[0-3]|[01]\d):([0-5]\d)$/';
        if (!preg_match($reHHMM, $time_from)) $time_from = '00:00';
        if (!preg_match($reHHMM, $time_to))   $time_to   = '23:59';

        // hitung tanggal (Asia/Makassar)
        $tz  = new DateTimeZone('Asia/Makassar');
        $now = new DateTime('now', $tz);

        switch ($preset){
            case 'yesterday':
                $start = (clone $now)->modify('-1 day')->setTime(0,0,0);
                $end   = (clone $now)->modify('-1 day')->setTime(23,59,59);
                break;

            case 'this_week':
                $dow   = (int)$now->format('N'); // 1..7
                $start = (clone $now)->modify('-'.($dow-1).' days')->setTime(0,0,0);
                $end   = (clone $start)->modify('+6 days')->setTime(23,59,59);
                break;

            case 'this_month':
                $start = new DateTime($now->format('Y-m-01 00:00:00'), $tz);
                $end   = (clone $start)->modify('last day of this month')->setTime(23,59,59);
                break;

            case 'range':
                $start = $date_from ? DateTime::createFromFormat('Y-m-d', $date_from, $tz) : (clone $now)->setTime(0,0,0);
                $end   = $date_to   ? DateTime::createFromFormat('Y-m-d', $date_to,   $tz) : (clone $now)->setTime(23,59,59);
                if ($start){ $start->setTime(0,0,0); } else { $start = (clone $now)->setTime(0,0,0); }
                if ($end){   $end->setTime(23,59,59); } else { $end   = (clone $now)->setTime(23,59,59); }
                break;

            case 'today':
            default:
                $start = (clone $now)->setTime(0,0,0);
                $end   = (clone $now)->setTime(23,59,59);
        }

        // ====== NEW: terapkan jam spesifik ======
        // time_from → detik=00, time_to → detik=59 agar 1 menit utuh
        list($h1,$m1) = array_map('intval', explode(':',$time_from));
        list($h2,$m2) = array_map('intval', explode(':',$time_to));

        $start->setTime($h1, $m1, 0);
        $end->setTime($h2, $m2, 59);

        // ====== NEW: jika lintas tengah malam (end < start) → geser end +1 day ======
        if ($end < $start){
            $end->modify('+1 day');
        }

        return [
            'preset'     => $preset,
            'date_from'  => $start->format('Y-m-d H:i:s'),
            'date_to'    => $end->format('Y-m-d H:i:s'),
            'time_from'  => $time_from,   // opsional, berguna untuk debug/log
            'time_to'    => $time_to,     // opsional
            'metode'     => $metode,
            'mode'       => $mode,
            'status'     => $status,
        ];
    }


    private function _idr($n){ return 'Rp '.number_format((int)$n,0,',','.'); }

   private function _period_label(array $f){
    $tz = new DateTimeZone('Asia/Makassar');

    $rawFrom = $f['date_from'] ?? '';
    $rawTo   = $f['date_to']   ?? '';

    $df = DateTime::createFromFormat('Y-m-d H:i:s', $rawFrom, $tz)
        ?: new DateTime($rawFrom ?: 'now', $tz);
    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $rawTo,   $tz)
        ?: new DateTime($rawTo   ?: 'now', $tz);

    $pmap = [
        'today'      => 'Hari ini',
        'yesterday'  => 'Kemarin',
        'this_week'  => 'Minggu ini',
        'this_month' => 'Bulan ini',
        'range'      => 'Periode khusus',
        'custom'     => 'Periode khusus',
        'last_week'  => 'Minggu lalu',
        'last_month' => 'Bulan lalu',
        'this_year'  => 'Tahun ini',
        'last_year'  => 'Tahun lalu',
    ];

    $label = $pmap[$f['preset'] ?? 'today'] ?? 'Periode';

    return $label.' ('.$df->format('d/m/Y H:i').' — '.$dt->format('d/m/Y H:i').')';
}

/** 🔒 Paksa batas periode sesuai role.
 *  Admin: bebas.
 *  Non-admin: hanya 'today' & 'yesterday'. Selain itu akan dipaksa 'today'.
 */
// private function _enforce_period_acl(array $f): array
// {
//     $isAdmin = ($this->session->userdata('admin_username') === 'admin');
//     $preset  = $f['preset'] ?? 'today';

//     // Admin: tak perlu ubah apa pun
//     if ($isAdmin) {
//         return $f;
//     }

//     // Non-admin: hanya boleh today / yesterday
//     if ($preset !== 'today' && $preset !== 'yesterday') {
//         $preset = 'today';
//     }

//     $tz  = new DateTimeZone('Asia/Makassar');
//     $now = new DateTime('now', $tz);

//     if ($preset === 'yesterday') {
//         $start = (clone $now)->setTime(0,0,0)->modify('-1 day');
//         $end   = (clone $start)->setTime(23,59,59);
//     } else { // today
//         $start = (clone $now)->setTime(0,0,0);
//         $end   = (clone $now)->setTime(23,59,59);
//     }

//     $f['preset']    = $preset;
//     $f['date_from'] = $start->format('Y-m-d H:i:s');
//     $f['date_to']   = $end->format('Y-m-d H:i:s');
//     return $f;
// }

private function _enforce_period_acl(array $f): array
{
    // Tidak ada pembatasan berdasarkan session/role lagi.
    // Semua preset diterima. Jika 'custom' dikirim dengan date_from & date_to,
    // kita pakai apa adanya (dinormalisasi). Default: today.
    $tz  = new DateTimeZone('Asia/Makassar');
    $now = new DateTime('now', $tz);

    $preset = strtolower(trim((string)($f['preset'] ?? 'today')));

    // Jika custom & ada date_from/date_to → pakai itu
    if ($preset === 'custom' && !empty($f['date_from']) && !empty($f['date_to'])) {
        try { $start = new DateTime((string)$f['date_from'], $tz); }
        catch (\Exception $e) { $start = (clone $now)->setTime(0,0,0); }

        try { $end = new DateTime((string)$f['date_to'], $tz); }
        catch (\Exception $e) { $end = (clone $start)->setTime(23,59,59); }

        // Jaga urutan start <= end
        if ($end < $start) { [$start, $end] = [$end, $start]; }

        // Clamp ke detik penuh
        $start = (clone $start)->setTime((int)$start->format('H'), (int)$start->format('i'), (int)$start->format('s'));
        $end   = (clone $end)->setTime((int)$end->format('H'), (int)$end->format('i'), (int)$end->format('s'));
    } else {
        // Preset umum (tambahkan/kurangi sesuai kebutuhanmu)
        switch ($preset) {
            case 'yesterday':
                $start = (clone $now)->setTime(0,0,0)->modify('-1 day');
                $end   = (clone $start)->setTime(23,59,59);
                break;

            case 'this_week': { // Senin..Minggu minggu ini
                $dow   = (int)$now->format('N'); // 1..7 (Mon..Sun)
                $start = (clone $now)->modify('-'.($dow-1).' days')->setTime(0,0,0);
                $end   = (clone $start)->modify('+6 days')->setTime(23,59,59);
                break;
            }

            case 'last_week': { // Senin..Minggu minggu lalu
                $dow   = (int)$now->format('N');
                $end   = (clone $now)->modify('-'.$dow.' days')->setTime(23,59,59); // Minggu lalu
                $start = (clone $end)->modify('-6 days')->setTime(0,0,0);
                break;
            }

            case 'this_month':
                $start = (clone $now)->modify('first day of this month')->setTime(0,0,0);
                $end   = (clone $now)->modify('last day of this month')->setTime(23,59,59);
                break;

            case 'last_month':
                $start = (clone $now)->modify('first day of last month')->setTime(0,0,0);
                $end   = (clone $now)->modify('last day of last month')->setTime(23,59,59);
                break;

            case 'this_year':
                $start = (clone $now)->setDate((int)$now->format('Y'), 1, 1)->setTime(0,0,0);
                $end   = (clone $now)->setDate((int)$now->format('Y'),12,31)->setTime(23,59,59);
                break;

            case 'last_year': {
                $y     = (int)$now->format('Y') - 1;
                $start = (clone $now)->setDate($y, 1, 1)->setTime(0,0,0);
                $end   = (clone $now)->setDate($y,12,31)->setTime(23,59,59);
                break;
            }

            case 'today':
            default:
                $preset = 'today';
                $start  = (clone $now)->setTime(0,0,0);
                $end    = (clone $now)->setTime(23,59,59);
        }
    }

    $f['preset']    = $preset;
    $f['date_from'] = $start->format('Y-m-d H:i:s');
    $f['date_to']   = $end->format('Y-m-d H:i:s');
    return $f;
}


    private function _pdf($title, $html, $filename='laporan.pdf'){
        $this->load->library('pdf'); // TCPDF wrapper
        
        $pdf = new Pdf('L', PDF_UNIT, 'A4', true, 'UTF-8', false);

        $pdf->SetCreator('AusiApp');
        $pdf->SetAuthor('AusiApp');
        $pdf->SetTitle($title);
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(TRUE, 10);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        // PAKSA landscape DI SINI
        $pdf->AddPage('L', 'A4');

        $pdf->SetFont('dejavusans','',9);
        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->Output($filename, 'I');
        exit;
    }


    private function _pdfx($title, $html, $filename='laporan.pdf'){
        $this->load->library('pdf'); // TCPDF wrapper
        
        $pdf = new Pdf('L', PDF_UNIT, 'A4', true, 'UTF-8', false);

        // $pdf = new pdf('L', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('AusiApp');
        $pdf->SetAuthor('AusiApp');
        $pdf->SetTitle($title);
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(TRUE, 10);
        $pdf->setPrintHeader(false);   // <— matikan header (menghilangkan garis atas)
        $pdf->setPrintFooter(false);   // opsional: matikan footer

        $pdf->AddPage();
        $pdf->SetFont('dejavusans','',9);
        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->Output($filename, 'I'); // inline
        exit;
    }
    /** ==============================
     * HALAMAN STATISTIK GRAFIK
     * ============================== */
    public function chart(){
        // halaman HTML yg berisi filter + container chart
        $data["controller"] = get_class($this);
        $data["title"]      = "Statistik";
        $data["subtitle"]   = "Statistik Grafik";
        $data["content"]    = $this->load->view('Admin_laporan_chart',$data,true);
        $this->render($data);
    }

    public function wablas(){
        // halaman HTML yg berisi filter + container chart
        $data["web"] = $this->om->web_me();
        $data["controller"] = get_class($this);
        $data["title"]      = "Wa";
        $data["subtitle"]   = "Wa";
        $data["content"]    = $this->load->view('wablas',$data,true);
        $this->render($data);
    }

    /**
     * AJAX DATA UNTUK HIGHCHARTS
     * return json:
     * {
     *   success: true,
     *   categories: ["2025-10-28", "2025-10-29", ...],
     *   cafe: [120000, 90000, ...],
     *   billiard: [...],
     *   pengeluaran: [...],
     *   laba: [...],
     *   total_rekap: {cafe:..., billiard:..., pengeluaran:..., laba:...},
     *   filter: {...}
     * }
     */
    public function chart_data(){
    $f = $this->_parse_filter();

    $cafeMap        = $this->lm->agg_daily_pos($f);
    $billiardMap    = $this->lm->agg_daily_billiard($f);
    $pengeluaranMap = $this->lm->agg_daily_pengeluaran($f);
    $kpMap          = $this->lm->agg_daily_kursi_pijat($f);
    $psMap          = $this->lm->agg_daily_ps($f);

    $tz = new DateTimeZone('Asia/Makassar');
    $startDay = DateTime::createFromFormat('Y-m-d H:i:s', $f['date_from'], $tz) ?: new DateTime($f['date_from'], $tz);
    $endDay   = DateTime::createFromFormat('Y-m-d H:i:s', $f['date_to'],   $tz) ?: new DateTime($f['date_to'],   $tz);

    $loopStart = clone $startDay; $loopStart->setTime(0,0,0);
    $loopEnd   = clone $endDay;   $loopEnd->setTime(23,59,59);

    $categories=[]; $cafeArr=[]; $bilArr=[]; $pengArr=[]; $kpArr=[]; $psArr=[]; $labaArr=[];
    $sumCafe=0; $sumBil=0; $sumPeng=0; $sumKP=0; $sumPS=0; $sumLaba=0;

    $cur = clone $loopStart;
    while ($cur <= $loopEnd){
        $key = $cur->format('Y-m-d');

        $c  = (int)($cafeMap[$key]        ?? 0);
        $b  = (int)($billiardMap[$key]    ?? 0);
        $kp = (int)($kpMap[$key]          ?? 0);
        $ps = (int)($psMap[$key]          ?? 0);
        $pe = (int)($pengeluaranMap[$key] ?? 0);

        $l  = $c + $b + $kp + $ps - $pe;

        $categories[] = $key;
        $cafeArr[] = $c;
        $bilArr[]  = $b;
        $kpArr[]   = $kp;
        $psArr[]   = $ps;
        $pengArr[] = $pe;
        $labaArr[] = $l;

        $sumCafe += $c;
        $sumBil  += $b;
        $sumKP   += $kp;
        $sumPS   += $ps;
        $sumPeng += $pe;
        $sumLaba += $l;

        $cur->modify('+1 day');
    }

    $out = [
        'success'       => true,
        'filter'        => $f,
        'categories'    => $categories,
        'cafe'          => $cafeArr,
        'billiard'      => $bilArr,
        'kursi_pijat'   => $kpArr,
        'ps'            => $psArr,
        'pengeluaran'   => $pengArr,
        'laba'          => $labaArr,
        'total_rekap'   => [
            'cafe'        => $sumCafe,
            'billiard'    => $sumBil,
            'kursi_pijat' => $sumKP,
            'ps'          => $sumPS,
            'pengeluaran' => $sumPeng,
            'laba'        => $sumLaba,
        ],
    ];

    return $this->output
        ->set_content_type('application/json','utf-8')
        ->set_output(json_encode($out));
}


public function print_ps(){
    $f = $this->_parse_filter();

    $rows = $this->lm->fetch_ps($f);
    $sum  = $this->lm->sum_ps($f);

    $data = [
        'method_note' => true,
        'title'  => 'Laporan PlayStation (PS)',
        'period' => $this->_period_label($f),
        'rows'   => $rows,
        'sum'    => $sum,
        'f'      => $f,
        'idr'    => function($x){ return $this->_idr($x); },
    ];

    $safePeriod = preg_replace('/[^0-9A-Za-z_-]+/', '_', (string)$data['period']);
    $safePeriod = trim($safePeriod, '_');
    if ($safePeriod === '') $safePeriod = date('Ymd');
    $filename = 'laporan_ps_' . $safePeriod . '.pdf';

    $html = $this->load->view('admin_laporan/pdf_ps', $data, true);
    $this->_pdf($data['title'], $html, $filename);
}

    /** ====== ANALISA BISNIS DENGAN GEMINI (AJAX) ====== */
    public function analisa_bisnis()
{
    if ( ! $this->input->is_ajax_request()) {
        show_404();
    }

    // ========== RATE LIMIT: MAX 3 KALI DALAM 1 MENIT PER SESSION ==========
    $rateKey   = 'analisa_bisnis_hits';
    $nowUnix   = time();
    $window    = 60; // 60 detik
    $maxCalls  = 3;

    $hits = $this->session->userdata($rateKey);
    if ( ! is_array($hits)) {
        $hits = [];
    }

    // buang hit yang sudah lewat dari 60 detik
    $hits = array_filter($hits, function($ts) use ($nowUnix, $window){
        return ($nowUnix - (int)$ts) < $window;
    });

    if (count($hits) >= $maxCalls) {
        $this->session->set_userdata($rateKey, $hits);

        return $this->output
            ->set_content_type('application/json','utf-8')
            ->set_output(json_encode([
                'success'      => false,
                'rate_limited' => true,
                'error'        => 'Hanya bisa menganalisis maksimal 3 kali dalam 1 menit. Coba lagi beberapa saat lagi.',
            ]));
    }

    // masih di bawah limit → tambahkan hit baru
    $hits[] = $nowUnix;
    $this->session->set_userdata($rateKey, $hits);

    // ========== FILTER & LABEL PERIODE ==========
    $f           = $this->_parse_filter();
    $periodLabel = $this->_period_label($f);

    // ========== INFO WAKTU (SUPAYA TAHU MASIH PAGI / PERIODE BELUM SELESAI) ==========
    $tz  = new DateTimeZone('Asia/Makassar');
    $now = new DateTime('now', $tz);

    try {
        $df = DateTime::createFromFormat('Y-m-d H:i:s', $f['date_from'], $tz)
            ?: new DateTime($f['date_from'], $tz);
    } catch (\Exception $e) {
        $df = new DateTime('now', $tz);
    }

    try {
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $f['date_to'], $tz)
            ?: new DateTime($f['date_to'], $tz);
    } catch (\Exception $e) {
        $dt = new DateTime('now', $tz);
    }

    $infoWaktu  = "Informasi waktu server saat ini untuk konteks analisa:\n";
    $infoWaktu .= "- Waktu sekarang: " . $now->format('d/m/Y H:i') . " WITA\n";
    $infoWaktu .= "- Periode filter: " . $df->format('d/m/Y H:i') . " s.d " . $dt->format('d/m/Y H:i') . " WITA\n";

    $periodeMasihBerjalan = false;

    if ($now >= $df && $now <= $dt) {
        $periodeMasihBerjalan = true;

        if ($df->format('Y-m-d') === $dt->format('Y-m-d')) {
            $infoWaktu .= "Catatan penting: Periode ini masih BERJALAN pada hari yang sama dan belum selesai (baru sampai sekitar jam "
                        . $now->format('H:i') . ").\n";
            $infoWaktu .= "Angka-angka ini harus dianggap SEMENTARA, bukan hasil akhir satu hari penuh.\n";
        } else {
            $infoWaktu .= "Catatan penting: Periode ini masih BERJALAN (beberapa hari ke depan belum selesai sepenuhnya).\n";
            $infoWaktu .= "Analisa sebaiknya dianggap sementara.\n";
        }
    } else {
        if ($dt < $now) {
            $infoWaktu .= "Periode ini sudah SELESAI (masa lalu), kamu boleh memberikan kesimpulan final untuk periode ini.\n";
        } else {
            $infoWaktu .= "Periode filter berada di masa depan dibanding waktu sekarang. Jika datanya nol, anggap saja belum ada transaksi.\n";
        }
    }

    // ========== AMBIL ANGKA RINGKASAN ==========
    $pos  = $this->lm->sum_pos($f)          ?: ['count'=>0,'total'=>0,'by_method'=>[]];
    $bil  = $this->lm->sum_billiard($f)     ?: ['count'=>0,'total'=>0,'by_method'=>[]];
    $peng = $this->lm->sum_pengeluaran($f)  ?: ['count'=>0,'total'=>0,'by_kategori'=>[]];
    $kur  = $this->lm->sum_kurir($f)        ?: ['count'=>0,'total_fee'=>0,'by_method'=>[]];
    $kp   = $this->lm->sum_kursi_pijat($f)  ?: ['count'=>0,'total'=>0];
    $ps   = $this->lm->sum_ps($f)           ?: ['count'=>0,'total'=>0];

    $posCount   = (int)($pos['count'] ?? 0);
    $posTotal   = (int)($pos['total'] ?? 0);
    $bilCount   = (int)($bil['count'] ?? 0);
    $bilTotal   = (int)($bil['total'] ?? 0);
    $kpCount    = (int)($kp['count'] ?? 0);
    $kpTotal    = (int)($kp['total'] ?? 0);
    $psCount    = (int)($ps['count'] ?? 0);
    $psTotal    = (int)($ps['total'] ?? 0);
    $pengCount  = (int)($peng['count'] ?? 0);
    $pengTotal  = (int)($peng['total'] ?? 0);
    $kurCount   = (int)($kur['count'] ?? 0);
    $kurTotal   = (int)($kur['total_fee'] ?? 0);

    $labaTotal  = $posTotal + $bilTotal + $kpTotal + $psTotal - $pengTotal;

    // ========== LABEL FILTER METODE & MODE ==========
    $metodeLabelMap = [
        'all'      => 'semua metode pembayaran',
        'cash'     => 'hanya pembayaran tunai (cash)',
        'qris'     => 'hanya pembayaran via QRIS',
        'transfer' => 'hanya pembayaran via transfer'
    ];
    $modeLabelMap = [
        'all'      => 'semua mode penjualan',
        'walkin'   => 'hanya Walk-in / Takeaway',
        'dinein'   => 'hanya Dine-in (makan di tempat)',
        'delivery' => 'hanya Delivery'
    ];

    $metode = $f['metode'] ?? 'all';
    $mode   = $f['mode']   ?? 'all';

    $metodeLabel = $metodeLabelMap[$metode] ?? $metode;
    $modeLabel   = $modeLabelMap[$mode]     ?? $mode;

    // ========== CATATAN KHUSUS MODE (SUPAYA AI BENERAN BACA WALKIN / DINEIN / DELIVERY) ==========
    $modeSpecificNote = '';
    switch ($mode) {
        case 'dinein':
            $modeSpecificNote = "Catatan penting: semua angka Cafe yang muncul HANYA transaksi DINE-IN (makan di tempat), tidak mencakup walk-in/takeaway maupun delivery.\n";
            break;
        case 'walkin':
            $modeSpecificNote = "Catatan penting: semua angka Cafe yang muncul HANYA transaksi WALK-IN/TAKEAWAY, tidak mencakup dine-in maupun delivery.\n";
            break;
        case 'delivery':
            $modeSpecificNote = "Catatan penting: semua angka Cafe yang muncul HANYA transaksi DELIVERY, tidak mencakup dine-in maupun walk-in/takeaway.\n";
            break;
        default:
            $modeSpecificNote = "Catatan: angka Cafe menggabungkan semua mode (dine-in, walk-in/takeaway, dan delivery).\n";
            break;
    }

    // ========= SUSUN PROMPT UNTUK GEMINI =========
    $prompt  = "Kamu adalah konsultan bisnis untuk sebuah usaha bernama AUSI Cafe & Billiard, "
             . "yang memiliki beberapa unit: Cafe, Billiard, Kursi Pijat, dan PlayStation.\n";
    $prompt .= "Fokuskan analisa pada bisnis cafe dan billiard sebagai inti usaha, lalu kaitkan juga dengan kursi pijat dan PlayStation sebagai pendukung.\n";
    $prompt .= "Buat analisa bisnis dalam Bahasa Indonesia yang sopan tapi santai, mudah dipahami, dan actionable. Hindari topik sensitif seperti SARA, politik, atau hal-hal di luar konteks bisnis.\n\n";

    $prompt .= "Periode data: {$periodLabel}\n";
    $prompt .= "Filter metode pembayaran: {$metodeLabel}\n";
    $prompt .= "Filter mode penjualan POS cafe: {$modeLabel}\n\n";

    // INFO WAKTU + MODE MASUK KE PROMPT
    $prompt .= $infoWaktu . "\n";
    $prompt .= $modeSpecificNote . "\n";

    // Instruksi: kalau periode masih berjalan → analisa sementara saja
    if ($periodeMasihBerjalan) {
        $prompt .= "PERHATIKAN: Periode masih BERJALAN (belum selesai). ";
        $prompt .= "Jadi, semua analisa harus dianggap SEMENTARA.\n";
        $prompt .= "- Jangan menulis seolah-olah satu hari penuh sudah selesai.\n";
        $prompt .= "- Gunakan frasa seperti 'di jam-jam awal', 'sementara ini', atau 'berdasarkan data sementara'.\n";
        $prompt .= "- Hindari kalimat yang terlalu final seperti 'hari ini sepi sekali' seolah-olah sudah menutup buku.\n\n";
    } else {
        $prompt .= "Periode sudah selesai, kamu boleh memberi kesimpulan final untuk periode tersebut.\n\n";
    }

    // Instruksi tambahan: kalau mode bukan all, jangan sok bahas mode lain
    if ($mode !== 'all') {
        $prompt .= "Perhatian khusus: data Cafe yang kamu analisa HANYA untuk mode '{$mode}' ({$modeLabel}).\n";
        $prompt .= "- Jangan membuat asumsi tentang performa mode lain yang tidak ada di data.\n";
        $prompt .= "- Saat membahas Cafe, jelaskan bahwa ini adalah performa untuk channel tersebut saja (bukan seluruh cafe).\n\n";
    }

    $prompt .= "Data ringkasan (ANGKA ADALAH NOMINAL DALAM RUPIAH TANPA TITIK PEMISAH):\n";
    $prompt .= "- Cafe: omzet_total = {$posTotal}, jumlah_transaksi = {$posCount}\n";
    $prompt .= "- Billiard: omzet_total = {$bilTotal}, jumlah_transaksi = {$bilCount}\n";
    $prompt .= "- Kursi pijat: omzet_total = {$kpTotal}, jumlah_transaksi = {$kpCount}\n";
    $prompt .= "- PlayStation (PS): omzet_total = {$psTotal}, jumlah_transaksi = {$psCount}\n";
    $prompt .= "- Pengeluaran operasional: total = {$pengTotal}, jumlah_transaksi = {$pengCount}\n";
    $prompt .= "- Ongkir delivery (kurir): total_fee = {$kurTotal}, jumlah_transaksi = {$kurCount}\n";
    $prompt .= "- Laba bersih (Cafe + Billiard + Kursi pijat + PS - Pengeluaran): laba_bersih_final = {$labaTotal}\n";
    $prompt .= "Catatan: Ongkir delivery (kurir) sudah termasuk dalam transaksi cafe, jadi jangan dihitung laba ganda. Perlakukan ongkir sebagai informasi tambahan tentang channel delivery.\n\n";

    $prompt .= "Tugas kamu:\n";
    $prompt .= "1. Beri RINGKASAN SINGKAT (1 paragraf) tentang kinerja periode ini.\n";
    $prompt .= "2. Analisa per unit (Cafe, Billiard, Kursi Pijat, PS): jelaskan kontribusi, potensi masalah, dan peluang masing-masing.\n";
    $prompt .= "3. Analisa pengeluaran: apakah terlihat berat/ringan dibanding total omzet? Sebutkan risiko jika tren ini berlanjut.\n";
    $prompt .= "4. Jelaskan Kelebihan (apa yang sudah bagus) dan Kekurangan (apa yang perlu diwaspadai).\n";
    $prompt .= "5. Beri REKOMENDASI AKSI yang sangat konkret, dikelompokkan menjadi:\n";
    $prompt .= "   - Perbaikan cepat (mingguan)\n";
    $prompt .= "   - Perencanaan bulanan\n";
    $prompt .= "   - Arah strategi 3–6 bulan ke depan\n";
    $prompt .= "6. Jika angka masih kecil, tetap beri insight dan ide promosi/optimasi operasional yang relevan.\n\n";
    $prompt .= "Jika periode masih berjalan, ulangi sekali lagi di bagian awal analisa bahwa ini data sementara dan bisa berubah di jam-jam berikutnya.\n\n";

    // ===== IDENTITAS ASISTEN (Robot AUSI) =====
    $prompt .= "IDENTITAS ASISTEN:\n";
    $prompt .= "- Di bagian PALING AWAL output (sebelum ringkasan singkat), tulis satu kalimat perkenalan TANPA tanda kutip:\n";
    $prompt .= "  Halo, saya Robot AUSI, asisten analisa otomatis di AUSI Cafe & Billiard.\n";
    $prompt .= "- Setelah kalimat perkenalan itu, baru lanjutkan dengan judul atau ringkasan singkat sesuai instruksi.\n\n";

    $prompt .= "FORMAT OUTPUT:\n";
    $prompt .= "- Tulis dalam HTML sederhana yang ramah Bootstrap (tanpa tag <html> atau <body>).\n";
    $prompt .= "- Gunakan struktur seperti: <h4>, <p>, <ul><li>, <strong>, dan <hr> bila perlu.\n";
    $prompt .= "- Jangan gunakan script atau style, hanya HTML konten saja.\n";


    $ai = $this->_call_gemini($prompt);

    if ( ! $ai['success']) {
        return $this->output
            ->set_content_type('application/json','utf-8')
            ->set_output(json_encode([
                'success' => false,
                'error'   => $ai['error'] ?? 'Gagal memanggil AI'
            ]));
    }

    $html = (string)($ai['output'] ?? '');

    // fallback kalau Gemini kirim plain text tanpa HTML
    if (strpos($html, '<') === false) {
        $html = nl2br(htmlspecialchars($html, ENT_QUOTES, 'UTF-8'));
    }

    $out = [
        'success' => true,
        'title'   => 'Analisa Bisnis AUSI',
        'html'    => $html,
        'filter'  => $f,
    ];

    return $this->output
        ->set_content_type('application/json','utf-8')
        ->set_output(json_encode($out));
}


   /** ====== HELPER PANGGIL GEMINI ====== */
/** ====== HELPER PANGGIL GEMINI (HTML) ====== */
/** ====== HELPER PANGGIL GEMINI (HTML) DENGAN AUTO-RETRY ====== */
private function _call_gemini(string $prompt): array
{
    $apiKey = (string)($this->gemini_api_key ?? '');
    $model  = (string)($this->gemini_model   ?? '');

    if ($apiKey === '' || $model === '') {
        return [
            'success' => false,
            'error'   => 'API key atau model AI belum dikonfigurasi.'
        ];
    }

    $url = sprintf(
        'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
        $model,
        $apiKey
    );

    $payload = [
        'contents' => [[
            'role'  => 'user',
            'parts' => [['text' => $prompt]],
        ]],
        'generationConfig' => [
            // TIDAK boleh text/html → pakai text/plain saja
            'responseMimeType' => 'text/plain',
            'temperature'      => 0.45,
            // 'maxOutputTokens'  => 2048,
        ],
    ];

    $maxRetry  = 1;         // total percobaan: 1 + 2 retry = 3
    $attempt   = 0;
    $lastError = '';

    do {
        $attempt++;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_TIMEOUT        => 60,
        ]);

        $response = curl_exec($ch);
        $errno    = curl_errno($ch);
        $error    = curl_error($ch);
        $status   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        unset($ch);

        log_message('error', 'AI analisa_bisnis attempt '.$attempt.' HTTP '.$status.' RESP: '.substr((string)$response, 0, 1500));

        if ($errno) {
            $lastError = 'cURL error: ' . $error;
        } else {
            $data = json_decode($response, true);

            if (isset($data['error']['message'])) {
                $msg = (string)$data['error']['message'];
                $lastError = 'ERROR dari AI: ' . $msg;

                // ==== DETEKSI MODEL OVERLOADED / RESOURCE EXHAUSTED ====
                $msgLower = strtolower($msg);
                if (
                    strpos($msgLower, 'overloaded') !== false ||
                    strpos($msgLower, 'resource has been exhausted') !== false
                ) {
                    // kalau masih boleh retry → tunggu sebentar lalu ulang
                    if ($attempt <= $maxRetry) {
                        usleep(500000); // 0.5 detik
                        continue;
                    }

                    // kalau sudah habis retry → kirim pesan lebih ramah
                    return [
                        'success' => false,
                        'error'   => 'Model AI sedang penuh/sibuk. Coba klik analisa lagi setelah beberapa detik.',
                    ];
                }

                // error lain (bukan overloaded) → langsung keluar
                return [
                    'success' => false,
                    'error'   => $lastError,
                ];

            } elseif (is_array($data)) {
                // ==== SUCCESS PATH ====
                if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                    $finish = $data['candidates'][0]['finishReason'] ?? 'UNKNOWN';
                    return [
                        'success' => false,
                        'error'   => 'Format respon AI tidak dikenali (finishReason='.$finish.').',
                    ];
                }

                $text = trim((string)$data['candidates'][0]['content']['parts'][0]['text']);
                if ($text === '') {
                    return [
                        'success' => false,
                        'error'   => 'AI mengembalikan teks kosong. Coba perpendek periode atau ubah sedikit prompt analisa.',
                    ];
                }

                return [
                    'success' => true,
                    'output'  => $text,
                ];
            } else {
                $lastError = 'Respon AI tidak bisa di-decode JSON.';
            }
        }

        // Kalau di sini berarti bukan overloaded yg bisa kita tangani dengan continue
        // atau decode-nya gagal → kalau masih boleh retry, coba lagi sebentar
        if ($attempt <= $maxRetry) {
            usleep(300000); // 0.3 detik
        }

    } while ($attempt <= $maxRetry);

    // Kalau semua percobaan gagal
    return [
        'success' => false,
        'error'   => $lastError ?: 'Gagal memanggil AI setelah beberapa percobaan.',
    ];
}

    /**
     * Ambil ringkasan metrik kinerja tim (kasir, kitchen, bar) dari tabel pesanan.
     * - Pakai created_at antara date_from & date_to (filter waktu).
     * - Bisa difilter mode (dinein/walkin/delivery) dan metode bayar (cash/qris/transfer).
     * - TIDAK memakai kasir_start_at (karena sering kosong), hanya kasir_duration_sec, kitchen_duration_s, bar_duration_s.
     */
    /**
 * Ambil ringkasan metrik kinerja tim (kasir, kitchen, bar) dari tabel pesanan.
 * - Pakai created_at antara date_from & date_to (filter waktu).
 * - Bisa difilter mode (dinein/walkin/delivery) dan metode bayar (cash/qris/transfer).
 * - TIDAK memakai kasir_start_at (karena sering kosong), hanya kasir_duration_sec, kitchen_duration_s, bar_duration_s.
 */
/**
 * Ambil ringkasan metrik kinerja tim (kasir, kitchen, bar) dari tabel pesanan.
 * - Pakai created_at antara date_from & date_to (filter waktu).
 * - Bisa difilter mode (dinein/walkin/delivery) dan metode bayar (cash/qris/transfer).
 * - TIDAK memakai kasir_start_at (karena sering kosong), hanya kasir_duration_sec, kitchen_duration_s, bar_duration_s.
 * - TIDAK lagi memakai status_pesanan sebagai indikator global (kolom ini hanya relevan untuk delivery).
 */
private function _get_tim_metrics(array $f): array
{
    $where = "created_at >= ? AND created_at <= ?";
    $binds = [
        $f['date_from'] ?? date('Y-m-d 00:00:00'),
        $f['date_to']   ?? date('Y-m-d 23:59:59'),
    ];

    $mode   = $f['mode']   ?? 'all';
    $metode = $f['metode'] ?? 'all';

    if ($mode !== 'all') {
        $where .= " AND mode = ?";
        $binds[] = $mode;
    }

    if ($metode !== 'all') {
        // paid_method di pesanan: enum('cash','transfer','qris','')
        $where .= " AND paid_method = ?";
        $binds[] = $metode;
    }

    // ===== RINGKASAN GLOBAL (tanpa status_pesanan) =====
    $sqlGlobal = "
        SELECT
          COUNT(*) AS total_order,

          -- indikator utama penyelesaian: sudah dibayar
          SUM(CASE WHEN paid_at IS NOT NULL THEN 1 ELSE 0 END) AS paid_count,
          SUM(CASE WHEN paid_at IS NULL     THEN 1 ELSE 0 END) AS unpaid_count,

          AVG(NULLIF(kasir_duration_sec,0))   AS avg_kasir_sec,
          MIN(NULLIF(kasir_duration_sec,0))   AS min_kasir_sec,
          MAX(NULLIF(kasir_duration_sec,0))   AS max_kasir_sec,

          AVG(NULLIF(kitchen_duration_s,0))   AS avg_kitchen_sec,
          MIN(NULLIF(kitchen_duration_s,0))   AS min_kitchen_sec,
          MAX(NULLIF(kitchen_duration_s,0))   AS max_kitchen_sec,

          AVG(NULLIF(bar_duration_s,0))       AS avg_bar_sec,
          MIN(NULLIF(bar_duration_s,0))       AS min_bar_sec,
          MAX(NULLIF(bar_duration_s,0))       AS max_bar_sec,

          SUM(CASE WHEN status_pesanan_kitchen = 1 THEN 1 ELSE 0 END) AS kitchen_proses,
          SUM(CASE WHEN status_pesanan_kitchen = 2 THEN 1 ELSE 0 END) AS kitchen_selesai,

          SUM(CASE WHEN status_pesanan_bar = 1 THEN 1 ELSE 0 END)     AS bar_proses,
          SUM(CASE WHEN status_pesanan_bar = 2 THEN 1 ELSE 0 END)     AS bar_selesai

        FROM pesanan
        WHERE {$where}
    ";

    $rowG = $this->db->query($sqlGlobal, $binds)->row_array() ?: [];

    $global = [
        'total_order'      => (int)($rowG['total_order']      ?? 0),
        'paid_count'       => (int)($rowG['paid_count']       ?? 0),
        'unpaid_count'     => (int)($rowG['unpaid_count']     ?? 0),

        'avg_kasir_sec'    => (float)($rowG['avg_kasir_sec']  ?? 0),
        'min_kasir_sec'    => (int)  ($rowG['min_kasir_sec']  ?? 0),
        'max_kasir_sec'    => (int)  ($rowG['max_kasir_sec']  ?? 0),

        'avg_kitchen_sec'  => (float)($rowG['avg_kitchen_sec']?? 0),
        'min_kitchen_sec'  => (int)  ($rowG['min_kitchen_sec']?? 0),
        'max_kitchen_sec'  => (int)  ($rowG['max_kitchen_sec']?? 0),

        'avg_bar_sec'      => (float)($rowG['avg_bar_sec']    ?? 0),
        'min_bar_sec'      => (int)  ($rowG['min_bar_sec']    ?? 0),
        'max_bar_sec'      => (int)  ($rowG['max_bar_sec']    ?? 0),

        'kitchen_proses'   => (int)($rowG['kitchen_proses']   ?? 0),
        'kitchen_selesai'  => (int)($rowG['kitchen_selesai']  ?? 0),

        'bar_proses'       => (int)($rowG['bar_proses']       ?? 0),
        'bar_selesai'      => (int)($rowG['bar_selesai']      ?? 0),
    ];

    // ===== RINGKASAN KASIR PER METODE BAYAR =====
    $sqlKasir = "
        SELECT
          COALESCE(paid_method, '') AS paid_method,
          COUNT(*) AS total_order,
          SUM(CASE WHEN kasir_duration_sec > 0 THEN 1 ELSE 0 END) AS with_duration,
          AVG(NULLIF(kasir_duration_sec,0)) AS avg_kasir_sec
        FROM pesanan
        WHERE {$where}
        GROUP BY COALESCE(paid_method, '')
    ";

    $rowsKasir = $this->db->query($sqlKasir, $binds)->result_array();
    $kasirByMethod = [];
    if (!empty($rowsKasir)) {
        foreach ($rowsKasir as $r) {
            $key = strtolower(trim((string)$r['paid_method']));
            if ($key === '') $key = '-';
            $kasirByMethod[$key] = [
                'total_order'   => (int)($r['total_order']   ?? 0),
                'with_duration' => (int)($r['with_duration'] ?? 0),
                'avg_kasir_sec' => (float)($r['avg_kasir_sec'] ?? 0),
            ];
        }
    }

    // ===== RINGKASAN PER MODE (dinein / walkin / delivery) =====
    $sqlMode = "
        SELECT
          mode,
          COUNT(*) AS total_order,
          AVG(NULLIF(kasir_duration_sec,0))   AS avg_kasir_sec,
          AVG(NULLIF(kitchen_duration_s,0))   AS avg_kitchen_sec,
          AVG(NULLIF(bar_duration_s,0))       AS avg_bar_sec,
          SUM(CASE WHEN status_pesanan_kitchen = 1 THEN 1 ELSE 0 END) AS kitchen_proses,
          SUM(CASE WHEN status_pesanan_kitchen = 2 THEN 1 ELSE 0 END) AS kitchen_selesai,
          SUM(CASE WHEN status_pesanan_bar = 1 THEN 1 ELSE 0 END)     AS bar_proses,
          SUM(CASE WHEN status_pesanan_bar = 2 THEN 1 ELSE 0 END)     AS bar_selesai
        FROM pesanan
        WHERE {$where}
        GROUP BY mode
    ";

    $rowsMode = $this->db->query($sqlMode, $binds)->result_array();
    $modeBreakdown = [];
    if (!empty($rowsMode)) {
        foreach ($rowsMode as $r) {
            $mkey = strtolower(trim((string)$r['mode']));
            $modeBreakdown[$mkey] = [
                'total_order'     => (int)($r['total_order']       ?? 0),
                'avg_kasir_sec'   => (float)($r['avg_kasir_sec']   ?? 0),
                'avg_kitchen_sec' => (float)($r['avg_kitchen_sec'] ?? 0),
                'avg_bar_sec'     => (float)($r['avg_bar_sec']     ?? 0),
                'kitchen_proses'  => (int)($r['kitchen_proses']    ?? 0),
                'kitchen_selesai' => (int)($r['kitchen_selesai']   ?? 0),
                'bar_proses'      => (int)($r['bar_proses']        ?? 0),
                'bar_selesai'     => (int)($r['bar_selesai']       ?? 0),
            ];
        }
    }

    return [
        'global'          => $global,
        'kasir_by_method' => $kasirByMethod,
        'mode_breakdown'  => $modeBreakdown,
    ];
}

    /** ====== ANALISA KINERJA TIM AUSI (KASIR, KITCHEN, BAR) ====== */
    /** ====== ANALISA KINERJA TIM AUSI (KASIR, KITCHEN, BAR) ====== */
public function analisa_tim()
{
    if ( ! $this->input->is_ajax_request()) {
        show_404();
    }

    // ========== RATE LIMIT: MAX 3 KALI DALAM 1 MENIT PER SESSION ==========
    $rateKey   = 'analisa_tim_hits';
    $nowUnix   = time();
    $window    = 60; // detik
    $maxCalls  = 3;

    $hits = $this->session->userdata($rateKey);
    if ( ! is_array($hits)) {
        $hits = [];
    }

    // buang hit yg sudah lewat dari window
    $hits = array_filter($hits, function($ts) use ($nowUnix, $window){
        return ($nowUnix - (int)$ts) < $window;
    });

    if (count($hits) >= $maxCalls) {
        $this->session->set_userdata($rateKey, $hits);

        return $this->output
            ->set_content_type('application/json','utf-8')
            ->set_output(json_encode([
                'success'      => false,
                'rate_limited' => true,
                'error'        => 'Hanya bisa menganalisis tim maksimal 3 kali dalam 1 menit. Coba lagi beberapa saat lagi.',
            ]));
    }

    // masih di bawah limit → tambah hit
    $hits[] = $nowUnix;
    $this->session->set_userdata($rateKey, $hits);

    // ========== FILTER & LABEL PERIODE ==========
    $f           = $this->_parse_filter();
    $periodLabel = $this->_period_label($f);

    // ========== INFO WAKTU (PERIODE MASIH BERJALAN / SUDAH SELESAI) ==========
    $tz  = new DateTimeZone('Asia/Makassar');
    $now = new DateTime('now', $tz);

    try {
        $df = DateTime::createFromFormat('Y-m-d H:i:s', $f['date_from'], $tz)
            ?: new DateTime($f['date_from'], $tz);
    } catch (\Exception $e) {
        $df = new DateTime('now', $tz);
    }

    try {
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $f['date_to'], $tz)
            ?: new DateTime($f['date_to'], $tz);
    } catch (\Exception $e) {
        $dt = new DateTime('now', $tz);
    }

    $infoWaktu  = "Informasi waktu server saat ini untuk konteks analisa tim:\n";
    $infoWaktu .= "- Waktu sekarang: " . $now->format('d/m/Y H:i') . " WITA\n";
    $infoWaktu .= "- Periode filter (berdasarkan created_at pesanan): " . $df->format('d/m/Y H:i') . " s.d " . $dt->format('d/m/Y H:i') . " WITA\n";

    $periodeMasihBerjalan = false;

    if ($now >= $df && $now <= $dt) {
        $periodeMasihBerjalan = true;

        if ($df->format('Y-m-d') === $dt->format('Y-m-d')) {
            $infoWaktu .= "Catatan: Periode ini MASIH BERJALAN pada hari yang sama (data sementara, baru sampai sekitar jam "
                        . $now->format('H:i') . ").\n";
        } else {
            $infoWaktu .= "Catatan: Periode ini MASIH BERJALAN (tanggal akhir belum lewat seluruhnya), jadi data masih sementara.\n";
        }
    } else {
        if ($dt < $now) {
            $infoWaktu .= "Periode ini SUDAH SELESAI (masa lalu), sehingga kamu boleh memberikan evaluasi final.\n";
        } else {
            $infoWaktu .= "Periode filter berada di masa depan. Jika datanya nol, anggap saja belum ada pesanan.\n";
        }
    }

    // ========== AMBIL METRIK TIM DARI TABEL PESANAN ==========
    $metrics = $this->_get_tim_metrics($f);
    $g       = $metrics['global']          ?? [];
    $kbm     = $metrics['kasir_by_method'] ?? [];
    $mb      = $metrics['mode_breakdown']  ?? [];

    $totalOrder    = (int)($g['total_order']        ?? 0);
    $paidCount     = (int)($g['paid_count']         ?? 0);
    $unpaidCount   = (int)($g['unpaid_count']       ?? max(0, $totalOrder - $paidCount));

    $avgKasirSec   = (float)($g['avg_kasir_sec']    ?? 0);
    $minKasirSec   = (int)  ($g['min_kasir_sec']    ?? 0);
    $maxKasirSec   = (int)  ($g['max_kasir_sec']    ?? 0);

    $avgKitchenSec = (float)($g['avg_kitchen_sec']  ?? 0);
    $minKitchenSec = (int)  ($g['min_kitchen_sec']  ?? 0);
    $maxKitchenSec = (int)  ($g['max_kitchen_sec']  ?? 0);

    $avgBarSec     = (float)($g['avg_bar_sec']      ?? 0);
    $minBarSec     = (int)  ($g['min_bar_sec']      ?? 0);
    $maxBarSec     = (int)  ($g['max_bar_sec']      ?? 0);

    $kitchenProses  = (int)($g['kitchen_proses']     ?? 0);
    $kitchenSelesai = (int)($g['kitchen_selesai']    ?? 0);
    $barProses      = (int)($g['bar_proses']         ?? 0);
    $barSelesai     = (int)($g['bar_selesai']        ?? 0);

    // konversi ke menit untuk nyaman dibaca
    $avgKasirMin   = $avgKasirSec   > 0 ? round($avgKasirSec   / 60, 1) : 0;
    $avgKitchenMin = $avgKitchenSec > 0 ? round($avgKitchenSec / 60, 1) : 0;
    $avgBarMin     = $avgBarSec     > 0 ? round($avgBarSec     / 60, 1) : 0;

    // LABEL FILTER MODE & METODE (biar AI ngerti konteks)
    $metodeLabelMap = [
        'all'      => 'semua metode pembayaran',
        'cash'     => 'hanya pembayaran tunai (cash)',
        'qris'     => 'hanya pembayaran via QRIS',
        'transfer' => 'hanya pembayaran via transfer',
    ];
    $modeLabelMap = [
        'all'      => 'semua mode pesanan (dine-in, walk-in, delivery)',
        'walkin'   => 'hanya pesanan Walk-in / Takeaway',
        'dinein'   => 'hanya pesanan Dine-in (makan di tempat)',
        'delivery' => 'hanya pesanan Delivery',
    ];

    $metode = $f['metode'] ?? 'all';
    $mode   = $f['mode']   ?? 'all';

    $metodeLabel = $metodeLabelMap[$metode] ?? $metode;
    $modeLabel   = $modeLabelMap[$mode]     ?? $mode;

    // ========= SUSUN PROMPT UNTUK GEMINI (ANALISA TIM) =========
    $prompt  = "Kamu adalah konsultan operasional untuk TIM AUSI (kasir, kitchen, dan bar) di usaha AUSI Cafe & Billiard.\n";
    $prompt .= "Fokus kamu bukan ke angka keuangan, tetapi ke KINERJA TIM: kecepatan pelayanan, antrian yang masih menggantung, serta kekuatan dan kelemahan di setiap bagian.\n\n";

    $prompt .= "PERIODE DATA:\n";
    $prompt .= "- Label periode: ".$periodLabel."\n";
    $prompt .= "- Filter metode pembayaran: ".$metodeLabel."\n";
    $prompt .= "- Filter mode pesanan: ".$modeLabel."\n\n";

    $prompt .= $infoWaktu . "\n";

    if ($periodeMasihBerjalan) {
        $prompt .= "PERHATIAN: Periode masih BERJALAN, jadi analisa ini harus dianggap SEMENTARA. ";
        $prompt .= "Gunakan frasa seperti 'sementara ini', 'di jam-jam awal', dan jangan seolah-olah closing harian sudah selesai.\n\n";
    } else {
        $prompt .= "Periode sudah selesai, kamu boleh memberi evaluasi yang lebih final.\n\n";
    }

    $prompt .= "STRUKTUR DATA YANG KAMI PAKAI:\n";
    $prompt .= "- kasir_duration_sec: lama proses di kasir sampai transaksi selesai di kasir (detik). Field kasir_start_at sengaja TIDAK DIPAKAI karena sering kosong.\n";
    $prompt .= "- kitchen_duration_s: lama proses pesanan di kitchen (detik).\n";
    $prompt .= "- bar_duration_s    : lama proses pesanan di bar (detik).\n";
    $prompt .= "- status_pesanan_kitchen: 1 = masih proses, 2 = selesai (diupdate manual, TIDAK selalu rapi).\n";
    $prompt .= "- status_pesanan_bar    : 1 = masih proses, 2 = selesai (diupdate manual, TIDAK selalu rapi).\n";
    $prompt .= "Catatan: kolom status_pesanan di tabel pesanan lebih relevan untuk beberapa alur seperti delivery dan TIDAK digunakan sebagai indikator global dalam analisa ini.\n\n";

    $prompt .= "RINGKASAN GLOBAL KINERJA TIM (SEMUA PESANAN BERDASARKAN created_at):\n";
    $prompt .= "- total_pesanan_masuk                    = ".$totalOrder."\n";
    $prompt .= "- pesanan_sudah_dibayar (paid_at terisi) = ".$paidCount."\n";
    $prompt .= "- pesanan_belum_dibayar                  = ".$unpaidCount."\n";
    $prompt .= "- kitchen: selesai = ".$kitchenSelesai.", masih_proses = ".$kitchenProses."\n";
    $prompt .= "- bar    : selesai = ".$barSelesai.", masih_proses = ".$barProses."\n\n";

    $prompt .= "PENTING UNTUK INTERPRETASI:\n";
    $prompt .= "- Anggap pesanan yang SUDAH DIBAYAR (paid_at terisi) sebagai pesanan yang secara sistem sudah dianggap selesai di kasir.\n";
    $prompt .= "- Jangan menganggap pesanan otomatis BELUM sampai pelanggan hanya karena ada flag status yang belum diupdate; kadang tim lupa update status.\n";
    $prompt .= "- Jika ingin menyorot masalah, gunakan kalimat seperti: 'banyak pesanan yang belum ditandai selesai di sistem meskipun sudah dibayar', bukan menghakimi bahwa pesanan pasti belum sampai ke pelanggan.\n\n";

    $prompt .= "DURASI RATA-RATA (hanya dihitung kalau durasi > 0, dalam detik dan menit):\n";
    $prompt .= "- kasir    : rata_rata = ".$avgKasirSec." detik (~".$avgKasirMin." menit), tercepat = ".$minKasirSec." detik, terlambat = ".$maxKasirSec." detik.\n";
    $prompt .= "- kitchen  : rata_rata = ".$avgKitchenSec." detik (~".$avgKitchenMin." menit), tercepat = ".$minKitchenSec." detik, terlambat = ".$maxKitchenSec." detik.\n";
    $prompt .= "- bar      : rata_rata = ".$avgBarSec." detik (~".$avgBarMin." menit), tercepat = ".$minBarSec." detik, terlambat = ".$maxBarSec." detik.\n\n";

    // Referensi standar kasar (bukan aturan baku)
    $prompt .= "Sebagai REFERENSI KASAR (bukan aturan baku), kamu boleh menganggap:\n";
    $prompt .= "- Kasir: <= 3 menit sangat baik, 3–7 menit masih wajar, > 7 menit mulai terasa lambat.\n";
    $prompt .= "- Kitchen: <= 15 menit baik, 15–25 menit normal, > 25 menit perlu perhatian.\n";
    $prompt .= "- Bar (minuman/snack): <= 5 menit baik, 5–10 menit normal, > 10 menit cenderung lambat.\n";
    $prompt .= "Jangan menulis angka ini sebagai aturan resmi, cukup jadikan patokan untuk menjelaskan apakah kinerja relatif cepat atau lambat.\n\n";

    // Kasir per metode bayar
    $prompt .= "RINGKASAN KASIR PER METODE PEMBAYARAN (jika ada):\n";
    if (empty($kbm)) {
        $prompt .= "- Tidak ada data terpisah per metode bayar (cash/qris/transfer) untuk periode ini.\n";
    } else {
        foreach ($kbm as $methodKey => $m) {
            $labelMet = $methodKey;
            if ($methodKey === 'cash')     $labelMet = 'CASH (tunai)';
            if ($methodKey === 'qris')     $labelMet = 'QRIS';
            if ($methodKey === 'transfer') $labelMet = 'TRANSFER';
            if ($methodKey === '-')        $labelMet = 'tanpa_label (paid_method kosong)';

            $avgSec  = (float)($m['avg_kasir_sec'] ?? 0);
            $avgMin  = $avgSec > 0 ? round($avgSec / 60, 1) : 0;
            $totOrd  = (int)($m['total_order']   ?? 0);
            $withDur = (int)($m['with_duration'] ?? 0);

            $prompt .= "- ".$labelMet.": total_pesanan = ".$totOrd.", yang_punya_durasi_kasir = ".$withDur.", rata_rata_kasir = ".$avgSec." detik (~".$avgMin." menit).\n";
        }
    }
    $prompt .= "\n";

    // Ringkasan per mode
    $prompt .= "RINGKASAN PER MODE (dinein / walkin / delivery) JIKA ADA:\n";
    if (empty($mb)) {
        $prompt .= "- Tidak ada pemecahan per mode untuk periode ini.\n\n";
    } else {
        foreach ($mb as $modeKey => $mm) {
            $labelMode = $modeKey;
            if ($modeKey === 'dinein')   $labelMode = 'DINE-IN (makan di tempat)';
            if ($modeKey === 'walkin')   $labelMode = 'WALK-IN / TAKEAWAY';
            if ($modeKey === 'delivery') $labelMode = 'DELIVERY';

            $avgKasirM   = (float)($mm['avg_kasir_sec']   ?? 0);
            $avgKasirMnt = $avgKasirM > 0 ? round($avgKasirM / 60, 1) : 0;

            $avgKitM     = (float)($mm['avg_kitchen_sec'] ?? 0);
            $avgKitMnt   = $avgKitM > 0 ? round($avgKitM / 60, 1) : 0;

            $avgBarM     = (float)($mm['avg_bar_sec']     ?? 0);
            $avgBarMnt   = $avgBarM > 0 ? round($avgBarM / 60, 1) : 0;

            $prompt .= "- Mode ".$labelMode.": total_pesanan = ".(int)($mm['total_order'] ?? 0)
                     . ", rata_rata_kasir = ".$avgKasirM." detik (~".$avgKasirMnt." menit)"
                     . ", rata_rata_kitchen = ".$avgKitM." detik (~".$avgKitMnt." menit)"
                     . ", rata_rata_bar = ".$avgBarM." detik (~".$avgBarMnt." menit)"
                     . ", kitchen_proses = ".(int)($mm['kitchen_proses'] ?? 0)
                     . ", kitchen_selesai = ".(int)($mm['kitchen_selesai'] ?? 0)
                     . ", bar_proses = ".(int)($mm['bar_proses'] ?? 0)
                     . ", bar_selesai = ".(int)($mm['bar_selesai'] ?? 0).".\n";
        }
        $prompt .= "\n";
    }

    // Instruksi cara membaca nilai 0
    $prompt .= "CATATAN PENTING UNTUKMU:\n";
    $prompt .= "- Jika rata-rata durasi = 0 detik atau semua nilai 0, anggap data belum cukup (belum tercatat), BUKAN berarti pelayanannya super cepat.\n";
    $prompt .= "- Tetap jelaskan bahwa pencatatan durasi perlu diperbaiki jika banyak nilai nol.\n\n";

    // TUGAS UNTUK AI
    $prompt .= "TUGASMU:\n";
    $prompt .= "1. Berikan gambaran singkat tentang beban kerja tim pada periode ini (ramai/sepi, banyak pesanan menggantung atau tidak).\n";
    $prompt .= "2. Analisa KINERJA KASIR: kecepatan rata-rata, perbandingan antar metode bayar (cash vs QRIS vs transfer), dan apakah ada indikasi kasir kewalahan.\n";
    $prompt .= "3. Analisa KINERJA KITCHEN: apakah durasi masak masih dalam batas wajar, apakah banyak pesanan yang statusnya masih proses, serta dampaknya ke pengalaman pelanggan.\n";
    $prompt .= "4. Analisa KINERJA BAR: kecepatan pembuatan minuman/snack, dan apakah ada bottleneck di bar.\n";
    $prompt .= "5. Soroti KELEBIHAN dan KEKURANGAN tim secara seimbang. Jangan hanya menilai negatif; apresiasi juga hal yang sudah baik.\n";
    $prompt .= "6. Berikan REKOMENDASI PRAKTIS untuk tim: misalnya pengaturan shift kasir, cara mengurangi antrian di kitchen/bar, ide standar waktu layanan, atau perbaikan alur komunikasi.\n";
    $prompt .= "7. Jika data sangat sedikit atau banyak nol, katakan secara jujur bahwa data masih terbatas dan berikan saran memperbaiki pencatatan dulu.\n\n";

    $prompt .= "GAYA BAHASA:\n";
    $prompt .= "- Pakai Bahasa Indonesia yang sopan tapi santai, seperti komunikasi ke pemilik usaha dan tim internal.\n";
    $prompt .= "- Hindari istilah teknis yang ribet; jelaskan dengan kalimat yang mudah dipahami.\n";
    $prompt .= "- Jangan membahas hal di luar konteks (politik, SARA, dan sebagainya).\n\n";

    // ===== IDENTITAS ASISTEN (Robot AUSI) =====
    $prompt .= "IDENTITAS ASISTEN:\n";
    $prompt .= "- Di bagian PALING AWAL output (sebelum bagian 'Ringkasan Singkat'), tulis satu kalimat perkenalan TANPA tanda kutip:\n";
    $prompt .= "  Halo, saya Robot AUSI, asisten analisa otomatis di AUSI Cafe & Billiard.\n";
    $prompt .= "- Setelah kalimat perkenalan itu, baru masuk ke Ringkasan Singkat dan bagian lain.\n\n";

    $prompt .= "FORMAT OUTPUT:\n";
    $prompt .= "- Tulis dalam HTML sederhana (tanpa <html> atau <body>).\n";
    $prompt .= "- Gunakan struktur seperti: <h4>, <p>, <ul><li>, dan <hr> bila perlu.\n";
    $prompt .= "- Buat bagian-bagian seperti: 'Ringkasan Singkat', 'Kinerja Kasir', 'Kinerja Kitchen', 'Kinerja Bar', 'Rekomendasi untuk Tim AUSI'.\n";


    // PANGGIL GEMINI
    $ai = $this->_call_gemini($prompt);

    if ( ! $ai['success']) {
        return $this->output
            ->set_content_type('application/json','utf-8')
            ->set_output(json_encode([
                'success' => false,
                'error'   => $ai['error'] ?? 'Gagal memanggil AI untuk analisa tim.',
            ]));
    }

    $html = (string)($ai['output'] ?? '');

    // fallback kalau Gemini kirim plain text
    if (strpos($html, '<') === false) {
        $html = nl2br(htmlspecialchars($html, ENT_QUOTES, 'UTF-8'));
    }

    $out = [
        'success' => true,
        'title'   => 'Analisa Kinerja Tim AUSI',
        'html'    => $html,
        'filter'  => $f,
        'metrics' => $metrics, // kalau mau dipakai di front-end nanti
    ];

    return $this->output
        ->set_content_type('application/json','utf-8')
        ->set_output(json_encode($out));
}





    /** ====== ANALISA LAPORAN PENGELUARAN (BERDASARKAN PERIODE & KATEGORI) ====== */
    public function analisa_pengeluaran()
    {
        if ( ! $this->input->is_ajax_request()) {
            show_404();
        }

        // ========== RATE LIMIT: MAX 3 KALI DALAM 1 MENIT PER SESSION ==========
        $rateKey   = 'analisa_pengeluaran_hits';
        $nowUnix   = time();
        $window    = 60; // detik
        $maxCalls  = 3;

        $hits = $this->session->userdata($rateKey);
        if ( ! is_array($hits)) {
            $hits = [];
        }

        // buang hit yg sudah lewat dari window
        $hits = array_filter($hits, function($ts) use ($nowUnix, $window){
            return ($nowUnix - (int)$ts) < $window;
        });

        if (count($hits) >= $maxCalls) {
            $this->session->set_userdata($rateKey, $hits);

            return $this->output
                ->set_content_type('application/json','utf-8')
                ->set_output(json_encode([
                    'success'      => false,
                    'rate_limited' => true,
                    'error'        => 'Hanya bisa menganalisis pengeluaran maksimal 3 kali dalam 1 menit. Coba lagi beberapa saat lagi.',
                ]));
        }

        // masih di bawah limit → tambah hit
        $hits[] = $nowUnix;
        $this->session->set_userdata($rateKey, $hits);

        // ========== FILTER & LABEL PERIODE ==========
        $f           = $this->_parse_filter();
        $periodLabel = $this->_period_label($f);

        // ========== INFO WAKTU (PERIODE MASIH BERJALAN / SUDAH SELESAI) ==========
        $tz  = new DateTimeZone('Asia/Makassar');
        $now = new DateTime('now', $tz);

        try {
            $df = DateTime::createFromFormat('Y-m-d H:i:s', $f['date_from'], $tz)
                ?: new DateTime($f['date_from'], $tz);
        } catch (\Exception $e) {
            $df = new DateTime('now', $tz);
        }

        try {
            $dt = DateTime::createFromFormat('Y-m-d H:i:s', $f['date_to'], $tz)
                ?: new DateTime($f['date_to'], $tz);
        } catch (\Exception $e) {
            $dt = new DateTime('now', $tz);
        }

        $infoWaktu  = "Informasi waktu server saat ini untuk konteks analisa pengeluaran:\n";
        $infoWaktu .= "- Waktu sekarang: " . $now->format('d/m/Y H:i') . " WITA\n";
        $infoWaktu .= "- Periode filter pengeluaran: " . $df->format('d/m/Y H:i') . " s.d " . $dt->format('d/m/Y H:i') . " WITA\n";

        $periodeMasihBerjalan = false;

        if ($now >= $df && $now <= $dt) {
            $periodeMasihBerjalan = true;

            if ($df->format('Y-m-d') === $dt->format('Y-m-d')) {
                $infoWaktu .= "Catatan: Periode ini MASIH BERJALAN pada hari yang sama (data pengeluaran sementara, baru sampai sekitar jam "
                            . $now->format('H:i') . ").\n";
            } else {
                $infoWaktu .= "Catatan: Periode ini MASIH BERJALAN (tanggal akhir belum lewat seluruhnya), jadi analisa pengeluaran masih sementara.\n";
            }
        } else {
            if ($dt < $now) {
                $infoWaktu .= "Periode ini SUDAH SELESAI (masa lalu), sehingga kamu boleh memberikan evaluasi pengeluaran yang lebih final.\n";
            } else {
                $infoWaktu .= "Periode filter berada di masa depan. Jika datanya nol, anggap saja belum ada pengeluaran di periode tersebut.\n";
            }
        }

        // ========== ANGKA RINGKASAN: PEMASUKAN & PENGELUARAN ==========
        $pos  = $this->lm->sum_pos($f)          ?: ['count'=>0,'total'=>0,'by_method'=>[]];
        $bil  = $this->lm->sum_billiard($f)     ?: ['count'=>0,'total'=>0,'by_method'=>[]];
        $kp   = $this->lm->sum_kursi_pijat($f)  ?: ['count'=>0,'total'=>0];
        $ps   = $this->lm->sum_ps($f)           ?: ['count'=>0,'total'=>0];
        $peng = $this->lm->sum_pengeluaran($f)  ?: ['count'=>0,'total'=>0,'by_kategori'=>[]];

        $posTotal   = (int)($pos['total'] ?? 0);
        $bilTotal   = (int)($bil['total'] ?? 0);
        $kpTotal    = (int)($kp['total']  ?? 0);
        $psTotal    = (int)($ps['total']  ?? 0);
        $pengTotal  = (int)($peng['total'] ?? 0);
        $pengCount  = (int)($peng['count'] ?? 0);

        $totalIn    = $posTotal + $bilTotal + $kpTotal + $psTotal;
        $rasioPeng  = ($totalIn > 0) ? round(($pengTotal / $totalIn) * 100, 1) : null;

        $byKategori = (array)($peng['by_kategori'] ?? []);

        // ========== DETAIL PENGELUARAN (UNTUK CEK KATEGORI) ==========
        $rowsPeng = $this->lm->fetch_pengeluaran($f);

        // Sort dari nominal terbesar supaya yang dianalisa AI adalah yang paling berpengaruh
        if (!empty($rowsPeng)) {
            usort($rowsPeng, function($a, $b){
                return ((int)$b->jumlah <=> (int)$a->jumlah);
            });
        }

        // batasi maksimal 150 baris biar prompt tidak terlalu panjang
        $rowsSample = array_slice($rowsPeng, 0, 150);
        // ====== CEK: total nominal di keterangan vs kolom jumlah ======
$parseNominalFromKet = function(string $text): array {
    $raw = trim($text);
    if ($raw === '') return ['sum'=>0, 'found'=>[], 'has'=>false, 'method'=>'empty'];

    // normalisasi
    $t = strtolower($raw);
    $t = str_replace(["\r","\n","\t"], ' ', $t);

    $found = [];
    $ranges = []; // untuk hindari double count berdasar offset

    $addFound = function($val, $rawToken, $offset, $len, $method) use (&$found, &$ranges){
        // skip overlap
        foreach ($ranges as [$s,$e]) {
            if (!($offset+$len <= $s || $offset >= $e)) return;
        }
        $ranges[] = [$offset, $offset+$len];
        $found[] = ['value'=>(int)round($val), 'raw'=>$rawToken, 'method'=>$method];
    };

    // 1) Rp 80.000 / rp80.000
    if (preg_match_all('/\brp\.?\s*([\d\.\,]+)\b/i', $t, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[1] as $idx => $cap) {
            $numStr = $cap[0];
            $off    = $cap[1];
            $clean  = preg_replace('/[^\d]/', '', $numStr);
            if ($clean === '') continue;
            $addFound((int)$clean, 'rp '.$numStr, $off, strlen($numStr), 'rp');
        }
    }

    // 2) angka dengan suffix: k / rb / ribu / jt / juta  (contoh: 530k, 2,5jt)
    if (preg_match_all('/\b(\d+(?:[\,\.]\d+)?)\s*(k|rb|ribu|jt|juta)\b/i', $t, $m, PREG_OFFSET_CAPTURE)) {
        for ($i=0; $i<count($m[1]); $i++){
            $numStr = $m[1][$i][0];
            $off    = $m[1][$i][1];
            $unit   = strtolower($m[2][$i][0]);

            $numF = (float)str_replace(',', '.', $numStr);
            $mul  = 1;
            if ($unit === 'k' || $unit === 'rb' || $unit === 'ribu') $mul = 1000;
            if ($unit === 'jt' || $unit === 'juta') $mul = 1000000;

            $addFound($numF*$mul, $numStr.$unit, $off, strlen($numStr.$unit), 'suffix');
        }
    }

    // 3) angka dengan pemisah ribuan: 2.967.000 / 2967000
    if (preg_match_all('/\b(\d{1,3}(?:[\.\,]\d{3})+)\b/', $t, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[1] as $cap) {
            $numStr = $cap[0];
            $off    = $cap[1];
            $clean  = preg_replace('/[^\d]/', '', $numStr);
            if ($clean === '') continue;
            $addFound((int)$clean, $numStr, $off, strlen($numStr), 'thousand_sep');
        }
    }

    // 4) fallback “tanpa K”: ambil angka yang posisinya “di akhir item”:
    //    cocok untuk format: "... air mineral 530 2 kecap ... 310 ... 15"
    //    (angka dianggap nominal, BUKAN qty, karena setelahnya ada "qty + nama barang" atau akhir string)
    if (preg_match_all('/\b(\d{1,7})\b(?=\s+\d{1,3}\s+[a-zA-Z]|$)/', $t, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[1] as $cap) {
            $numStr = $cap[0];
            $off    = $cap[1];
            $n      = (int)$numStr;
            if ($n <= 0) continue;

            // heuristik: jika < 10000, anggap itu "k" yang lupa ditulis → x1000
            $val = ($n < 10000) ? ($n * 1000) : $n;

            $addFound($val, $numStr, $off, strlen($numStr), 'fallback_no_k');
        }
    }

    $sum = 0;
    foreach ($found as $f) $sum += (int)$f['value'];

    return [
        'sum'    => (int)$sum,
        'found'  => $found,
        'has'    => count($found) > 0,
        'method' => count($found) ? 'parsed' : 'none'
    ];
};

$ketCheckStats = [
    'checked'   => 0,
    'with_amt'  => 0,
    'match'     => 0,
    'mismatch'  => 0,
    'no_amt'    => 0,
];

$ketMismatchLines = "";  // buat prompt AI (ringkas)
$ketMismatchMax   = 40;  // biar prompt ga kepanjangan
$ketMismatchN     = 0;

        $detailList = "";
        $i = 0;
        foreach ($rowsSample as $r) {
            $i++;
            $tgl = substr((string)$r->tanggal, 0, 10);
            $kat = (string)$r->kategori;
            $met = (string)$r->metode_bayar;
            $nom = (int)$r->jumlah;
            $ket = trim((string)$r->keterangan);

            if (mb_strlen($ket) > 120) {
                $ket = mb_substr($ket, 0, 120) . '...';
            }
            $ket = str_replace(["\r","\n"], ' ', $ket);

            // ===== cek nominal dari keterangan vs jumlah =====
            $ketCheckStats['checked']++;
            $p = $parseNominalFromKet((string)$r->keterangan);
            $sumKet = (int)$p['sum'];

            if (!$p['has']) {
                $ketCheckStats['no_amt']++;
            } else {
                $ketCheckStats['with_amt']++;
                if ($sumKet === $nom) $ketCheckStats['match']++;
                else $ketCheckStats['mismatch']++;

                // simpan mismatch untuk prompt AI (dibatasi)
                if ($sumKet !== $nom && $ketMismatchN < $ketMismatchMax) {
                    $ketMismatchN++;
                    $sel = $nom - $sumKet; // (+) berarti jumlah kolom > sum keterangan
                    $ketMismatchLines .= "- [{$i}] tgl={$tgl}, jumlah_kolom={$nom}, total_dari_keterangan={$sumKet}, selisih={$sel}, ket=\"{$ket}\"\n";
                }
            }

            $detailList .= "- [{$i}] tgl={$tgl}, kategori={$kat}, metode={$met}, jumlah={$nom}, ket=\"{$ket}\"\n";
        }


        // ========== LABEL FILTER METODE & MODE (konteks) ==========
        $metodeLabelMap = [
            'all'      => 'semua metode pembayaran',
            'cash'     => 'hanya pembayaran tunai (cash)',
            'qris'     => 'hanya pembayaran via QRIS',
            'transfer' => 'hanya pembayaran via transfer'
        ];
        $modeLabelMap = [
            'all'      => 'semua mode penjualan (dine-in, walk-in, delivery)',
            'walkin'   => 'hanya pesanan Walk-in / Takeaway',
            'dinein'   => 'hanya pesanan Dine-in (makan di tempat)',
            'delivery' => 'hanya pesanan Delivery'
        ];

        $metode = $f['metode'] ?? 'all';
        $mode   = $f['mode']   ?? 'all';

        $metodeLabel = $metodeLabelMap[$metode] ?? $metode;
        $modeLabel   = $modeLabelMap[$mode]     ?? $mode;

        // ========== SUSUN RINGKASAN PER KATEGORI ==========
        $ringkasanKategori = "";
        if (!empty($byKategori)) {
            foreach ($byKategori as $kat => $nom) {
                $nom = (int)$nom;
                $pctPeng = ($pengTotal > 0) ? round($nom / $pengTotal * 100, 1) : 0;
                $pctIn   = ($totalIn > 0)   ? round($nom / $totalIn   * 100, 1) : 0;
                $katLabel = (string)$kat;
                if ($katLabel === '') $katLabel = '(tanpa kategori)';
                $ringkasanKategori .= "- {$katLabel}: total={$nom}, persen_dari_total_pengeluaran={$pctPeng}%, persen_dari_total_pemasukan={$pctIn}%\n";
            }
        } else {
            $ringkasanKategori .= "- Tidak ada pemecahan pengeluaran per kategori untuk periode ini.\n";
        }

        // ========== SUSUN PROMPT UNTUK GEMINI ==========
        $prompt  = "Kamu adalah konsultan keuangan/operasional untuk usaha AUSI Cafe & Billiard.\n";
        $prompt .= "Fokus khusus analisa ini adalah PENGELUARAN (biaya) berdasarkan periode dan kategori, lalu dibandingkan dengan total pemasukan.\n\n";

        $prompt .= "PERIODE DATA:\n";
        $prompt .= "- Label periode: {$periodLabel}\n";
        $prompt .= "- Filter metode pembayaran: {$metodeLabel}\n";
        $prompt .= "- Filter mode penjualan POS cafe (untuk data pemasukan): {$modeLabel}\n\n";

        $prompt .= $infoWaktu . "\n";

        if ($periodeMasihBerjalan) {
            $prompt .= "PERHATIAN: Periode masih BERJALAN, jadi analisa pengeluaran ini harus dianggap SEMENTARA. ";
            $prompt .= "Gunakan frasa seperti 'sementara ini' atau 'berdasarkan data yang sudah tercatat', jangan seolah-olah buku sudah closing.\n\n";
        }

        $prompt .= "ANGKA RINGKASAN:\n";
        $prompt .= "- Total pemasukan: total_pemasukan = {$totalIn} (gabungan Cafe + Billiard + Kursi pijat + PS, sesudah penyesuaian yang ada di sistem).\n";
        $prompt .= "- Total pengeluaran: total_pengeluaran = {$pengTotal}, jumlah_transaksi_pengeluaran = {$pengCount}.\n";
        if (!is_null($rasioPeng)) {
            $prompt .= "- Rasio pengeluaran terhadap pemasukan: sekitar {$rasioPeng}%.\n";
        } else {
            $prompt .= "- Total pemasukan = 0 atau belum tercatat, jadi rasio pengeluaran terhadap pemasukan tidak bisa dihitung.\n";
        }
        $prompt .= "\n";

        $prompt .= "RINGKASAN PENGELUARAN PER KATEGORI (NOMINAL DALAM RUPIAH TANPA TITIK PEMISAH):\n";
        $prompt .= $ringkasanKategori . "\n";

        $prompt .= "CONTOH TRANSAKSI PENGELUARAN (maksimal ".count($rowsSample)." baris, diurutkan dari nominal terbesar):\n";
        // ===== CEK KETERANGAN vs JUMLAH =====
        $prompt .= "CEK KETERANGAN vs KOLOM JUMLAH (untuk mendeteksi salah input):\n";
        $prompt .= "- dicek={$ketCheckStats['checked']}, ada_nominal_di_keterangan={$ketCheckStats['with_amt']}, cocok={$ketCheckStats['match']}, tidak_cocok={$ketCheckStats['mismatch']}, tanpa_nominal_di_keterangan={$ketCheckStats['no_amt']}.\n";
        $prompt .= "Aturan parsing: token seperti '530k'/'310k' dianggap ribuan, '2.967.000' dianggap rupiah, dan jika ada angka tanpa 'k' tapi berada di akhir item (mis. '... air mineral 530 2 kecap ...') dianggap '530k'.\n";
        if ($ketMismatchLines !== "") {
            $prompt .= "DAFTAR CONTOH YANG TIDAK COCOK (jumlah kolom vs total dari keterangan):\n";
            $prompt .= $ketMismatchLines . "\n";
        } else {
            $prompt .= "Tidak ditemukan mismatch yang jelas dari sampel transaksi.\n\n";
        }

        if ($detailList === "") {
            $prompt .= "- Tidak ada transaksi pengeluaran pada periode ini.\n\n";
        } else {
            $prompt .= $detailList . "\n";
        }

// ===== DAFTAR KATEGORI RESMI UNTUK PENC0C0KAN =====
        $prompt .= "DAFTAR KATEGORI PENGELUARAN DI SISTEM AUSI:\n";
        $prompt .= "- Umum\n";
        $prompt .= "- Bahan Baku\n";
        $prompt .= "- Operasional\n";
        $prompt .= "- Gaji\n";
        $prompt .= "- Billiard\n";
        $prompt .= "- Tagihan Bulanan/Mingguan\n";
        $prompt .= "- Investasi Peralatan\n";
        $prompt .= "- Prive Pemilik\n";
        $prompt .= "- Pemasaran dan Promosi\n";
        $prompt .= "- Perlengkapan Dapur\n";
        $prompt .= "- Lain-lain\n";
        $prompt .= "Jika perlu menyarankan kategori yang lebih tepat untuk suatu transaksi, SELALU gunakan salah satu nama kategori di atas saja (jangan membuat kategori baru).\n\n";

        $prompt .= "PETUNJUK UNTUK MENILAI KEWAJARAN:\n";

        $prompt .= "- Secara umum untuk bisnis Cafe dan Billiard kecil-menengah, total pengeluaran operasional (termasuk bahan baku, gaji, sewa, listrik, dll) ";
        $prompt .= "yang mendekati atau melebihi 80% dari pemasukan patut diwaspadai (laba sangat tipis atau bahkan rugi).\n";
        $prompt .= "- Jangan gunakan angka ini sebagai aturan baku, tapi sebagai patokan kasar untuk mengatakan 'wajar', 'perlu dipantau', atau 'tidak wajar'.\n\n";

        $prompt .= "TUGASMU:\n";
        $prompt .= "1. Buat RINGKASAN SINGKAT tentang posisi pengeluaran di periode ini: besar kecilnya dibanding pemasukan, dan apakah secara umum masih wajar.\n";
        $prompt .= "2. Analisa PENGELUARAN PER KATEGORI:\n";
        $prompt .= "   - Sebutkan kategori-kategori dengan porsi paling besar.\n";
        $prompt .= "   - Beri label untuk setiap kategori utama: 'wajar', 'perlu dipantau', atau 'tidak wajar', berdasarkan persentase terhadap total pengeluaran dan pemasukan.\n";
        $prompt .= "3. DETEKSI KEMUNGKINAN SALAH KATEGORI:\n";
        $prompt .= "   - Perhatikan contoh transaksi (deskripsi/ket) vs kategori.\n";
        $prompt .= "   - Jika menurutmu ada transaksi yang DESKRIPSINYA tidak cocok dengan kategorinya (misal keterangan jelas tentang 'beli bahan baku' tapi kategorinya bukan 'Bahan Baku'), tuliskan beberapa contoh.\n";
        $prompt .= "6. CEK KEC0C0KAN JUMLAH:\n";
        $prompt .= "   - Jika ada mismatch antara 'kolom jumlah' dan 'total nominal yang tertulis di keterangan', sebutkan beberapa contoh dan sarankan pembetulan input (misalnya jumlah kolom disesuaikan dengan rincian, atau rincian keterangan diperbaiki).\n\n";

        $prompt .= "   - Untuk tiap contoh, tulis: nomor [i], kategori_sekarang, deskripsi_singkat, dan SARAN kategori yang lebih tepat.\n";
        $prompt .= "   - Saat memberi SARAN kategori, WAJIB pilih dari daftar kategori resmi: Umum, Bahan Baku, Operasional, Gaji, Billiard, Tagihan Bulanan/Mingguan, Investasi Peralatan, Prive Pemilik, Pemasaran dan Promosi, Perlengkapan Dapur, atau Lain-lain (jangan membuat nama kategori baru).\n";
        $prompt .= "   - Jangan memaksa; jika hanya kira-kira, jelaskan bahwa ini saran saja.\n";

        $prompt .= "4. BERIKAN PENILAIAN KEWAJARAN GLOBAL:\n";
        $prompt .= "   - Komentari apakah total pengeluaran sudah proporsional dengan pemasukan, atau terlalu besar.\n";
        $prompt .= "   - Jelaskan risiko jika tren pengeluaran seperti ini berlangsung terus (misalnya arus kas ketat, sulit nabung untuk investasi, dll).\n";
        $prompt .= "5. REKOMENDASI PRAKTIS:\n";
        $prompt .= "   - Beri saran konkrit untuk: penghematan, pengaturan ulang kategori (chart of accounts sederhana), dan kebiasaan pencatatan yang lebih rapi.\n";
        $prompt .= "   - Beri ide kontrol rutin: misalnya cek pengeluaran besar tiap minggu, batasi kategori 'lain-lain', dsb.\n\n";

        $prompt .= "GAYA BAHASA:\n";
        $prompt .= "- Pakai Bahasa Indonesia yang sopan tapi santai, seperti laporan ke pemilik usaha.\n";
        $prompt .= "- Hindari kritik yang menjatuhkan; gunakan bahasa yang membangun.\n";
        $prompt .= "- Jangan bahas topik di luar konteks bisnis (politik, SARA, dll).\n\n";

        // ===== IDENTITAS ASISTEN (Robot AUSI) =====
        $prompt .= "IDENTITAS ASISTEN:\n";
        $prompt .= "- Di bagian PALING AWAL output (sebelum 'Ringkasan Pengeluaran'), tulis satu kalimat perkenalan TANPA tanda kutip:\n";
        $prompt .= "  Halo, saya Robot AUSI, asisten analisa otomatis di AUSI Cafe & Billiard.\n";
        $prompt .= "- Setelah kalimat ini, lanjutkan dengan struktur Ringkasan Pengeluaran dan bagian-bagian lain.\n\n";

        $prompt .= "FORMAT OUTPUT:\n";
        $prompt .= "- Tulis dalam HTML sederhana (tanpa <html> atau <body>).\n";
        $prompt .= "- Gunakan <h4>, <p>, <ul><li>, dan <hr> bila perlu.\n";
        $prompt .= "- Buat bagian-bagian seperti: 'Ringkasan Pengeluaran', 'Perbandingan dengan Pemasukan', 'Analisa per Kategori', 'Kemungkinan Salah Kategori', 'Rekomendasi Tindak Lanjut'.\n";


        // ========== PANGGIL GEMINI ==========
        $ai = $this->_call_gemini($prompt);

        if ( ! $ai['success']) {
            return $this->output
                ->set_content_type('application/json','utf-8')
                ->set_output(json_encode([
                    'success' => false,
                    'error'   => $ai['error'] ?? 'Gagal memanggil AI untuk analisa pengeluaran.',
                ]));
        }

        $html = (string)($ai['output'] ?? '');

        // fallback kalau Gemini kirim plain text
        if (strpos($html, '<') === false) {
            $html = nl2br(htmlspecialchars($html, ENT_QUOTES, 'UTF-8'));
        }

        $out = [
            'success' => true,
            'title'   => 'Analisa Pengeluaran AUSI',
            'html'    => $html,
            'filter'  => $f,
            'summary' => [
                'total_in'      => $totalIn,
                'total_out'     => $pengTotal,
                'rasio_out_in'  => $rasioPeng,
                'by_kategori'   => $byKategori,
                'peng_count'    => $pengCount,
                'ket_check' => $ketCheckStats,
            ],
            'sample_count' => count($rowsSample),
        ];

        return $this->output
            ->set_content_type('application/json','utf-8')
            ->set_output(json_encode($out));
    }

/**
 * Snapshot portofolio produk saat ini dari tabel `produk`.
 * Tidak pakai periode transaksi, hanya stok, harga, terlaris, rating, dll.
 */
private function _get_produk_snapshot(): array
{
    $rows = $this->db
        ->select('id,kategori_id,sub_kategori_id,nama,harga,hpp,stok,terlaris,terlaris_score,terlaris_score_updated_at,is_active,rating_sum,rating_count,rating_avg,created_at,updated_at')
        ->from('produk')
        ->get()
        ->result();

    $tz      = new DateTimeZone('Asia/Makassar');
    $now     = new DateTime('now', $tz);
    $newFrom = (clone $now)->modify('-30 days'); // definisi "produk baru": 30 hari terakhir

    $total = 0;
    $active = 0;
    $inactive = 0;
    $totalStock = 0;

    $sumPrice = 0;  $cntPrice = 0;
    $sumMarginPct = 0; $cntMarginPct = 0;
    $sumRating = 0; $cntRating = 0;

    $items = [];

    foreach ($rows as $r) {
        $total++;

        $isActive = ((int)$r->is_active === 1);
        if ($isActive) $active++; else $inactive++;

        $stok  = (int)$r->stok;
        $harga = (float)$r->harga;
        $hpp   = is_null($r->hpp) ? null : (float)$r->hpp;

        if ($isActive) {
            $totalStock += $stok;
        }

        if ($harga > 0) {
            $sumPrice += $harga;
            $cntPrice++;
        }

        $marginPct = null;
        if (!is_null($hpp) && $hpp > 0 && $harga > 0) {
            $marginPct = (($harga - $hpp) / $hpp) * 100.0;
            $sumMarginPct += $marginPct;
            $cntMarginPct++;
        }

        $ratingAvg   = (float)$r->rating_avg;
        $ratingCount = (int)$r->rating_count;
        if ($ratingAvg > 0 && $ratingCount > 0) {
            $sumRating += $ratingAvg;
            $cntRating++;
        }

        $createdAt = null;
        $isNew = false;
        if (!empty($r->created_at)) {
            try {
                $createdAt = new DateTime($r->created_at, $tz);
                if ($createdAt >= $newFrom) {
                    $isNew = true;
                }
            } catch (\Exception $e) {
                $createdAt = null;
            }
        }

        $items[] = [
            'id'              => (int)$r->id,
            'nama'            => (string)$r->nama,
            'kategori_id'     => (int)$r->kategori_id,
            'sub_kategori_id' => is_null($r->sub_kategori_id) ? null : (int)$r->sub_kategori_id,
            'harga'           => $harga,
            'hpp'             => $hpp,
            'stok'            => $stok,
            'terlaris'        => (int)$r->terlaris,
            'terlaris_score'  => (float)$r->terlaris_score,
            'rating_avg'      => $ratingAvg,
            'rating_count'    => $ratingCount,
            'is_active'       => $isActive,
            'is_new'          => $isNew,
            'created_at'      => (string)$r->created_at,
        ];
    }

    // ==== Segmentasi produk ====
    // Top terlaris (urut terlaris_score -> terlaris)
    $topSelling = $items;
    usort($topSelling, function($a, $b){
        $cmp = $b['terlaris_score'] <=> $a['terlaris_score'];
        if ($cmp !== 0) return $cmp;
        return $b['terlaris'] <=> $a['terlaris'];
    });
    $topSelling = array_slice($topSelling, 0, 20);

    // Low stock & zero stock
    $lowStock = [];
    $zeroStock = [];
    foreach ($items as $p) {
        if (!$p['is_active']) continue;
        if ($p['stok'] <= 0) {
            $zeroStock[] = $p;
        } elseif ($p['stok'] <= 5) {
            $lowStock[] = $p;
        }
    }
    $lowStock  = array_slice($lowStock, 0, 20);
    $zeroStock = array_slice($zeroStock, 0, 20);

    // Rating bagus tapi penjualan rendah
    $highRatingLowSales = [];
    foreach ($items as $p) {
        if (!$p['is_active']) continue;
        if ($p['rating_avg'] >= 4.5 && $p['rating_count'] >= 2 && $p['terlaris'] <= 10) {
            $highRatingLowSales[] = $p;
        }
    }
    $highRatingLowSales = array_slice($highRatingLowSales, 0, 20);

    // Produk baru tapi masih lambat
    $newButSlow = [];
    foreach ($items as $p) {
        if ($p['is_new'] && $p['terlaris'] <= 3 && $p['is_active']) {
            $newButSlow[] = $p;
        }
    }
    $newButSlow = array_slice($newButSlow, 0, 20);

    return [
        'total'          => $total,
        'active'         => $active,
        'inactive'       => $inactive,
        'total_stock'    => $totalStock,
        'avg_price'      => $cntPrice > 0 ? ($sumPrice / $cntPrice) : 0,
        'avg_margin_pct' => $cntMarginPct > 0 ? ($sumMarginPct / $cntMarginPct) : null,
        'avg_rating'     => $cntRating > 0 ? ($sumRating / $cntRating) : null,
        'items'          => $items,
        'top_selling'    => $topSelling,
        'low_stock'      => $lowStock,
        'zero_stock'     => $zeroStock,
        'high_rating_low_sales' => $highRatingLowSales,
        'new_but_slow'   => $newButSlow,
    ];
}
/** ====== ANALISA PORTOFOLIO PRODUK (MENU) BERDASARKAN TABEL `produk` ====== */
public function analisa_produk()
{
    if ( ! $this->input->is_ajax_request()) {
        show_404();
    }

    // ========== RATE LIMIT: MAX 3 KALI DALAM 1 MENIT PER SESSION ==========
    $rateKey   = 'analisa_produk_hits';
    $nowUnix   = time();
    $window    = 60; // detik
    $maxCalls  = 3;

    $hits = $this->session->userdata($rateKey);
    if ( ! is_array($hits)) {
        $hits = [];
    }

    $hits = array_filter($hits, function($ts) use ($nowUnix, $window){
        return ($nowUnix - (int)$ts) < $window;
    });

    if (count($hits) >= $maxCalls) {
        $this->session->set_userdata($rateKey, $hits);

        return $this->output
            ->set_content_type('application/json','utf-8')
            ->set_output(json_encode([
                'success'      => false,
                'rate_limited' => true,
                'error'        => 'Hanya bisa menganalisis produk maksimal 3 kali dalam 1 menit. Coba lagi beberapa saat lagi.',
            ]));
    }

    $hits[] = $nowUnix;
    $this->session->set_userdata($rateKey, $hits);

    // ========== FILTER (cuma dipakai sebagai konteks tulisan, produk tetap snapshot saat ini) ==========
    $f           = $this->_parse_filter();
    $periodLabel = $this->_period_label($f);

    $tz  = new DateTimeZone('Asia/Makassar');
    $now = new DateTime('now', $tz);

    // Info waktu, tapi ditegaskan bahwa data produk adalah snapshot saat ini
    $infoWaktu  = "Informasi waktu server saat ini untuk konteks analisa produk:\n";
    $infoWaktu .= "- Waktu sekarang: " . $now->format('d/m/Y H:i') . " WITA\n";
    $infoWaktu .= "- Filter periode keuangan yang sedang dipilih: {$periodLabel}\n";
    $infoWaktu .= "- CATATAN: Data produk yang dianalisa adalah snapshot kondisi saat ini di tabel `produk` (stok, terlaris, rating), bukan histori per periode.\n\n";

    // ========== AMBIL SNAPSHOT PRODUK ==========
    $snap = $this->_get_produk_snapshot();

    $totalProduk    = (int)($snap['total']          ?? 0);
    $activeProduk   = (int)($snap['active']         ?? 0);
    $inactiveProduk = (int)($snap['inactive']       ?? 0);
    $totalStock     = (int)($snap['total_stock']    ?? 0);
    $avgPrice       = (float)($snap['avg_price']    ?? 0);
    $avgMarginPct   = $snap['avg_margin_pct'];
    $avgRating      = $snap['avg_rating'];

    // helper buat list text
    $listTop = "";
    $i = 0;
    foreach ($snap['top_selling'] as $p) {
        $i++;
        if ($i > 20) break;
        $listTop .= "- [{$i}] nama=\"".str_replace(["\n","\r"],' ', $p['nama'])
                 .  "\", harga={$p['harga']}, stok={$p['stok']}, terlaris={$p['terlaris']}, "
                 .  "score_terlaris={$p['terlaris_score']}, rating_avg={$p['rating_avg']}, rating_count={$p['rating_count']}\n";
    }
    if ($listTop === "") {
        $listTop = "- (Belum ada data terlaris / semua produk terlaris_score = 0)\n";
    }

    $listLowStock = "";
    $i = 0;
    foreach ($snap['low_stock'] as $p) {
        $i++;
        $listLowStock .= "- [{$i}] nama=\"".str_replace(["\n","\r"],' ', $p['nama'])
                      .  "\", stok={$p['stok']}, harga={$p['harga']}, terlaris={$p['terlaris']}\n";
    }
    if ($listLowStock === "") {
        $listLowStock = "- (Tidak ada produk aktif dengan stok <= 5 selain yang stoknya 0)\n";
    }

    $listZeroStock = "";
    $i = 0;
    foreach ($snap['zero_stock'] as $p) {
        $i++;
        $listZeroStock .= "- [{$i}] nama=\"".str_replace(["\n","\r"],' ', $p['nama'])
                       .  "\", stok={$p['stok']}, harga={$p['harga']}, terlaris={$p['terlaris']}\n";
    }
    if ($listZeroStock === "") {
        $listZeroStock = "- (Tidak ada produk aktif yang stoknya 0)\n";
    }

    $listHighRatingLowSales = "";
    $i = 0;
    foreach ($snap['high_rating_low_sales'] as $p) {
        $i++;
        $listHighRatingLowSales .= "- [{$i}] nama=\"".str_replace(["\n","\r"],' ', $p['nama'])
                                 .  "\", rating_avg={$p['rating_avg']}, rating_count={$p['rating_count']}, terlaris={$p['terlaris']}, stok={$p['stok']}\n";
    }
    if ($listHighRatingLowSales === "") {
        $listHighRatingLowSales = "- (Belum ada contoh kuat produk dengan rating tinggi tapi penjualan rendah sesuai kriteria yang dipakai).\n";
    }

    $listNewButSlow = "";
    $i = 0;
    foreach ($snap['new_but_slow'] as $p) {
        $i++;
        $listNewButSlow .= "- [{$i}] nama=\"".str_replace(["\n","\r"],' ', $p['nama'])
                         .  "\", created_at={$p['created_at']}, terlaris={$p['terlaris']}, stok={$p['stok']}\n";
    }
    if ($listNewButSlow === "") {
        $listNewButSlow = "- (Tidak ditemukan produk baru 30 hari terakhir dengan penjualan yang sangat pelan menurut kriteria sederhana ini.)\n";
    }

    // ========== SUSUN PROMPT UNTUK GEMINI ==========
    $prompt  = "Kamu adalah konsultan produk/menu untuk usaha AUSI Cafe & Billiard.\n";
    $prompt .= "Fokus analisa ini adalah PORTOFOLIO PRODUK (menu makanan & minuman) berdasarkan tabel `produk`.\n\n";

    $prompt .= $infoWaktu;

    $prompt .= "RINGKASAN ANGKA UTAMA PORTOFOLIO PRODUK:\n";
    $prompt .= "- total_produk_di_database         = {$totalProduk}\n";
    $prompt .= "- produk_aktif (is_active=1)       = {$activeProduk}\n";
    $prompt .= "- produk_non_aktif (is_active=0)   = {$inactiveProduk}\n";
    $prompt .= "- total_stok_produk_aktif          = {$totalStock}\n";
    $prompt .= "- harga_rata_rata_produk_aktif     = {$avgPrice}\n";
    if (!is_null($avgMarginPct)) {
        $prompt .= "- margin_kotor_rata_rata (estimasi) = ".round($avgMarginPct,1)." persen (dari field harga dan hpp, hanya untuk produk yang punya hpp)\n";
    } else {
        $prompt .= "- margin_kotor_rata_rata (estimasi) = (belum bisa dihitung karena hpp banyak yang kosong)\n";
    }
    if (!is_null($avgRating)) {
        $prompt .= "- rating_rata_rata_produk_ber-rating = ".round($avgRating,2)." dari 5\n";
    } else {
        $prompt .= "- rating_rata_rata_produk_ber-rating = (belum bisa dihitung karena hampir tidak ada rating)\n";
    }
    $prompt .= "\n";

    $prompt .= "KETERANGAN FIELD YANG DIPAKAI:\n";
    $prompt .= "- harga       : harga jual satuan produk dalam rupiah (tanpa titik).\n";
    $prompt .= "- hpp         : perkiraan harga pokok penjualan per produk (boleh kosong).\n";
    $prompt .= "- stok        : stok produk (jumlah unit yang bisa dijual).\n";
    $prompt .= "- terlaris    : angka volume terjual (counter), semakin besar semakin laris.\n";
    $prompt .= "- terlaris_score : skor algoritma terlaris yang mempertimbangkan waktu, semakin besar semakin laris.\n";
    $prompt .= "- rating_avg  : rating rata-rata (0–5) berdasarkan ulasan pelanggan.\n";
    $prompt .= "- rating_count: jumlah ulasan.\n";
    $prompt .= "- is_active   : 1 = produk masih dijual, 0 = disembunyikan dari menu.\n\n";

    $prompt .= "DAFTAR PRODUK TERLARIS (MAKSIMAL 20 ITEM, URUT TERLARIS_SCORE → TERLARIS):\n";
    $prompt .= $listTop . "\n";

    $prompt .= "DAFTAR PRODUK DENGAN STOK RENDAH (aktif, stok antara 1 s.d 5):\n";
    $prompt .= $listLowStock . "\n";

    $prompt .= "DAFTAR PRODUK DENGAN STOK 0 (aktif tapi stok 0):\n";
    $prompt .= $listZeroStock . "\n";

    $prompt .= "DAFTAR PRODUK DENGAN RATING BAGUS TAPI PENJUALAN MASIH RENDAH\n";
    $prompt .= "(rating_avg >= 4.5, rating_count >= 2, terlaris <= 10):\n";
    $prompt .= $listHighRatingLowSales . "\n";

    $prompt .= "DAFTAR PRODUK BARU (±30 HARI TERAKHIR) TAPI PENJUALANNYA MASIH PELAN (terlaris <= 3):\n";
    $prompt .= $listNewButSlow . "\n";

    $prompt .= "\nPETUNJUK UNTUK INTERPRETASI (boleh kamu gunakan sebagai patokan kasar, bukan aturan baku):\n";
    $prompt .= "- Produk dengan terlaris_score sangat tinggi dan stok relatif aman = tulang punggung menu yang perlu dijaga kualitas & ketersediaannya.\n";
    $prompt .= "- Produk dengan stok rendah/0 tapi terlaris tinggi = risiko kehabisan stok, perlu perhatian pembelian/produksi.\n";
    $prompt .= "- Produk dengan rating tinggi tapi penjualan rendah = kandidat untuk dipromosikan (misalnya ditonjolkan di menu, dibuatkan bundling, atau konten media sosial).\n";
    $prompt .= "- Produk baru yang penjualannya lambat = bisa jadi butuh edukasi pelanggan atau butuh perbaikan harga/penyajian/nama menu.\n\n";

    $prompt .= "TUGASMU:\n";
    $prompt .= "1. Buat RINGKASAN SINGKAT tentang kondisi portofolio produk AUSI saat ini (berapa banyak menu, apakah variannya terlalu banyak/ terlalu sedikit, dll).\n";
    $prompt .= "2. Analisa PRODUK TERLARIS: siapa saja menu tulang punggung (top 3–5) dan bagaimana sebaiknya dijaga (stok, kualitas, konsistensi rasa).\n";
    $prompt .= "3. Analisa RISIKO STOK: jelaskan apa dampak jika produk-produk yang stoknya rendah/0 dibiarkan (misalnya pelanggan kecewa, penjualan hilang, pengalaman dine-in terganggu).\n";
    $prompt .= "4. Analisa PELUANG PROMOSI: gunakan daftar produk dengan rating bagus tapi penjualan rendah, juga produk-produk baru, untuk memberi ide promosi konkret.\n";
    $prompt .= "5. Jika informasi margin (hpp) cukup, komentari secara umum apakah rentang harga & margin sudah sehat atau perlu penyesuaian.\n";
    $prompt .= "6. Berikan REKOMENDASI PRAKTIS yang dibagi menjadi:\n";
    $prompt .= "   - Perbaikan cepat (1–2 minggu ke depan): misalnya top-up stok, menonaktifkan menu membingungkan, mengubah urutan menu, highlight di kasir.\n";
    $prompt .= "   - Perbaikan menengah (1–3 bulan): misal redesign menu, bundling paket, penyesuaian harga untuk menu tertentu.\n";
    $prompt .= "   - Arah pengembangan produk (3–6 bulan): misalnya fokus ke jenis menu tertentu, kurangi menu yang sepi, eksplorasi varian baru dari menu favorit.\n\n";

    $prompt .= "GAYA BAHASA:\n";
    $prompt .= "- Pakai Bahasa Indonesia yang sopan tapi santai, seperti laporan ke pemilik usaha dan tim dapur/bar.\n";
    $prompt .= "- Hindari bahasa yang menjatuhkan; gunakan nada suportif dan membangun.\n";
    $prompt .= "- Jangan bahas topik di luar konteks bisnis (politik, SARA, dll).\n\n";

    // IDENTITAS ASISTEN
    $prompt .= "IDENTITAS ASISTEN:\n";
    $prompt .= "- Di bagian PALING AWAL output, tulis satu kalimat perkenalan TANPA tanda kutip:\n";
    $prompt .= "  Halo, saya Robot AUSI, asisten analisa otomatis di AUSI Cafe & Billiard.\n";
    $prompt .= "- Setelah kalimat ini, lanjutkan dengan bagian 'Ringkasan Portofolio Produk' dan seterusnya.\n\n";

    $prompt .= "FORMAT OUTPUT:\n";
    $prompt .= "- Tulis dalam HTML sederhana (tanpa <html> atau <body>).\n";
    $prompt .= "- Gunakan <h4>, <p>, <ul><li>, dan <hr> bila perlu.\n";
    $prompt .= "- Buat bagian-bagian seperti: 'Ringkasan Portofolio Produk', 'Produk Terlaris dan Tulang Punggung Menu', 'Risiko Stok dan Ketersediaan Menu', 'Peluang Promosi Produk', 'Rekomendasi Tindak Lanjut'.\n";

    // PANGGIL GEMINI
    $ai = $this->_call_gemini($prompt);

    if ( ! $ai['success']) {
        return $this->output
            ->set_content_type('application/json','utf-8')
            ->set_output(json_encode([
                'success' => false,
                'error'   => $ai['error'] ?? 'Gagal memanggil AI untuk analisa produk.',
            ]));
    }

    $html = (string)($ai['output'] ?? '');
    if (strpos($html, '<') === false) {
        $html = nl2br(htmlspecialchars($html, ENT_QUOTES, 'UTF-8'));
    }

    $out = [
        'success' => true,
        'title'   => 'Analisa Portofolio Produk AUSI',
        'html'    => $html,
        'filter'  => $f,
        'snapshot'=> $snap,
    ];

    return $this->output
        ->set_content_type('application/json','utf-8')
        ->set_output(json_encode($out));
}
/**
 * Snapshot transaksi dari tabel pesanan + pesanan_paid
 * - Filter berdasarkan created_at (pesanan / pesanan_paid)
 * - Bisa difilter mode (dinein/walkin/delivery) & metode bayar (cash/qris/transfer)
 * - Dipakai oleh analisa_transaksi() untuk menyusun prompt AI
 */
private function _get_transaksi_snapshot(array $f): array
{
    // ====== NORMALISASI TANGGAL ======
    $rawFrom = isset($f['date_from']) ? trim((string)$f['date_from']) : '';
    $rawTo   = isset($f['date_to'])   ? trim((string)$f['date_to'])   : '';

    if ($rawFrom !== '') {
        // jika hanya YYYY-MM-DD
        if (strlen($rawFrom) === 10) {
            $dateFrom = $rawFrom . ' 00:00:00';
        } else {
            $dateFrom = $rawFrom;
        }
    } else {
        $dateFrom = date('Y-m-d 00:00:00');
    }

    if ($rawTo !== '') {
        if (strlen($rawTo) === 10) {
            $dateTo = $rawTo . ' 23:59:59';
        } else {
            $dateTo = $rawTo;
        }
    } else {
        $dateTo = date('Y-m-d 23:59:59');
    }

    $mode   = $f['mode']   ?? 'all';  // dinein / walkin / delivery / all
    $metode = $f['metode'] ?? 'all';  // cash / transfer / qris / all

    // =========================================
    // 1) RINGKASAN PESANAN (TABLE: pesanan)
    // =========================================

    // Basis waktu: pesanan.created_at
    $whereOrder = "created_at >= ? AND created_at <= ?";
    $bindOrder  = [$dateFrom, $dateTo];

    if ($mode !== 'all') {
        $whereOrder .= " AND mode = ?";
        $bindOrder[] = $mode;
    }

    if ($metode !== 'all') {
        // kolom metode bayar di pesanan: paid_method (enum)
        $whereOrder .= " AND paid_method = ?";
        $bindOrder[] = $metode;
    }

    // Ringkasan global pesanan
    $sqlOrderSummary = "
        SELECT
          COUNT(*) AS total_pesanan,
          SUM(IFNULL(grand_total, total)) AS total_tagihan,
          SUM(
                  CASE 
                    WHEN status = 'paid'
                    THEN 1 ELSE 0
                  END
                ) AS order_lunas
            ,
          SUM(
                  CASE 
                    WHEN status = 'paid'
                    THEN IFNULL(grand_total, total) 
                    ELSE 0 
                  END
                ) AS total_tagihan_lunas,

          SUM(
            CASE 
              WHEN status = 'canceled' 
              THEN IFNULL(grand_total, total) 
              ELSE 0 
            END
          ) AS total_tagihan_batal
        FROM pesanan
        WHERE {$whereOrder}
    ";
    $orderSummary = $this->db->query($sqlOrderSummary, $bindOrder)->row_array() ?: [];

    $totalPesanan      = (int)($orderSummary['total_pesanan']       ?? 0);
    $totalTagihan      = (int)($orderSummary['total_tagihan']       ?? 0);
    $orderLunas        = (int)($orderSummary['order_lunas']         ?? 0);
    $totalTagihanLunas = (int)($orderSummary['total_tagihan_lunas'] ?? 0);
    $totalTagihanBatal = (int)($orderSummary['total_tagihan_batal'] ?? 0);
    $orderBelumLunas   = max(0, $totalPesanan - $orderLunas);

    // Breakdown pesanan per mode
    $sqlOrderByMode = "
        SELECT
          mode,
          COUNT(*) AS total_order,
          SUM(IFNULL(grand_total, total)) AS total_tagihan,
          SUM(
  CASE 
    WHEN status = 'paid'
    THEN 1 ELSE 0
  END
) AS order_lunas

        FROM pesanan
        WHERE {$whereOrder}
        GROUP BY mode
    ";
    $byMode = $this->db->query($sqlOrderByMode, $bindOrder)->result_array();

    // Breakdown pesanan per metode bayar (dari pesanan.paid_method)
    $sqlOrderByMethod = "
        SELECT
          COALESCE(paid_method, '') AS paid_method,
          COUNT(*) AS total_order,
          SUM(IFNULL(grand_total, total)) AS total_tagihan,
          SUM(
  CASE 
    WHEN status = 'paid'
    THEN 1 ELSE 0
  END
) AS order_lunas

        FROM pesanan
        WHERE {$whereOrder}
        GROUP BY COALESCE(paid_method, '')
    ";
    $byMethod = $this->db->query($sqlOrderByMethod, $bindOrder)->result_array();

    // Sample data pesanan (buat dicek di modal)
    // Sample data pesanan (buat dicek di modal)
    // tambahkan lunas_flag biar AI paham mana yang dianggap lunas oleh sistem
       $sqlOrdersSample = "
        SELECT
          id,
          nomor,
          mode,
          status,
          status_pesanan,
          tutup_transaksi,
          paid_method,
          paid_at,
          created_at,
          IFNULL(grand_total, total) AS tagihan,
          CASE
            WHEN status = 'paid'
            THEN 1 ELSE 0
          END AS lunas_flag
        FROM pesanan
        WHERE {$whereOrder}
        ORDER BY created_at DESC, id DESC
        LIMIT 80
    ";


    $ordersSample = $this->db->query($sqlOrdersSample, $bindOrder)->result();

    // =========================================
    // 2) RINGKASAN PEMBAYARAN (TABLE: pesanan_paid)
    //    Join ke pesanan via src_id
    // =========================================

    // Basis filter tetap pesanan.created_at supaya konsisten
    $wherePaid = "p.created_at >= ? AND p.created_at <= ?";
    $bindPaid  = [$dateFrom, $dateTo];

    if ($mode !== 'all') {
        $wherePaid .= " AND p.mode = ?";
        $bindPaid[] = $mode;
    }

    if ($metode !== 'all') {
        $wherePaid .= " AND pp.paid_method = ?";
        $bindPaid[] = $metode;
    }

    // Ringkasan total pembayaran
    $sqlSumPaid = "
        SELECT
          COUNT(*) AS total_row_pembayaran,
          SUM(pp.grand_total) AS total_bayar
        FROM pesanan_paid pp
        JOIN pesanan p ON p.id = pp.src_id
        WHERE {$wherePaid}
    ";
    $sumPaid = $this->db->query($sqlSumPaid, $bindPaid)->row_array() ?: [];

    $totalRowPembayaran = (int)($sumPaid['total_row_pembayaran'] ?? 0);
    $totalBayar         = (int)($sumPaid['total_bayar']           ?? 0);

    // Berapa pesanan unik yang punya pembayaran?
    $sqlOrderPaid = "
        SELECT
          COUNT(DISTINCT pp.src_id) AS order_terbayar
        FROM pesanan_paid pp
        JOIN pesanan p ON p.id = pp.src_id
        WHERE {$wherePaid}
    ";
    $rowOrderPaid  = $this->db->query($sqlOrderPaid, $bindPaid)->row_array() ?: [];
    $orderTerbayar = (int)($rowOrderPaid['order_terbayar'] ?? 0);

    // Breakdown pembayaran per metode bayar (dari pesanan_paid.paid_method)
    $sqlPaidByMethod = "
        SELECT
          COALESCE(pp.paid_method, '') AS metode_bayar,
          COUNT(*) AS row_count,
          SUM(pp.grand_total) AS total_bayar
        FROM pesanan_paid pp
        JOIN pesanan p ON p.id = pp.src_id
        WHERE {$wherePaid}
        GROUP BY COALESCE(pp.paid_method, '')
    ";
    $paidByMethod = $this->db->query($sqlPaidByMethod, $bindPaid)->result_array();

    // Sample pembayaran
    $sqlPaymentsSample = "
        SELECT
          pp.id,
          pp.src_id AS pesanan_id,
          pp.nomor,
          pp.paid_method AS metode_bayar,
          pp.grand_total AS jumlah,
          COALESCE(pp.catatan, p.catatan, '') AS keterangan,
          pp.paid_at,
          pp.created_at
        FROM pesanan_paid pp
        JOIN pesanan p ON p.id = pp.src_id
        WHERE {$wherePaid}
        ORDER BY pp.created_at DESC, pp.id DESC
        LIMIT 80
    ";
    $paymentsSample = $this->db->query($sqlPaymentsSample, $bindPaid)->result();

    // =========================================
    // 3) SUSUN SNAPSHOT
    // =========================================

    $summaryPesanan = [
        'total_order'         => $totalPesanan,
        'order_lunas'         => $orderLunas,
        'order_belum_lunas'   => $orderBelumLunas,
        'total_tagihan'       => $totalTagihan,
        'total_tagihan_lunas' => $totalTagihanLunas,
        'total_tagihan_batal' => $totalTagihanBatal,
    ];

    $summaryPaid = [
        'total_row_pembayaran' => $totalRowPembayaran,
        'total_order_terbayar' => $orderTerbayar,
        'total_nominal_bayar'  => $totalBayar,
    ];

    $summaryGlobal = [
        'total_pesanan'            => $totalPesanan,
        'total_tagihan'            => $totalTagihan,
        'total_tagihan_lunas_flag' => $totalTagihanLunas,
        'total_tagihan_batal'      => $totalTagihanBatal,
        'total_bayar'              => $totalBayar,
        'order_terbayar'           => $orderTerbayar,
        'order_belum_lunas'        => $orderBelumLunas,
        'selisih_tagihan_vs_bayar' => ($totalTagihan - $totalBayar),
        'total_row_pembayaran'     => $totalRowPembayaran,
    ];

    return [
        'periode'        => [
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
            'basis'     => 'pesanan.created_at',
        ],
        'summary_global' => $summaryGlobal,
        'summary_pesanan'=> $summaryPesanan,
        'summary_paid'   => $summaryPaid,
        'by_mode'        => $byMode,
        'by_method'      => $byMethod,
        'paid_by_method' => $paidByMethod,
        'orders'         => $ordersSample,
        'payments'       => $paymentsSample,
    ];
}

/** ====== ANALISA TRANSAKSI (PESANAN VS PESANAN_PAID) ====== */
public function analisa_transaksi()
{
    if ( ! $this->input->is_ajax_request()) {
        show_404();
    }

    // ========== RATE LIMIT: MAX 3 KALI DALAM 1 MENIT PER SESSION ==========
    $rateKey   = 'analisa_transaksi_hits';
    $nowUnix   = time();
    $window    = 60;
    $maxCalls  = 3;

    $hits = $this->session->userdata($rateKey);
    if ( ! is_array($hits)) {
        $hits = [];
    }

    $hits = array_filter($hits, function($ts) use ($nowUnix, $window){
        return ($nowUnix - (int)$ts) < $window;
    });

    if (count($hits) >= $maxCalls) {
        $this->session->set_userdata($rateKey, $hits);

        return $this->output
            ->set_content_type('application/json','utf-8')
            ->set_output(json_encode([
                'success'      => false,
                'rate_limited' => true,
                'error'        => 'Hanya bisa menganalisis transaksi maksimal 3 kali dalam 1 menit. Coba lagi beberapa saat lagi.',
            ]));
    }

    $hits[] = $nowUnix;
    $this->session->set_userdata($rateKey, $hits);

    // ========== FILTER & LABEL PERIODE ==========
    $f           = $this->_parse_filter();
    $periodLabel = $this->_period_label($f);

    $tz  = new DateTimeZone('Asia/Makassar');
    $now = new DateTime('now', $tz);

    try {
        $df = DateTime::createFromFormat('Y-m-d H:i:s', $f['date_from'], $tz)
            ?: new DateTime($f['date_from'], $tz);
    } catch (\Exception $e) {
        $df = new DateTime('now', $tz);
    }

    try {
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $f['date_to'], $tz)
            ?: new DateTime($f['date_to'], $tz);
    } catch (\Exception $e) {
        $dt = new DateTime('now', $tz);
    }

    $infoWaktu  = "Informasi waktu server untuk konteks analisa transaksi:\n";
    $infoWaktu .= "- Waktu sekarang: " . $now->format('d/m/Y H:i') . " WITA\n";
    $infoWaktu .= "- Periode filter transaksi (berdasarkan created_at): " . $df->format('d/m/Y H:i') . " s.d " . $dt->format('d/m/Y H:i') . " WITA\n";

    $periodeMasihBerjalan = false;
    if ($now >= $df && $now <= $dt) {
        $periodeMasihBerjalan = true;

        if ($df->format('Y-m-d') === $dt->format('Y-m-d')) {
            $infoWaktu .= "Catatan: Periode ini MASIH BERJALAN pada hari yang sama (data transaksi masih bertambah, baru sampai sekitar jam "
                        . $now->format('H:i') . ").\n";
        } else {
            $infoWaktu .= "Catatan: Periode ini MASIH BERJALAN (tanggal akhir belum lewat seluruhnya), jadi analisa transaksi masih sementara.\n";
        }
    } else {
        if ($dt < $now) {
            $infoWaktu .= "Periode ini SUDAH SELESAI (masa lalu), kamu boleh memberikan evaluasi transaksi yang lebih final.\n";
        } else {
            $infoWaktu .= "Periode filter berada di masa depan. Jika datanya nol, anggap saja belum ada transaksi.\n";
        }
    }

    // ========== SNAPSHOT TRANSAKSI ==========
    $snap     = $this->_get_transaksi_snapshot($f);
    $sumP     = $snap['summary_pesanan'] ?? [];
    $sumPaid  = $snap['summary_paid']    ?? [];

    $totalOrder       = (int)($sumP['total_order']       ?? 0);
    $orderLunas       = (int)($sumP['order_lunas']       ?? 0);
    $orderBelumLunas  = (int)($sumP['order_belum_lunas'] ?? max(0, $totalOrder - $orderLunas));
    $totalTagihan     = (int)($sumP['total_tagihan']     ?? 0);

    $totalRowBayar    = (int)($sumPaid['total_row_pembayaran'] ?? 0);
    $orderTerbayar    = (int)($sumPaid['total_order_terbayar'] ?? 0);
    $totalNominalBayar= (int)($sumPaid['total_nominal_bayar']  ?? 0);

    $selisihBayar     = $totalNominalBayar - $totalTagihan; // + berarti lebih banyak bayar, - berarti masih kurang
    $rasioBayar       = ($totalTagihan > 0)
                        ? round(($totalNominalBayar / $totalTagihan) * 100, 1)
                        : null;
    $rasioOrderLunas  = ($totalOrder > 0)
                        ? round(($orderLunas / $totalOrder) * 100, 1)
                        : null;

    // MODE & METODE LABEL
    $metodeLabelMap = [
        'all'      => 'semua metode pembayaran',
        'cash'     => 'hanya pembayaran tunai (cash)',
        'qris'     => 'hanya pembayaran via QRIS',
        'transfer' => 'hanya pembayaran via transfer',
    ];
    $modeLabelMap = [
        'all'      => 'semua mode pesanan (dine-in, walk-in, delivery)',
        'walkin'   => 'hanya pesanan Walk-in / Takeaway',
        'dinein'   => 'hanya pesanan Dine-in (makan di tempat)',
        'delivery' => 'hanya pesanan Delivery',
    ];

    $metode = $f['metode'] ?? 'all';
    $mode   = $f['mode']   ?? 'all';

    $metodeLabel = $metodeLabelMap[$metode] ?? $metode;
    $modeLabel   = $modeLabelMap[$mode]     ?? $mode;

    // Rangkuman per mode
    $listMode = "";
    if (!empty($snap['by_mode'])) {
        foreach ($snap['by_mode'] as $row) {
            $m   = (string)($row['mode'] ?? '');
            $lbl = $m;
            if ($m === 'dinein')   $lbl = 'DINE-IN';
            if ($m === 'walkin')   $lbl = 'WALK-IN/TAKEAWAY';
            if ($m === 'delivery') $lbl = 'DELIVERY';
            $to  = (int)($row['total_order']   ?? 0);
            $ol  = (int)($row['order_lunas']   ?? 0);
            $tt  = (int)($row['total_tagihan'] ?? 0);
            $rp  = ($to > 0) ? round($ol / $to * 100, 1) : 0;

            $listMode .= "- Mode {$lbl}: total_order={$to}, order_lunas={$ol} ({$rp}%), total_tagihan={$tt}\n";
        }
    } else {
        $listMode .= "- Tidak ada pemecahan per mode untuk periode ini.\n";
    }

    // Rangkuman per metode bayar di pesanan
    $listMetodePesanan = "";
    if (!empty($snap['by_method'])) {
        foreach ($snap['by_method'] as $row) {
            $pm = trim((string)($row['paid_method'] ?? ''));
            $lbl = $pm ?: '(kosong)';
            if ($pm === 'cash')     $lbl = 'CASH (tunai)';
            if ($pm === 'qris')     $lbl = 'QRIS';
            if ($pm === 'transfer') $lbl = 'TRANSFER';

            $to  = (int)($row['total_order']   ?? 0);
            $ol  = (int)($row['order_lunas']   ?? 0);
            $tt  = (int)($row['total_tagihan'] ?? 0);
            $rp  = ($to > 0) ? round($ol / $to * 100, 1) : 0;

            $listMetodePesanan .= "- Pesanan dengan {$lbl}: total_order={$to}, order_lunas={$ol} ({$rp}%), total_tagihan={$tt}\n";
        }
    } else {
        $listMetodePesanan .= "- Tidak ada pemecahan per metode bayar di tabel pesanan.\n";
    }

    // Rangkuman per metode bayar di pesanan_paid
    $listMetodePembayaran = "";
    if (!empty($snap['paid_by_method'])) {
        foreach ($snap['paid_by_method'] as $row) {
            $pm = trim((string)($row['metode_bayar'] ?? ''));
            $lbl = $pm ?: '(kosong)';
            if ($pm === 'cash')     $lbl = 'CASH (tunai)';
            if ($pm === 'qris')     $lbl = 'QRIS';
            if ($pm === 'transfer') $lbl = 'TRANSFER';

            $rc = (int)($row['row_count']   ?? 0);
            $tb = (int)($row['total_bayar'] ?? 0);
            $listMetodePembayaran .= "- Pembayaran {$lbl}: row_pembayaran={$rc}, total_bayar={$tb}\n";
        }
    } else {
        $listMetodePembayaran .= "- Tidak ada data pemecahan metode bayar di tabel pesanan_paid untuk periode ini.\n";
    }

    // Sample pesanan
    // Sample pesanan
        $listOrderSample = "";
        if (!empty($snap['orders'])) {
            $i = 0;
            foreach ($snap['orders'] as $r) {
                $i++;
                $tgl   = substr((string)$r->created_at, 0, 16);
                $paid  = $r->paid_at ? substr((string)$r->paid_at, 0, 16) : '-';

                // status di DB & status_pesanan
                $statusDb   = (string)($r->status ?? '');
                $statusView = (string)($r->status_pesanan ?? '');
                if ($statusView === '') $statusView = '(tanpa status_pesanan)';

                $pm        = (string)($r->paid_method ?? '');
                $tag       = (int)($r->tagihan ?? 0);
                $tutup     = (int)($r->tutup_transaksi ?? 0);
                $lunasFlag = (int)($r->lunas_flag ?? 0);

                $listOrderSample .= "- [{$i}] "
                    . "id={$r->id}, nomor={$r->nomor}, mode={$r->mode}, tgl={$tgl}, "
                    . "status_db={$statusDb}, status_pesanan={$statusView}, "
                    . "tutup_transaksi={$tutup}, lunas_flag={$lunasFlag}, "
                    . "paid_at={$paid}, paid_method={$pm}, tagihan={$tag}\n";

                if ($i >= 80) break;
            }
        } else {
            $listOrderSample .= "- (Tidak ada pesanan pada periode ini)\n";
        }


    // Sample pembayaran
    $listPaymentSample = "";
    if (!empty($snap['payments'])) {
        $i = 0;
        foreach ($snap['payments'] as $r) {
            $i++;
            $tgl = substr((string)$r->created_at, 0, 16);
            $ket = trim((string)$r->keterangan);
            if (mb_strlen($ket) > 60) {
                $ket = mb_substr($ket, 0, 60) . '...';
            }
            $ket = str_replace(["\r","\n"], ' ', $ket);

            $listPaymentSample .= "- [{$i}] id={$r->id}, pesanan_id={$r->pesanan_id}, tgl={$tgl}, metode_bayar={$r->metode_bayar}, jumlah=".(int)$r->jumlah.", ket=\"{$ket}\"\n";
            if ($i >= 80) break;
        }
    } else {
        $listPaymentSample .= "- (Tidak ada pembayaran yang tercatat di pesanan_paid pada periode ini)\n";
    }

    // ========= SUSUN PROMPT UNTUK GEMINI =========
    $prompt  = "Kamu adalah konsultan keuangan/operasional untuk AUSI Cafe & Billiard.\n";
    $prompt .= "Fokus analisa ini adalah ARUS TRANSAKSI: dari pesanan (tabel pesanan) sampai pencatatan pembayaran (tabel pesanan_paid).\n\n";

    $prompt .= "PERIODE DATA:\n";
    $prompt .= "- Label periode: {$periodLabel}\n";
    $prompt .= "- Filter metode pembayaran: {$metodeLabel}\n";
    $prompt .= "- Filter mode pesanan: {$modeLabel}\n\n";

    $prompt .= $infoWaktu . "\n";

    if ($periodeMasihBerjalan) {
        $prompt .= "PERHATIAN: Periode MASIH BERJALAN, jadi analisa transaksi harus dianggap SEMENTARA.\n";
        $prompt .= "- Gunakan frasa seperti 'sementara ini' atau 'berdasarkan data yang sudah tercatat'.\n";
        $prompt .= "- Jangan menulis seolah-olah closing harian sudah final.\n\n";
    }

    $prompt .= "RINGKASAN GLOBAL TRANSAKSI (ANGKA DALAM RUPIAH TANPA TITIK):\n";
    $prompt .= "- total_order            = {$totalOrder}\n";
    $prompt .= "- order_lunas (paid_at)  = {$orderLunas}\n";
    $prompt .= "- order_belum_lunas      = {$orderBelumLunas}\n";
    $prompt .= "- total_tagihan_pesanan  = {$totalTagihan}\n";
    $prompt .= "- total_row_pembayaran   = {$totalRowBayar} (baris di pesanan_paid)\n";
    $prompt .= "- total_order_terbayar   = {$orderTerbayar} (distinct pesanan_id di pesanan_paid)\n";
    $prompt .= "- total_nominal_bayar    = {$totalNominalBayar}\n";
    if (!is_null($rasioBayar)) {
        $prompt .= "- rasio_bayar_vs_tagihan = {$rasioBayar}% (total_nominal_bayar / total_tagihan)\n";
    } else {
        $prompt .= "- rasio_bayar_vs_tagihan tidak bisa dihitung (total_tagihan = 0 atau belum ada data).\n";
    }
    if (!is_null($rasioOrderLunas)) {
        $prompt .= "- rasio_order_lunas      = {$rasioOrderLunas}% dari total_order.\n";
    }
    $prompt .= "- selisih_total_bayar_minus_tagihan = {$selisihBayar} (positif = pembayaran lebih besar dari tagihan, negatif = masih kurang)\n\n";

    $prompt .= "RINGKASAN PER MODE (dari pesanan):\n";
    $prompt .= $listMode . "\n";

    $prompt .= "RINGKASAN PER METODE BAYAR DI PESANAN (paid_method):\n";
    $prompt .= $listMetodePesanan . "\n";

    $prompt .= "RINGKASAN PER METODE BAYAR DI PESANAN_PAID (metode_bayar):\n";
    $prompt .= $listMetodePembayaran . "\n";

    $prompt .= "CONTOH PESANAN (maksimal 80 baris, paling baru di atas):\n";
    $prompt .= $listOrderSample . "\n";

    $prompt .= "CONTOH PEMBAYARAN DI PESANAN_PAID (maksimal 80 baris, paling baru di atas):\n";
    $prompt .= $listPaymentSample . "\n";

    $prompt .= "PENTING UNTUK INTERPRETASI:\n";
    $prompt .= "- paid_at di pesanan menandakan transaksi dianggap lunas di kasir.\n";
    $prompt .= "- Selain paid_at, sistem juga punya kolom lunas_flag (0 atau 1):\n";
    $prompt .= "  * lunas_flag = 1 berarti menurut sistem pesanan ini sudah dianggap lunas.\n";
    $prompt .= "  * lunas_flag = 0 berarti BELUM lunas atau dibatalkan.\n";
    $prompt .= "- status di pesanan bisa berisi nilai seperti: new, paid, canceled, dll.\n";
    $prompt .= "- Jika status_db = 'canceled' ATAU status_pesanan mengandung kata 'batal' / 'cancel', anggap pesanan tersebut DIBATALKAN, bukan lunas.\n";
    $prompt .= "- Untuk pesanan yang dibatalkan, jangan menulis seolah-olah itu 'dianggap lunas' atau 'seharusnya ada pembayaran di pesanan_paid'. Boleh disebut sebagai pesanan yang sudah dibatalkan saja.\n";
    $prompt .= "- Jangan pernah menyebut suatu pesanan 'dianggap lunas' kalau lunas_flag = 0.\n";
    $prompt .= "- pesanan_paid berisi detail pembayaran (bisa saja 1 pesanan punya beberapa baris pembayaran, misalnya DP lalu pelunasan).\n";
    $prompt .= "- Jangan langsung menghakimi bahwa selisih negatif/positif pasti salah; bisa saja ada DP, pembulatan, atau voucher. Jelaskan sebagai 'perlu dicek' atau 'patut dipantau'.\n\n";


    $prompt .= "TUGASMU:\n";
    $prompt .= "1. Buat RINGKASAN SINGKAT kondisi transaksi pada periode ini: apakah arus dari pesanan ke pembayaran terlihat rapi atau masih banyak yang belum tercatat.\n";
    $prompt .= "2. Analisa ketepatan pencatatan pembayaran:\n";
    $prompt .= "   - Bandingkan total_tagihan vs total_nominal_bayar dan rasio_bayar_vs_tagihan.\n";
    $prompt .= "   - Jika banyak order yang sudah lunas di pesanan tetapi belum muncul di pesanan_paid (atau sebaliknya), tulis sebagai area risiko.\n";
    $prompt .= "3. Bahas pola per MODE (dine-in / walk-in / delivery) dan per METODE BAYAR (cash / QRIS / transfer):\n";
    $prompt .= "   - Mode / metode mana yang paling banyak transaksinya.\n";
    $prompt .= "   - Apakah ada indikasi mode tertentu sering belum lunas / belum tercatat pembayarannya.\n";
    $prompt .= "4. Soroti POTENSI MASALAH:\n";
    $prompt .= "   - Selisih besar antara total_tagihan dan total_nominal_bayar.\n";
    $prompt .= "   - Kemungkinan pembayaran ganda, DP yang belum dilunasi, atau pesanan yang statusnya belum diupdate.\n";
    $prompt .= "   - Jelaskan dengan bahasa hati-hati, misalnya 'perlu direview', 'patut dicek ulang', bukan langsung menuduh.\n";
    $prompt .= "5. Berikan REKOMENDASI PRAKTIS untuk memperbaiki alur transaksi: SOP update status, pencocokan kasir vs pesanan_paid, checklist closing harian, dll.\n";
    $prompt .= "6. Jika data masih sedikit atau campur aduk, jujur saja dan sarankan perbaikan pencatatan dulu.\n\n";

    $prompt .= "GAYA BAHASA:\n";
    $prompt .= "- Pakai Bahasa Indonesia yang sopan tapi santai, seolah-olah memberikan laporan ke pemilik usaha.\n";
    $prompt .= "- Hindari istilah yang terlalu teknis; jelaskan dengan kalimat yang mudah dipahami.\n";
    $prompt .= "- Jangan bahas hal di luar konteks (politik, SARA, dan sebagainya).\n\n";

    // Identitas Robot AUSI
    $prompt .= "IDENTITAS ASISTEN:\n";
    $prompt .= "- Di bagian PALING AWAL output, tulis satu kalimat perkenalan TANPA tanda kutip:\n";
    $prompt .= "  Halo, saya Robot AUSI, asisten analisa otomatis di AUSI Cafe & Billiard.\n";
    $prompt .= "- Setelah kalimat ini, lanjutkan dengan judul atau bagian 'Ringkasan Transaksi' dan seterusnya.\n\n";

    $prompt .= "FORMAT OUTPUT:\n";
    $prompt .= "- Tulis dalam HTML sederhana (tanpa <html> atau <body>).\n";
    $prompt .= "- Gunakan <h4>, <p>, <ul><li>, dan <hr> bila perlu.\n";
    $prompt .= "- Buat bagian-bagian seperti: 'Ringkasan Transaksi', 'Kesehatan Pencatatan Pembayaran', 'Pola Per Mode & Metode Bayar', 'Potensi Masalah & Risiko', 'Rekomendasi Tindak Lanjut'.\n";

    // PANGGIL GEMINI
    $ai = $this->_call_gemini($prompt);

    if ( ! $ai['success']) {
        return $this->output
            ->set_content_type('application/json','utf-8')
            ->set_output(json_encode([
                'success' => false,
                'error'   => $ai['error'] ?? 'Gagal memanggil AI untuk analisa transaksi.',
            ]));
    }

    $html = (string)($ai['output'] ?? '');
    if (strpos($html, '<') === false) {
        $html = nl2br(htmlspecialchars($html, ENT_QUOTES, 'UTF-8'));
    }

    $out = [
        'success' => true,
        'title'   => 'Analisa Transaksi AUSI',
        'html'    => $html,
        'filter'  => $f,
        'snapshot'=> $snap,
    ];

    return $this->output
        ->set_content_type('application/json','utf-8')
        ->set_output(json_encode($out));
}

    
}
