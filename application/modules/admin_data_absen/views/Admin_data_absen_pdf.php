<?php
$logo_file = FCPATH.'assets/images/logo_admin.png';
$web = null;
if (isset($this->om) && method_exists($this->om, 'web_me')) $web = $this->om->web_me();
$nama_web = $web && !empty($web->nama_website) ? $web->nama_website : 'AUSI';
$alamat   = $web && !empty($web->alamat) ? $web->alamat : '-';
$telp     = $web && !empty($web->no_telp) ? $web->no_telp : '-';
$detail_mode = isset($detail_mode) && $detail_mode;
?>
<table>
  <tr>
    <td align="center" width="18%">
      <?php if (file_exists($logo_file)): ?>
        <img style="width:35px" src="<?= $logo_file ?>" alt="Logo">
      <?php endif; ?>
    </td>
    <td align="center" width="82%">
      <strong><?= strtoupper(htmlspecialchars($nama_web, ENT_QUOTES, 'UTF-8')) ?></strong>
      <div style="font-size:9px">Alamat: <?= htmlspecialchars($alamat, ENT_QUOTES, 'UTF-8') ?><br>Telp: <?= htmlspecialchars($telp, ENT_QUOTES, 'UTF-8') ?></div>
    </td>
  </tr>
</table>
<hr>

