<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH.'helpers/transaksi_sesi_helper.php';

class Admin_ps extends Admin_Controller {

    use TransaksiSesi;

    private const LAYANAN = 'ps';
    private const MAKS_SESI = 24;

    public function __construct(){
        parent::__construct();
        $this->load->model('M_admin_ps','dm');
        cek_session_akses(get_class($this), $this->session->userdata('admin_session'));
    }

    public function index(){
        $data["controller"] = get_class($this);
        $data["title"]      = "Transaksi Sewa PlayStation";
        $data["subtitle"]   = $this->om->engine_nama_menu(get_class($this));
        $data["content"]    = $this->load->view($data["controller"]."_view",$data,true);
        $this->render($data);
    }

    /** ===== Helpers ===== */
    private function _get_setting(){
        $row = $this->db->get_where('ps_setting', ['id'=>1])->row();
        if(!$row){
            // default kalau belum ada record
            return (object)[
                'harga_satuan'        => 15000, // default PS
                'durasi_unit'         => 60,    // 60 menit per sesi
                'free_main_threshold' => 10,
            ];
        }
        if (!isset($row->free_main_threshold)) {
            $row->free_main_threshold = 10;
        }
        return $row;
    }

    private function _rupiah($n){ return 'Rp '.number_format((int)$n,0,',','.'); }

    private function _normalize_hp($hp){
        $hp = preg_replace('/\D+/', '', (string)$hp);
        return $hp === '' ? null : $hp;
    }

