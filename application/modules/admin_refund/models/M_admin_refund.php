<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class M_admin_refund extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('pos_amount');
    }

    public function receipt(int $id): ?array
    {
        // Batasi akumulasi sampai versi ini agar cetak ulang tetap sama.
        $row = $this->db->query('SELECT r.*, p.nomor, p.grand_total, p.delivery_fee, p.paid_method, e.nomor AS reference_no,
            e.tanggal, e.metode_bayar, (SELECT SUM(prev.amount) FROM pos_refund prev
            WHERE prev.paid_id=r.paid_id AND prev.version_no<=r.version_no) AS cumulative
            FROM pos_refund r JOIN pesanan_paid p ON p.id=r.paid_id
            JOIN pengeluaran e ON e.id=r.expense_id WHERE r.id=?',[$id])->row();
        if (!$row) return null;
        $row = pos_paid_amounts($row);
        $items = $this->db->query('SELECT i.qty, p.nama FROM pos_refund_item i
            JOIN pesanan_item_paid p ON p.id=i.item_id WHERE i.refund_id=? ORDER BY i.item_id',[$id])->result();
        return compact('row','items');
    }

    public function invoice(int $id, bool $lock = false): array
    {
        $order = $this->db->query('SELECT p.*, s.status AS source_status FROM pesanan_paid p LEFT JOIN pesanan s ON s.id=p.src_id WHERE p.id=?'.($lock ? ' FOR UPDATE' : ''), [$id])->row();
        $freeCashDelivery = $order && pos_has_free_cash_delivery($order);
        if ($order) $order = pos_paid_amounts($order);
        if (!$order || $order->status !== 'paid' || $order->grand_total <= 0) {
            throw new DomainException('Transaksi lunas tidak ditemukan.');
        }
        if ($order->source_status !== null && $order->source_status !== 'paid') {
            throw new DomainException('Status pesanan berbeda dari arsip lunas. Periksa transaksi sebelum refund.');
        }
        $history = $this->db->get_where('pos_refund', ['paid_id'=>$id])->result();
        $items = $this->db->query('SELECT i.*, COALESCE((SELECT SUM(r.qty) FROM pos_refund_item r WHERE r.item_id=i.id),0) returned
            FROM pesanan_item_paid i WHERE i.pesanan_paid_id=? ORDER BY i.id', [$id])->result();
        if (!$items) throw new DomainException('Detail item arsip tidak tersedia. Periksa invoice sebelum refund.');
        $balance = $order->grand_total - array_sum(array_column($history,'amount'));
        return compact('order','items','history','balance','freeCashDelivery');
    }

    public function quote(array $invoice, array $input): array
    {
        ['order'=>$o,'items'=>$items,'balance'=>$balance,'history'=>$history] = $invoice;
        if ($balance <= 0 || (string)count($history) !== ($input['version'] ?? null)) {
            throw new DomainException('Data refund berubah. Buka ulang invoice untuk memeriksa saldo.');
        }
        $type = $input['type'] ?? '';
        $method = $input['method'] ?? '';
        $reason = is_string($input['reason'] ?? null) ? trim($input['reason']) : '';
        if (!in_array($type,['full','partial'],true) || !in_array($method,['cash','transfer','qris'],true)
            || !$reason || mb_strlen($reason)>255 || !is_array($input['qty'] ?? [])) {
            throw new DomainException('Periksa jenis, metode dan alasan refund.');
        }
        $requested = $input['qty'] ?? [];
        $lines = [];
        $gross = array_sum(array_column($items,'subtotal'));
        $before = $after = $remaining = 0;
        foreach ($items as $item) {
            $left = $item->qty - $item->returned;
            $raw = $requested[$item->id] ?? '0';
            unset($requested[$item->id]);
            if ($item->qty <= 0 || $left < 0 || $item->subtotal < 0 || !is_string($raw) || !ctype_digit($raw)) {
                throw new DomainException('Data item tidak valid.');
            }
            $qty = $type === 'full' ? $left : (int)$raw;
            if ($qty > $left) throw new DomainException('Jumlah melebihi sisa item.');
            $remaining += $left - $qty;
            $before += intdiv($item->subtotal * $item->returned, $item->qty);
            $after += intdiv($item->subtotal * ($item->returned + $qty), $item->qty);
            if ($qty) $lines[] = ['item'=>$item,'qty'=>$qty];
        }
        if ($requested || !$lines || $gross <= 0) throw new DomainException('Pilih minimal satu item yang tersedia.');
        // Alokasi diskon kumulatif agar pembulatan tidak berulang. Biaya lain kembali di akhir.
        $net = max(0,min($gross, $o->grand_total - $o->delivery_fee - $o->kode_unik));
        $full = $remaining === 0;
        $amount = $full ? $balance : intdiv($after*$net,$gross) - intdiv($before*$net,$gross);
        if ($amount <= 0 || (!$full && $amount >= $balance)) throw new DomainException('Nominal tidak valid. Periksa item atau pilih refund penuh.');
        $points = intdiv((int)$o->total,1000) + max(0,(int)$o->kode_unik);
        $earned = function($returned) use ($o,$gross,$points) {
            return $returned === $gross ? 0 : $points - intdiv($o->total,1000)
                + intdiv(intdiv($o->total*($gross-$returned),$gross),1000);
        };
        $deduct = $earned($before) - $earned($after);
        return compact('lines','amount','method','reason','full','deduct');
    }

    private function adjustPoints($o, array $q, bool $freeCashDelivery): int
    {
        $rawPhone = trim((string)($o->customer_phone ?? ''));
        $phone = pos_loyalty_phone($rawPhone);
        if ($phone === '' || !$o->paid_at) return 0;
        // Dahulukan nomor saat kredit poin, dengan cadangan nomor asli untuk data lama.
        $v = $this->db->query('SELECT * FROM voucher_cafe WHERE customer_phone IN (?,?)
            AND first_paid_at<=? AND expired_at>? ORDER BY (customer_phone=?) DESC LIMIT 1 FOR UPDATE',
            [$phone,$rawPhone,$o->paid_at,$o->paid_at,$phone])->row();
        if (!$v) return 0;
        $removed = min((int)$v->points,$q['deduct']);
        $remaining = max(0,$v->total_rupiah-$q['amount']);
        // Kredit lama bisa menyertakan Rp1 penanda gratis ongkir. Jangan sentuh transaksi lain.
        if ($freeCashDelivery && $q['full'] && (int)$v->transaksi_count === 1 && $remaining === 1) {
            $remaining = 0;
        }
        $this->db->where('id',$v->id)->update('voucher_cafe',[
            'points'=>$v->points-$removed,
            'total_rupiah'=>$remaining,
            'transaksi_count'=>max(0,$v->transaksi_count-(int)$q['full']),
            'updated_at'=>date('Y-m-d H:i:s')
        ]);
        return $removed;
    }

    public function record(int $id, array $input, string $actor): int
    {
        $db = $this->db;
        $debug = $db->db_debug;
        $db->db_debug = false;
        try {
            if (!$db->trans_begin()) throw new RuntimeException('Transaction unavailable');
            $invoice = $this->invoice($id,true);
            $q = $this->quote($invoice,$input);
            if ((string)$q['amount'] !== ($input['amount'] ?? null)) throw new DomainException('Periksa kembali nominal refund.');
            $o = $invoice['order'];
            $version = count($invoice['history'])+1;
            $now = date('Y-m-d H:i:s');
            $db->insert('pengeluaran',[
                'nomor'=>"RF-$id-$version",'tanggal'=>$now,'kategori'=>'Refund',
                'keterangan'=>"POS #$o->nomor · ".$q['reason'],'jumlah'=>$q['amount'],
                'metode_bayar'=>$q['method'],'created_by'=>$actor,'created_at'=>$now
            ]);
            $expense = $db->insert_id();
            $db->insert('pos_refund',[
                'paid_id'=>$id,'expense_id'=>$expense,'version_no'=>$version,
                'status'=>$q['full']?'refunded':'partial_refunded','amount'=>$q['amount'],
                'reason'=>$q['reason'],'operator_name'=>$actor,'points_removed'=>$this->adjustPoints($o,$q,$invoice['freeCashDelivery'])
            ]);
            $refund = $db->insert_id();
            foreach ($q['lines'] as $line) {
                $item = $line['item'];
                $qty = $line['qty'];
                $db->insert('pos_refund_item',['refund_id'=>$refund,'item_id'=>$item->id,'qty'=>$qty]);
                $db->query('UPDATE produk SET stok=stok+? WHERE id=? AND kategori_id=3',[$qty,$item->produk_id]);
            }
            if (!$db->trans_status() || !$db->trans_commit()) throw new RuntimeException('Refund failed');
            return $refund;
        } catch (Throwable $e) {
            $db->trans_rollback();
            throw $e;
        } finally {
            $db->db_debug = $debug;
        }
    }
}
