<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Cetak Kartu - <?= html_escape($row->nama) ?></title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
  :root{
    --poster:#bd1000;
    --ink:#111;
    --size:500px;
    --radius-outer:20px;
    --radius-inner:14px;
    --stroke:5px;
    --qr-pad:10px;
  }
  *{box-sizing:border-box}
  html,body{height:100%}
  body{
    margin:0;
    font-family:Arial,Helvetica,sans-serif;
    background:#fff;
    color:#000;
    -webkit-print-color-adjust:exact;
    print-color-adjust:exact;
  }

  .poster{
    width:var(--size);
    min-height:700px;
    margin:12px auto;
    background:#fff;
    border:2px solid #e5e7eb;
    border-radius:28px;
    position:relative;
    overflow:hidden;
    box-shadow:0 12px 30px rgba(0,0,0,.12);
  }

  .title{
    background:var(--poster);
    color:#fff;
    text-align:center;
    padding:14px 14px 7px;
  }
  .title .brand{
    margin:0 0 18px;
    font-weight:800;
    font-size:24px;
    letter-spacing:5px;
  }
  .title h1{
    margin:0;
    font-weight:900;
    font-size:44px;
    line-height:1.05;
    text-transform:uppercase;
  }

  .stack{
    position:relative;
    width:100%;
    padding:7px 0 7px;
    display:flex;
    justify-content:center;
  }
  .qr-card{
    position:relative;
    width:68%;
    aspect-ratio:1/1;
    background:#fff;
    border:3px dashed #cfd4dc;
    border-radius:30px;
    display:flex;
    align-items:center;
    justify-content:center;
  }
  .qr-inner{
    position:relative;
    width:90%;
    height:90%;
    border-radius:var(--radius-inner);
    background:#fff;
  }
  .qr-fit{
    position:absolute;
    inset:var(--qr-pad);
    display:flex;
    align-items:center;
    justify-content:center;
    overflow:hidden;
  }
  .qr-fit img{
    max-width:100%;
    max-height:100%;
    width:auto;
    height:auto;
    aspect-ratio:1/1;
    display:block;
    image-rendering:crisp-edges;
  }

  .info{
    width:88%;
    margin:0 auto;
    padding:22px 0 0;
    border-top:2px solid #e5e7eb;
    font-size:21px;
    line-height:1.75;
    color:#111827;
  }
  .info .row{display:flex;align-items:flex-start}
  .info b{
    width:105px;
    font-weight:800;
    color:#374151;
  }
  .info span{font-weight:500}

  .note{
    width:86%;
    margin:22px auto 28px;
    color:#6b7280;
    text-align:center;
    font-size:17px;
    line-height:1.35;
  }

  @media print{
    .no-print{display:none}
    body{margin:0}
    .poster{margin:0;box-shadow:none}
    @page{margin:0}
  }

  @media (max-width:760px){
    :root{--size:92vw;--qr-pad:clamp(8px,2.4vw,10px)}
    .poster{min-height:auto}
    .title .brand{font-size:clamp(16px,5vw,24px)}
    .title h1{font-size:clamp(30px,10vw,44px)}
    .info{font-size:clamp(15px,4.2vw,21px)}
    .info b{width:95px}
  }

  .no-print{
    text-align:center;
    margin:10px 0 18px;
  }
  #btnDownload{
    appearance:none;
    border:0;
    border-radius:10px;
    background:#bd1000;
    color:#fff;
    font-size:15px;
    font-weight:600;
    line-height:1.2;
    padding:10px 16px;
    cursor:pointer;
    min-width:180px;
    box-shadow:0 6px 16px rgba(0,0,0,.3);
  }
  #btnDownload:active{transform:scale(.98)}
</style>
</head>
<body>

<div class="poster" id="poster" role="img" aria-label="Kartu Absensi AUSI">
  <div class="title">
    <p class="brand">KARTU ABSENSI AUSI</p>
    <h1><?= html_escape(strtoupper($row->nama)) ?></h1>
  </div>

  <div class="stack">
    <div class="qr-card">
      <div class="qr-inner">
        <div class="qr-fit">
          <img src="<?= $qr_url ?>" alt="QR Karyawan <?= html_escape($row->nama) ?>">
        </div>
      </div>
    </div>
  </div>

  <div class="info">
    <div class="row"><b>Kode</b><span>: <?= html_escape($row->kode_karyawan) ?></span></div>
    <div class="row"><b>Jabatan</b><span>: <?= html_escape($row->jabatan) ?></span></div>
    <div class="row"><b>No HP</b><span>: <?= html_escape($row->no_hp) ?></span></div>
  </div>

  <div class="note">Scan QR ini menggunakan kamera laptop kantor untuk absensi.</div>
</div>

<div class="no-print">
  <button id="btnDownload">Download Kartu</button>
</div>

<script src="<?php echo base_url("assets/js/canva.js") ?>"></script>

<script>
(function(){
  const btn = document.getElementById('btnDownload');
  const poster = document.getElementById('poster');

  btn.addEventListener('click', function(){
    btn.disabled = true;
    const oldText = btn.textContent;
    btn.textContent = 'Generating...';

    html2canvas(poster, {
      scale: 3,
      backgroundColor: '#ffffff',
      useCORS: true
    }).then(function(canvas){
      const dataURL = canvas.toDataURL('image/png');

      const a = document.createElement('a');
      a.href = dataURL;
      a.download = "KARTU-<?= preg_replace('/[^A-Za-z0-9_-]+/','_', $row->kode_karyawan) ?>.png";
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
    }).catch(function(err){
      console.error('Gagal capture poster:', err);
      alert('Maaf, tidak bisa buat gambar otomatis.');
    }).finally(function(){
      btn.disabled = false;
      btn.textContent = oldText;
    });
  });
})();
</script>

</body>
</html>