    /** ===== Pengaturan (Master) ===== */
    public function get_setting(){
        $s = $this->_get_setting();
        $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                "success"=>true,
                "data"=>[
                    "harga_satuan"        => (int)$s->harga_satuan,
                    "durasi_unit"         => (int)$s->durasi_unit,
                    "free_main_threshold" => (int)$s->free_main_threshold,
                ]
            ]));
    }

    public function save_setting(){
    $data    = $this->input->post(NULL, TRUE);
    $harga   = (int)($data['harga_satuan'] ?? 0);
    $durasi  = (int)($data['durasi_unit'] ?? 0);
    $freeMain= (int)($data['free_main_threshold'] ?? 0);

    // NOTE:
    // - harga_satuan  : boleh 0 ke atas (tapi biasanya > 0)
    // - durasi_unit   : wajib > 0
    // - freeMain      : boleh 0 (0 = TIDAK menggunakan voucher)
        if ($harga < 0 || $durasi <= 0 || $freeMain < 0) {
            echo json_encode([
                "success"=>false,
                "title"  =>"Gagal",
                "pesan"  =>"Input tidak valid. Durasi harus > 0 dan jumlah main FREE minimal 0."
            ]);
            return;
        }

        $row = $this->db->get_where('ps_setting',['id'=>1])->row();
        $dataUpdate = [
            'harga_satuan'        => $harga,
            'durasi_unit'         => $durasi,
            'free_main_threshold' => $freeMain,
        ];

        $ok  = $row
            ? $this->db->update('ps_setting',$dataUpdate,['id'=>1])
            : $this->db->insert('ps_setting',array_merge(['id'=>1],$dataUpdate));

        echo json_encode(
            $ok
            ? ["success"=>true,"title"=>"Berhasil","pesan"=>"Pengaturan tersimpan"]
            : ["success"=>false,"title"=>"Gagal","pesan"=>"Gagal menyimpan pengaturan"]
        );
    }


    /** ===== DataTables server-side ===== */
    public function get_data(){
        $list = $this->dm->get_data();
        $data = [];

        // cek role admin dari session
        $isAdmin = ($this->session->userdata('admin_username') === 'admin');

        foreach ($list as $r) {
            $label = ($r->status==='selesai'?'Lunas':($r->status==='batal'?'Batal':'Belum Bayar'));
            $badge = ($r->status==='selesai'?'success':($r->status==='batal'?'danger':'warning'));

            $btnEdit  = '<button type="button" class="btn btn-sm btn-warning" onclick="edit('.(int)$r->id_transaksi.')"><i class="fe-edit"></i></button>';
            $btnBayar = ($r->status==='baru')
                ? ' <button type="button" class="btn btn-sm btn-success ms-1" onclick="bayar('.(int)$r->id_transaksi.')"><i class="fe-check-circle"></i></button>'
                : '';
            $btnBatal = ($r->status==='baru')
                ? ' <button type="button" class="btn btn-sm btn-danger ms-1" onclick="batal('.(int)$r->id_transaksi.')"><i class="fe-x-circle"></i></button>'
                : '';

            $btnHapus = $isAdmin
                ? ' <button type="button" class="btn btn-sm btn-outline-danger ms-1" onclick="hapus('.(int)$r->id_transaksi.')"><i class="fe-trash-2"></i></button>'
                : '';

            // TANGGAL dari created_at
            $tgl_raw = isset($r->created_at) ? (string)$r->created_at : '';
            $tgl_fmt = ($tgl_raw !== '' ? date('d-m-Y H:i', strtotime($tgl_raw)) : '-');

            $hpRaw   = isset($r->no_hp) ? (string)$r->no_hp : '';
            $hpShow  = $hpRaw !== '' ? $hpRaw : '-';
            // RANGE MULAI - SELESAI
            $mulai_raw   = isset($r->mulai)   ? (string)$r->mulai   : '';
            $selesai_raw = isset($r->selesai) ? (string)$r->selesai : '';

            $mulai_fmt   = ($mulai_raw   !== '' ? date('d-m-Y H:i', strtotime($mulai_raw))   : '-');
            $selesai_fmt = ($selesai_raw !== '' ? date('d-m-Y H:i', strtotime($selesai_raw)) : '-');

            $rentang_waktu = ($mulai_fmt === '-' && $selesai_fmt === '-')
                ? '-'
                : $mulai_fmt.' sampai '.$selesai_fmt;

            $row = [
                'cek'      => '<div class="checkbox checkbox-primary checkbox-single"><input type="checkbox" class="data-check" value="'.(int)$r->id_transaksi.'"><label></label></div>',
                'no'       => '',
                'nama'     => htmlspecialchars($r->nama, ENT_QUOTES, 'UTF-8'),
                'no_hp'    => htmlspecialchars($hpShow, ENT_QUOTES, 'UTF-8'),
                'tanggal'  => htmlspecialchars($tgl_fmt, ENT_QUOTES, 'UTF-8'),
                'mulai_selesai' => htmlspecialchars($rentang_waktu, ENT_QUOTES, 'UTF-8'),

                'durasi'   => (int)$r->durasi_menit.' menit',
                'sesi'     => (int)$r->sesi.'x',
                'total'    => $this->_rupiah($r->total_harga),
                'status'   => '<span class="badge badge-'.$badge.'">'.$label.'</span>',
                'aksi'     => $btnEdit.$btnBayar.$btnBatal, // btnHapus pakai bulk
            ];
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

    /** Ambil satu baris */
    public function get_one($id){
        $id  = (int)$id;
        $row = $this->db->get_where('ps_transaksi',['id_transaksi'=>$id])->row();
        if(!$row){
            echo json_encode(["success"=>false,"title"=>"Gagal","pesan"=>"Data tidak ditemukan"]); return;
        }
        echo json_encode(["success"=>true,"data"=>$row]);
    }

    public function set_batal(){
        $this->ubahStatusSesi('batal');
    }

    public function add(){
        $this->simpanSesi(false);
    }

    public function update(){
        $this->simpanSesi(true);
    }

    public function set_lunas(){
        $this->ubahStatusSesi('selesai');
    }

    /** Delete bulk */
    public function hapus_data()
    {
        // Hanya admin yang boleh menghapus
        $user = strtolower(trim((string)$this->session->userdata('admin_username')));
        if ($user !== 'admin') {
            $this->output->set_status_header(403);
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    "success" => false,
                    "title"   => "Ditolak",
                    "pesan"   => "Hanya admin yang boleh menghapus data."
                ]));
        }

        $ids = $this->input->post('id');

        // izinkan single value maupun array
        if (!is_array($ids)) {
            $ids = $ids !== null ? [$ids] : [];
        }

        // Sanitasi ke integer > 0
        $ids = array_values(array_filter(array_map('intval', $ids), function($v){
            return $v > 0;
        }));

        if (empty($ids)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    "success"=>false,
                    "title"  =>"Gagal",
                    "pesan"  =>"ID tidak valid atau tidak ada data dipilih."
                ]));
        }

        $res = $this->hapusSesi($ids);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($res));
    }

}
