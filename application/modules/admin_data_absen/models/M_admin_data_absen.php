<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class M_admin_data_absen extends CI_Model {

    private $table = 'absensi_karyawan a';
    private $tblKaryawan = 'karyawan k';

    private $column_order = array(
        null,
        'a.tanggal',
        'k.nama',
        'a.jam_masuk',
        'a.jam_pulang',
        null,
        'a.status_absensi',
        null,
        null
    );

    private $column_search = array('k.nama','k.kode_karyawan','k.jabatan','k.no_hp','a.status_absensi','a.status_masuk','a.status_pulang','a.keterangan');
    private $order = array('a.tanggal'=>'DESC','a.id_absensi'=>'DESC');

    private $filters = array(
        'date_from' => '',
        'date_to'   => '',
        'status'    => 'all',
        'karyawan'  => 'all',
        'q'         => '',
    );

    public function __construct(){ parent::__construct(); }

    public function set_filters($filters = array()){
        $this->filters = array_merge($this->filters, is_array($filters) ? $filters : array());
    }

    private function _base_q(){
        $this->db->from($this->table);
        $this->db->join($this->tblKaryawan, 'k.id = a.id_karyawan', 'left');
        $this->db->select('a.*, k.kode_karyawan, k.nama, k.jabatan, k.no_hp, k.status AS status_karyawan');

        $f = $this->filters;
        if (!empty($f['date_from'])) $this->db->where('a.tanggal >=', $f['date_from']);
        if (!empty($f['date_to']))   $this->db->where('a.tanggal <=', $f['date_to']);
        if (!empty($f['karyawan']) && $f['karyawan'] !== 'all') $this->db->where('a.id_karyawan', (int)$f['karyawan']);

        $status = isset($f['status']) ? $f['status'] : 'all';
        if ($status !== 'all') {
            if ($status === 'lengkap') {
                $this->db->where('a.jam_masuk IS NOT NULL', null, false);
                $this->db->where('a.jam_pulang IS NOT NULL', null, false);
            } elseif ($status === 'belum_checkout') {
                $this->db->where('a.jam_masuk IS NOT NULL', null, false);
                $this->db->where('a.jam_pulang IS NULL', null, false);
            } elseif ($status === 'terlambat') {
                $this->db->where('a.status_masuk', 'terlambat');
            } elseif ($status === 'pulang_cepat') {
                $this->db->where('a.status_pulang', 'pulang_cepat');
            } else {
                $this->db->where('a.status_absensi', $status);
            }
        }
    }

    private function _search($search = ''){
        $search = trim((string)$search);
        if ($search === '') return;
        $this->db->group_start();
        foreach ($this->column_search as $i => $col) {
            if ($i === 0) $this->db->like($col, $search);
            else $this->db->or_like($col, $search);
        }
        $this->db->group_end();
    }

    private function _build_q(){
        $this->_base_q();

        $search = '';
        if (isset($_POST['search']['value'])) $search = trim((string)$_POST['search']['value']);
        if ($search === '' && !empty($this->filters['q'])) $search = $this->filters['q'];
        $this->_search($search);

        if (isset($_POST['order'])) {
            $idx = (int)$_POST['order'][0]['column'];
            $dir = $_POST['order'][0]['dir'] === 'desc' ? 'DESC' : 'ASC';
            $col = isset($this->column_order[$idx]) ? $this->column_order[$idx] : null;
            if ($col) $this->db->order_by($col, $dir);
        } else {
            foreach ($this->order as $col => $dir) $this->db->order_by($col, $dir);
        }
    }

    public function get_data(){
        $this->_build_q();
        $start  = isset($_POST['start']) ? (int)$_POST['start'] : 0;
        $length = isset($_POST['length']) ? (int)$_POST['length'] : 10;
        if ($length > 0) $this->db->limit($length, $start);
        return $this->db->get()->result();
    }

    public function count_filtered(){
        $this->_build_q();
        return $this->db->count_all_results();
    }

    public function count_all(){
        $this->_base_q();
        return $this->db->count_all_results();
    }

    public function get_row($id){
        return $this->db
            ->select('a.*, k.kode_karyawan, k.nama, k.jabatan, k.no_hp, k.status AS status_karyawan')
            ->from('absensi_karyawan a')
            ->join('karyawan k', 'k.id = a.id_karyawan', 'left')
            ->where('a.id_absensi', (int)$id)
            ->limit(1)
            ->get()
            ->row();
    }

    public function get_all_for_print($search = ''){
        $this->_base_q();
        if ($search !== '') $this->_search($search);
        $this->db->order_by('a.tanggal', 'DESC');
        $this->db->order_by('k.nama', 'ASC');
        $this->db->order_by('a.id_absensi', 'DESC');
        return $this->db->get()->result();
    }

    public function get_karyawan_options(){
        return $this->db
            ->select('id, kode_karyawan, nama, jabatan')
            ->from('karyawan')
            ->order_by('nama', 'ASC')
            ->get()
            ->result();
    }
}
