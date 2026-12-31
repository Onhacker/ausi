<?php defined('BASEPATH') OR exit('No direct script access allowed');
$this->load->view('header_pdf');
$esc = static function($s){ return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8'); };
?>
<p>Periode berdasarkan waktu pengembalian dana. Metode pengembalian <?= $f['metode']==='all'?'semua':$esc(strtoupper($f['metode'])) ?>.</p>
<table width="100%" cellpadding="6" border="1">
<tr style="background-color:#e9f4f3">
<td>Transaksi refund<br><b><?= count($rows) ?></b></td>
<td>Melalui POS<br><b><?= $idr($total-$manual) ?></b></td>
<td>Dicatat manual<br><b><?= $idr($manual) ?></b></td>
<td>Total refund<br><b><?= $idr($total) ?></b></td>
</tr></table>
<p>Seluruh refund di bawah ini sudah termasuk dalam pengeluaran. Laba hanya dikurangi satu kali melalui pengeluaran.</p>
<table width="100%" border="1" cellspacing="0" cellpadding="4">
<thead><tr style="background-color:#214658;color:#ffffff;font-weight:bold">
<th width="13%">Waktu refund</th><th width="18%">Referensi / Invoice</th><th width="13%">Jenis</th><th width="10%">Metode</th><th width="12%">Petugas</th><th width="20%">Alasan atau keterangan</th><th width="14%" align="right">Nominal</th>
</tr></thead>
<tbody>
<?php foreach ($rows as $r):
    $type = !$r->refund_id ? 'Manual' : ($r->status==='partial_refunded' ? 'Sebagian' : ($r->version_no>1 ? 'Seluruh sisa' : 'Penuh'));
?>
<tr>
<td width="13%"><?= date('d/m/Y H:i',strtotime($r->tanggal)) ?></td>
<td width="18%"><?= $esc($r->nomor) ?><?php if ($r->refund_id): ?><br><?= $esc($r->invoice ?: '#'.$r->paid_id) ?><?php endif ?></td>
<td width="13%"><?= $type ?></td>
<td width="10%"><?= $esc(strtoupper($r->metode_bayar)) ?></td>
<td width="12%"><?= $esc($r->created_by) ?></td>
<td width="20%"><?= $esc($r->reason ?? $r->keterangan) ?></td>
<td width="14%" align="right"><?= $idr($r->jumlah) ?></td>
</tr>
<?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="7" align="center">Tidak ada refund untuk filter ini.</td></tr><?php endif ?>
<tr style="background-color:#e9f4f3;font-weight:bold"><td colspan="6" width="86%">Total refund</td><td width="14%" align="right"><?= $idr($total) ?></td></tr>
</tbody></table>
