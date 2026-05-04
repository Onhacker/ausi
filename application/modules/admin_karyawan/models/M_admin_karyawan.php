<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class M_admin_karyawan extends CI_Model {

    private $table         = 'karyawan k';
    private $column_order  = [null, null, 'k.nama', 'k.kode_karyawan', 'k.jabatan', 'k.no_hp', 'k.status', null, null];
    private $column_search = ['k.nama', 'k.kode_karyawan', 'k.jabatan', 'k.no_hp', 'k.status'];
    private $order         = ['k.id' => 'DESC'];

    public function __construct(){
        parent::__construct();
    }

    private function _base_q(){
        $this->db->from($this->table);
    }

    private function _build_q(){
        $this->_base_q();

        $search = isset($_POST['search']['value']) ? trim($_POST['search']['value']) : '';
        if ($search !== '') {
            $this->db->group_start();
            foreach ($this->column_search as $i => $col) {
                if ($i === 0) $this->db->like($col, $search);
                else          $this->db->or_like($col, $search);
            }
            $this->db->group_end();
        }

        if (isset($_POST['order'])) {
            $idx = (int)$_POST['order'][0]['column'];
            $dir = $_POST['order'][0]['dir'] === 'desc' ? 'DESC' : 'ASC';
            $col = isset($this->column_order[$idx]) ? $this->column_order[$idx] : key($this->order);
            if ($col) $this->db->order_by($col, $dir);
        } else {
            foreach ($this->order as $col => $dir) {
                $this->db->order_by($col, $dir);
            }
        }
    }

    public function get_data(){
        $this->_build_q();
        if (isset($_POST['length']) && $_POST['length'] != -1) {
            $this->db->limit((int)$_POST['length'], (int)$_POST['start']);
        }
        return $this->db->get()->result();
    }

    public function count_filtered(){
        $this->_build_q();
        return $this->db->get()->num_rows();
    }

    public function count_all(){
        $this->_base_q();
        return $this->db->count_all_results();
    }

    /**
     * Generate kode karyawan otomatis: AUSI-0001, AUSI-0002, dst.
     */
    public function generate_unique_kode($ignore_id = null){
        for ($i = 1; $i <= 99999; $i++) {
            $kode = 'AUSI-' . str_pad((string)$i, 4, '0', STR_PAD_LEFT);
            $this->db->from('karyawan')->where('kode_karyawan', $kode);
            if ($ignore_id) $this->db->where('id !=', (int)$ignore_id);
            if ((int)$this->db->count_all_results() === 0) return $kode;
        }

        // fallback random jika data sudah sangat banyak
        do {
            $kode = 'AUSI-' . strtoupper(substr(md5(uniqid('', true)), 0, 8));
            $this->db->from('karyawan')->where('kode_karyawan', $kode);
            if ($ignore_id) $this->db->where('id !=', (int)$ignore_id);
        } while ((int)$this->db->count_all_results() > 0);

        return $kode;
    }
}
