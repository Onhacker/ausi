<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Pakai kunci pelanggan yang sama saat memberi dan menarik kembali poin.
function pos_loyalty_phone($phone): string
{
    $digits = preg_replace('/\D+/', '', (string)$phone);
    // Samakan format lokal dan internasional, termasuk bila trigger database tidak terpasang.
    if (str_starts_with($digits, '0062')) $digits = substr($digits, 2);
    if (str_starts_with($digits, '6208')) $digits = '62'.substr($digits, 3);
    if (str_starts_with($digits, '8')) return '62'.$digits;
    return str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits;
}

// Sesuai sum_pos(), ongkir 1 pada transaksi tunai menandakan gratis.
function pos_has_free_cash_delivery(object $order): bool
{
    return (int)($order->delivery_fee ?? 0) === 1
        && strtolower(trim((string)($order->paid_method ?? ''))) === 'cash';
}

// Normalisasi salinan untuk tampilan dan refund tanpa mengubah arsip.
function pos_paid_amounts(object $order): object
{
    if (pos_has_free_cash_delivery($order)) {
        $order = clone $order;
        $order->delivery_fee = 0;
        if (isset($order->grand_total)) {
            $order->grand_total = max(0, (int)$order->grand_total - 1);
        }
    }
    return $order;
}
