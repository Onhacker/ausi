<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Sesuai sum_pos(), ongkir 1 pada transaksi tunai menandakan gratis.
// Normalisasi salinan untuk tampilan dan refund tanpa mengubah arsip.
function pos_paid_amounts(object $order): object
{
    if ((int)$order->delivery_fee === 1 && strtolower(trim((string)$order->paid_method)) === 'cash') {
        $order = clone $order;
        $order->delivery_fee = 0;
        $order->grand_total = (int)$order->grand_total - 1;
    }
    return $order;
}
