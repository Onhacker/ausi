<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin_refund extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('menu');
        if (!user_can_mod('admin_refund')) show_error('Akses refund ditolak.',403);
        $this->load->model('M_admin_refund','refund');
    }

    private function page($view,$data)
    {
        $data['controller'] = get_class($this);
        $data['title'] = 'Refund POS';
        $data['subtitle'] = 'Riwayat Transaksi Cafe';
        $data['content'] = $this->load->view($view,$data,true);
        $this->render($data);
    }

    public function index()
    {
        $rows = $this->db->query("SELECT r.*, p.nomor, e.nomor AS reference_no, e.tanggal, e.metode_bayar,
            (SELECT GROUP_CONCAT(CONCAT(i.qty,' × ',pi.nama) ORDER BY pi.id SEPARATOR ', ')
             FROM pos_refund_item i JOIN pesanan_item_paid pi ON pi.id=i.item_id WHERE i.refund_id=r.id) AS items
            FROM pos_refund r JOIN pesanan_paid p ON p.id=r.paid_id
            JOIN pengeluaran e ON e.id=r.expense_id ORDER BY r.id DESC")->result();
        $this->page('history',['rows'=>$rows]);
    }

    public function cetak($id=0)
    {
        $data = $this->refund->receipt((int)$id);
        if (!$data) show_404();
        load_class('Log', 'core')->activity($this->session, 'refund.cetak', (int)$id);
        $data['paper'] = $this->input->get('paper') === '80' ? 80 : 58;
        $data['store'] = $this->om->web_me();
        $this->load->view('receipt',$data);
    }

    public function invoice($id=0)
    {
        $id = (int)$id;
        $token = $this->session->userdata('refund_token');
        if (!$token) {
            $token = bin2hex(random_bytes(32));
            $this->session->set_userdata('refund_token',$token);
        }
        $input = $this->input->post();
        $quote = $error = null;
        try {
            $data = $this->refund->invoice($id);
            if ($this->input->method() === 'post') {
                if (!hash_equals($token,(string)($input['token'] ?? ''))) show_error('Sesi tidak valid.',403);
                if (($input['confirm'] ?? '') === 'yes') {
                    $rid = $this->refund->record($id,$input,$this->session->userdata('admin_username'));
                    load_class('Log', 'core')->activity($this->session, 'refund.tercatat', (int)$rid);
                    $this->session->set_flashdata('refund_ok',$rid);
                    $this->load->driver('cache',['adapter'=>'file']);
                    $this->cache->save('pengeluaran_ver',time(),365*86400);
                    redirect('admin_refund');
                    return;
                }
                $quote = $this->refund->quote($data,$input);
            }
        } catch (DomainException $e) {
            if (!isset($data)) show_error($e->getMessage(),404);
            $error = $e->getMessage();
        } catch (Throwable $e) {
            log_message('error','Refund POS '.$id.': '.$e->getMessage());
            show_error('Periksa riwayat refund sebelum mencoba kembali.',500);
        }
        $this->page('invoice',$data+compact('token','input','quote','error'));
    }
}
