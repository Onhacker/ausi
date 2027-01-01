<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$cols = $paper === 80 ? 48 : 32;
$lines = [];
$line = static function($text, $center=false) use (&$lines,$cols) {
    // Hindari karakter kontrol printer dari masukan pengguna.
    $text = trim(preg_replace('/[[:cntrl:]]+/u',' ',(string)$text));
    while ($text !== '') {
        $part = mb_strimwidth($text,0,$cols,'','UTF-8');
        if ($part !== $text && mb_strrpos($part,' ') > 0) {
            $part = mb_substr($part,0,mb_strrpos($part,' '));
        }
        $lines[] = ($center ? str_repeat(' ',intdiv($cols-mb_strwidth($part),2)) : '').$part;
        $text = ltrim(mb_substr($text,mb_strlen($part)));
    }
};
$money = static function($label,$amount) use (&$lines,$cols) {
    $value = 'Rp '.number_format($amount,0,',','.');
    $lines[] = $label.str_repeat(' ',max(1,$cols-strlen($value)-strlen($label))).$value;
};
$rule = str_repeat('-',$cols);
$line($store->nama_website ?? 'AUSI',true);
$line($store->alamat ?? '',true);
$line($store->no_telp ?? '',true);
$lines[] = $rule;
$line('BUKTI REFUND POS',true);
$line($row->status !== 'refunded' ? 'Sebagian' : ($row->version_no > 1 ? 'Refund seluruh sisa' : 'Penuh'),true);
$lines[] = $rule;
$line('Ref     : '.$row->reference_no);
$line('Invoice : '.($row->nomor ?: '#'.$row->paid_id));
$line('Waktu   : '.$row->tanggal);
$line('Petugas : '.$row->operator_name);
$line('Metode  : '.strtoupper($row->metode_bayar));
$lines[] = $rule;
foreach ($items as $item) $line($item->qty.' x '.$item->nama);
$lines[] = $rule;
$money('REFUND INI',$row->amount);
$lines[] = $rule;
$money('Bayar awal',$row->grand_total);
$money('Total refund',$row->cumulative);
$money('Sisa bersih',$row->grand_total-$row->cumulative);
$line('Alasan: '.$row->reason);
$lines[] = $rule;
$line('Simpan bukti pengembalian dana',true);
$body = implode("\n",$lines);
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Refund <?= html_escape($row->reference_no) ?></title>
<style>
body{margin:0;background:#edf1f5;color:#111}
nav{display:flex;flex-wrap:wrap;justify-content:center;gap:8px;padding:16px}
a,button{font:600 14px sans-serif;color:#174967;background:white;border:1px solid #aec4cf;border-radius:6px;padding:10px;text-decoration:none;cursor:pointer}
button{background:#174967;color:white}
pre{margin:0 auto;background:#fff;padding:4mm;width:<?= $paper-8 ?>mm;font:<?= $paper===80?'6.9':'7.1' ?>pt/1.4 'Courier New',monospace;white-space:pre-wrap;overflow-wrap:anywhere}
@page{margin:0}
@media print{nav{display:none}body{background:white}pre{margin:0;padding:2mm 0 4mm 3mm}}
</style>
</head>
<body>
<nav>
<a href="?paper=<?= $paper===80?58:80 ?>">Ganti ke <?= $paper===80?58:80 ?> mm</a>
<button onclick="window.print()">Cetak <?= $paper ?> mm</button>
<a href="intent:<?= rawurlencode("\x1b@".$body."\n\n\n\n\x1dV\x42\x07") ?>#Intent;scheme=rawbt;package=ru.a402d.rawbtprinter;end;">RawBT</a>
</nav>
<?php // Pertahankan spasi dan baris struk saat MY_Output memadatkan HTML. ?>
<pre><?= strtr(html_escape($body), [" " => '&#32;', "\n" => '&#10;']) ?></pre>
</body>
</html>
