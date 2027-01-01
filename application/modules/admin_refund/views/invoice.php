<?php $rp = static function($n){ return 'Rp '.number_format($n,0,',','.'); }; ?>
<div class="card mx-auto" style="max-width:850px"><div class="card-body">
<a href="<?= site_url('admin_pos_riwayat') ?>">← Riwayat POS</a>
<h4 class="mt-3"><?= $quote?'Konfirmasi refund':'Refund POS' ?> · <?= html_escape($order->nomor ?: '#'.$order->id) ?></h4>
<p><?= html_escape($order->archived_at.' · '.strtoupper($order->paid_method ?? '')) ?></p>
<div class="alert alert-info">Total bayar <?= $rp($order->grand_total) ?> · Sudah direfund <?= $rp($order->grand_total-$balance) ?> · <b>Sisa <?= $rp($balance) ?></b></div>
<?php if ($error): ?><div class="alert alert-danger"><?= html_escape($error) ?></div><?php endif ?>
<?php if ($balance>0): ?>
<form method="post" action="<?= site_url('admin_refund/invoice/'.$order->id) ?>">
<input type="hidden" name="token" value="<?= html_escape($token) ?>">
<input type="hidden" name="version" value="<?= count($history) ?>">
<?php if ($quote): ?>
<?php foreach ($quote['lines'] as $line): ?>
<p><?= $line['qty'] ?> × <?= html_escape($line['item']->nama) ?></p>
<input type="hidden" name="qty[<?= (int)$line['item']->id ?>]" value="<?= $line['qty'] ?>">
<?php endforeach ?>
<?php foreach (['type'=>$input['type'],'method'=>$quote['method'],'reason'=>$quote['reason'],'amount'=>$quote['amount']] as $key=>$value): ?>
<input type="hidden" name="<?= $key ?>" value="<?= html_escape((string)$value) ?>">
<?php endforeach ?>
<h3><?= $rp($quote['amount']) ?> · <?= strtoupper($quote['method']) ?></h3>
<p><?= html_escape($quote['reason']) ?> · Sisa setelah refund <?= $rp($balance-$quote['amount']) ?></p>
<div class="alert alert-warning">Sistem hanya mencatat refund. Pengembalian dana dilakukan manual. Stok kategori 3 akan ditambah dan poin yang berlaku akan disesuaikan.</div>
<label class="d-block mb-3"><input type="checkbox" name="confirm" value="yes" required> Saya sudah mengembalikan dana kepada pelanggan.</label>
<a class="btn btn-light" href="<?= site_url('admin_refund/invoice/'.$order->id) ?>">Kembali</a>
<button class="btn btn-danger">Catat refund</button>
<?php else: ?>
<label for="refund-type">Jenis refund</label>
<select class="form-control mb-3" name="type" id="refund-type"><option value="partial">Sebagian per item</option><option value="full">Penuh · seluruh sisa</option></select>
<div class="table-responsive"><table class="table"><thead><tr><th>Produk</th><th>Subtotal awal</th><th>Sisa item</th><th>Jumlah refund</th></tr></thead><tbody>
<?php foreach ($items as $it): $left=$it->qty-$it->returned; ?>
<tr><td><?= html_escape($it->nama) ?></td><td><?= $rp($it->subtotal) ?></td><td><?= $left ?> / <?= (int)$it->qty ?></td>
<td><input aria-label="Jumlah <?= html_escape($it->nama) ?>" class="form-control refund-qty" style="width:95px" type="number" name="qty[<?= (int)$it->id ?>]" min="0" max="<?= $left ?>" value="0" required></td></tr>
<?php endforeach ?>
</tbody></table></div>
<p>Diskon dibagi proporsional. Ongkir dan kode unik dikembalikan bersama item terakhir.</p>
<label for="method">Metode pengembalian</label>
<select class="form-control mb-3" id="method" name="method" required><option value="">Pilih metode</option>
<?php foreach (['cash','qris','transfer'] as $payment): ?><option value="<?= $payment ?>" <?= $order->paid_method===$payment?'selected':'' ?>><?= strtoupper($payment) ?></option><?php endforeach ?>
</select>
<label for="reason">Alasan refund</label>
<input class="form-control mb-3" id="reason" name="reason" maxlength="255" required>
<button class="btn btn-primary">Periksa nominal</button>
<script>
document.getElementById('refund-type').addEventListener('change',function(){
  const full=this.value==='full';
  document.querySelectorAll('.refund-qty').forEach(el=>{el.readOnly=full; el.value=full?el.max:0;});
});
</script>
<?php endif ?>
</form>
<?php else: ?><p>Transaksi sudah direfund penuh.</p><?php endif ?>
<a class="d-block mt-3" href="<?= site_url('admin_refund') ?>">Lihat riwayat refund</a>
</div></div>
