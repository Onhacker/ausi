<div class="card"><div class="card-body">
<?php if ($rid=$this->session->flashdata('refund_ok')): ?>
<div class="alert alert-success">Refund #<?= (int)$rid ?> berhasil dicatat.
<a class="btn btn-sm btn-success ml-2" target="_blank" rel="noopener" href="<?= site_url('admin_refund/cetak/'.(int)$rid) ?>">Cetak bukti</a></div>
<?php endif ?>
<div class="d-flex justify-content-between align-items-center mb-3">
<h4>Riwayat Refund POS</h4>
<a class="btn btn-primary" href="<?= site_url('admin_pos_riwayat') ?>">Pilih transaksi lunas</a>
</div>
<div class="table-responsive">
<table id="refund-list" class="table table-striped w-100">
<thead><tr><th>Waktu</th><th>Invoice</th><th>Item dan alasan</th><th>Metode</th><th>Refund</th><th>Status setelah refund</th><th>Poin dikurangi</th><th>Petugas</th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr><td><?= html_escape($r->tanggal) ?><br><?= html_escape($r->reference_no) ?><br>
<a class="btn btn-sm btn-outline-primary mt-1" target="_blank" rel="noopener" href="<?= site_url('admin_refund/cetak/'.$r->id) ?>">Cetak bukti</a></td>
<td><a href="<?= site_url('admin_refund/invoice/'.$r->paid_id) ?>"><?= html_escape($r->nomor ?: '#'.$r->paid_id) ?></a></td>
<td><?= html_escape($r->items) ?><br><small><?= html_escape($r->reason) ?></small></td>
<td><?= html_escape(strtoupper($r->metode_bayar)) ?></td>
<td data-order="<?= (int)$r->amount ?>">Rp <?= number_format($r->amount,0,',','.') ?></td>
<td><?= $r->status==='refunded'?'Penuh':'Sebagian' ?></td>
<td><?= (int)$r->points_removed ?></td><td><?= html_escape($r->operator_name) ?></td></tr>
<?php endforeach ?>
</tbody></table></div></div></div>
<script>$(function(){ $('#refund-list').DataTable({order:[],language:{search:'Cari',emptyTable:'Belum ada refund POS'}}); });</script>