<?php if ($detail_mode): ?>
  <h3 style="margin:0;text-align:center"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h3>
  <div style="font-size:10px;text-align:center;margin-bottom:6px">
    <?= htmlspecialchars($row->nama ?: '-', ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($row->kode_karyawan ?: '-', ENT_QUOTES, 'UTF-8') ?>
  </div>

  <table border="1" cellspacing="0" cellpadding="5" width="100%">
    <tr><th width="25%">Tanggal</th><td width="75%"><?= htmlspecialchars($tgl_indo($row->tanggal, false), ENT_QUOTES, 'UTF-8') ?></td></tr>
    <tr><th>Kode Karyawan</th><td><?= htmlspecialchars($row->kode_karyawan ?: '-', ENT_QUOTES, 'UTF-8') ?></td></tr>
    <tr><th>Nama</th><td><?= htmlspecialchars($row->nama ?: '-', ENT_QUOTES, 'UTF-8') ?></td></tr>
    <tr><th>Jabatan</th><td><?= htmlspecialchars($row->jabatan ?: '-', ENT_QUOTES, 'UTF-8') ?></td></tr>
    <tr><th>No HP</th><td><?= htmlspecialchars($row->no_hp ?: '-', ENT_QUOTES, 'UTF-8') ?></td></tr>
    <tr><th>Jam Masuk</th><td><?= htmlspecialchars($row->jam_masuk ? substr($row->jam_masuk,0,5) : '-', ENT_QUOTES, 'UTF-8') ?> <?= $row->status_masuk ? '('.htmlspecialchars($row->status_masuk, ENT_QUOTES, 'UTF-8').')' : '' ?></td></tr>
    <tr><th>Jam Pulang</th><td><?= htmlspecialchars($row->jam_pulang ? substr($row->jam_pulang,0,5) : '-', ENT_QUOTES, 'UTF-8') ?> <?= $row->status_pulang ? '('.htmlspecialchars($row->status_pulang, ENT_QUOTES, 'UTF-8').')' : '' ?></td></tr>
    <tr><th>Durasi</th><td><?= htmlspecialchars($durasi($row->jam_masuk, $row->jam_pulang), ENT_QUOTES, 'UTF-8') ?></td></tr>
    <tr><th>Status</th><td><?= htmlspecialchars($status_text($row), ENT_QUOTES, 'UTF-8') ?></td></tr>
    <tr><th>Keterangan</th><td><?= nl2br(htmlspecialchars($row->keterangan ?: '-', ENT_QUOTES, 'UTF-8')) ?></td></tr>
  </table>

  <br>
  <table border="0" cellspacing="0" cellpadding="4" width="100%">
    <tr>
      <td width="50%" align="center"><b>Foto Masuk</b></td>
      <td width="50%" align="center"><b>Foto Pulang</b></td>
    </tr>
    <tr>
      <td width="50%" align="center">
        <?php $fm = $foto_url($row->foto_masuk); ?>
        <?php if ($fm): ?><img src="<?= $fm ?>" style="max-height:180px;max-width:260px;border:1px solid #ddd"><?php else: ?>-<?php endif; ?>
      </td>
      <td width="50%" align="center">
        <?php $fp = $foto_url($row->foto_pulang); ?>
        <?php if ($fp): ?><img src="<?= $fp ?>" style="max-height:180px;max-width:260px;border:1px solid #ddd"><?php else: ?>-<?php endif; ?>
      </td>
    </tr>
  </table>

<?php else: ?>
  <h3 style="margin:0;text-align:center"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h3>
  <div style="font-size:10px;text-align:center"><?= htmlspecialchars($periode_text, ENT_QUOTES, 'UTF-8') ?></div>
  <table cellspacing="0" cellpadding="3" border="0" width="100%">
    <tr><td style="font-size:10px"><b>Periode:</b> <?= htmlspecialchars($periode_text, ENT_QUOTES, 'UTF-8') ?></td></tr>
    <tr><td style="font-size:10px"><b>Filter:</b> <?= htmlspecialchars($filter_text, ENT_QUOTES, 'UTF-8') ?></td></tr>
  </table>
  <br>

  <table border="1" cellspacing="0" cellpadding="4" width="100%">
    <thead>
      <tr style="background-color:#efefef;font-weight:bold">
        <th align="center" width="5%">No</th>
        <th align="center" width="12%">Tanggal</th>
        <th align="center" width="20%">Karyawan</th>
        <th align="center" width="10%">Masuk</th>
        <th align="center" width="10%">Pulang</th>
        <th align="center" width="12%">Durasi</th>
        <th align="center" width="16%">Status</th>
        <th align="center" width="15%">Keterangan</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($rows)): $no=1; ?>
        <?php foreach($rows as $r): ?>
          <tr>
            <td width="5%" align="center"><?= $no++ ?></td>
            <td width="12%" align="center"><?= htmlspecialchars($tgl_indo($r->tanggal, false), ENT_QUOTES, 'UTF-8') ?></td>
            <td width="20%">
              <b><?= htmlspecialchars($r->nama ?: '-', ENT_QUOTES, 'UTF-8') ?></b><br>
              <small><?= htmlspecialchars($r->kode_karyawan ?: '-', ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($r->jabatan ?: '-', ENT_QUOTES, 'UTF-8') ?></small>
            </td>
            <td width="10%" align="center"><?= htmlspecialchars($r->jam_masuk ? substr($r->jam_masuk,0,5) : '-', ENT_QUOTES, 'UTF-8') ?><br><small><?= htmlspecialchars($r->status_masuk ?: '', ENT_QUOTES, 'UTF-8') ?></small></td>
            <td width="10%" align="center"><?= htmlspecialchars($r->jam_pulang ? substr($r->jam_pulang,0,5) : '-', ENT_QUOTES, 'UTF-8') ?><br><small><?= htmlspecialchars($r->status_pulang ?: '', ENT_QUOTES, 'UTF-8') ?></small></td>
            <td width="12%" align="center"><?= htmlspecialchars($durasi($r->jam_masuk, $r->jam_pulang), ENT_QUOTES, 'UTF-8') ?></td>
            <td width="16%" align="center"><?= htmlspecialchars($status_text($r), ENT_QUOTES, 'UTF-8') ?></td>
            <td width="15%"><?= nl2br(htmlspecialchars($r->keterangan ?: '-', ENT_QUOTES, 'UTF-8')) ?></td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr><td colspan="8" align="center">Tidak ada data</td></tr>
      <?php endif; ?>
    </tbody>
  </table>

  <br>
  <table cellspacing="0" cellpadding="4" border="0" width="100%">
    <tr><td><b>Total Data:</b> <?= (int)$sum['count'] ?> data</td></tr>
    <tr><td><b>Lengkap:</b> <?= (int)$sum['lengkap'] ?> | <b>Belum Checkout:</b> <?= (int)$sum['belum_checkout'] ?> | <b>Terlambat:</b> <?= (int)$sum['terlambat'] ?> | <b>Pulang Cepat:</b> <?= (int)$sum['pulang_cepat'] ?></td></tr>
  </table>
<?php endif; ?>
