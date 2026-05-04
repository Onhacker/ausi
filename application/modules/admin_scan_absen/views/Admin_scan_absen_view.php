<?php
$CI =& get_instance();
?>
  <style>
    /* kamera + guide box */
    #cameraWrap{position:relative}
    #cameraWrap .guide{position:absolute;inset:0;display:grid;place-items:center;pointer-events:none}
    #cameraWrap .guide .box{width:40%;aspect-ratio:1/1;border:2px solid rgba(255,255,255,.7);border-radius:12px}

    /* Fullscreen fallback + proper fill */
    body.scan-lock { overflow: hidden; }
    #cameraWrap.fullscreen-scan{
      position: fixed !important;
      inset: 0 !important;
      z-index: 1060 !important; /* di atas modal biasa */
      background:#000;
      margin:0 !important;
      border-radius:0 !important;
      padding: env(safe-area-inset-top) env(safe-area-inset-right)
               env(safe-area-inset-bottom) env(safe-area-inset-left);
    }
    #cameraWrap.fullscreen-scan video{
      position:absolute; inset:0;
      width:100vw !important;
      height:100svh !important;
      height:100dvh !important;
      height:100vh !important;
      object-fit:cover !important;
      border-radius:0 !important;
      aspect-ratio:auto !important;
    }

    /* Saat Fullscreen API aktif */
    #cameraWrap:fullscreen,
    #cameraWrap:-webkit-full-screen { background:#000; }
    #cameraWrap:fullscreen video,
    #cameraWrap:-webkit-full-screen video,
    video:fullscreen,
    video:-webkit-full-screen{
      position:absolute; inset:0;
      width:100vw !important;
      height:100svh !important;
      height:100dvh !important;
      height:100vh !important;
      object-fit:cover !important;
      border-radius:0 !important;
      aspect-ratio:auto !important;
    }

    /* Saat helper .is-fs menandai mode fullscreen */
    #cameraWrap.is-fs video{
      position:absolute; inset:0;
      width:100vw !important;
      height:100svh !important;
      height:100dvh !important;
      height:100vh !important;
      object-fit:cover !important;
      border-radius:0 !important;
      aspect-ratio:auto !important;
    }

    /* Tombol Exit (×) saat fullscreen */
    .fs-exit-btn{
      position:absolute; top:10px; right:10px;
      z-index: 1070;
      width:42px; height:42px; border:0; border-radius:999px;
      display:flex; align-items:center; justify-content:center;
      background:rgba(0,0,0,.6); color:#fff;
    }
    #cameraWrap.fullscreen-scan .fs-exit-btn{ display:flex !important; }

    /* (opsional) rapikan select */
    #cameraSelect{min-width:220px}
    #selfiePreview{width:100%;border-radius:12px;background:#000;aspect-ratio:4/3;object-fit:cover}
    #selfieResult{width:100%;border-radius:12px;border:1px solid #e5e7eb}
  </style>
</head>
<body>

<div class="container-fluid">
  <!-- start page title -->
  <div class="row">
    <div class="col-12">
      <div class="page-title-box">
        <div class="page-title-right">
          <ol class="breadcrumb m-0">
            <li class="breadcrumb-item"><?= htmlspecialchars($title) ?></li>
            <li class="breadcrumb-item active"><?= htmlspecialchars($subtitle) ?></li>
          </ol>
        </div>
        <h4 class="page-title"><?= htmlspecialchars($subtitle) ?></h4>
      </div>
    </div>
  </div>

  <div class="row">
    <!-- KIRI: KAMERA -->
    <div class="col-lg-7">
      <div class="card shadow-sm">
        <div class="card-body">

          <!-- Area kamera (ikut fullscreen) -->
          <div id="cameraWrap" class="mb-2">
            <video id="preview" autoplay muted playsinline style="width:100%;border-radius:12px;background:#000;aspect-ratio:16/9;"></video>
            <div class="guide"><div class="box"></div></div>
            <!-- Tombol tutup fullscreen -->
            <button id="btnExitFs" type="button" class="fs-exit-btn d-none" aria-label="Tutup layar penuh">
              <i class="mdi mdi-close"></i>
            </button>
          </div>
          <div class="form-inline mb-2">
              <div class="custom-control custom-radio custom-control-inline">
                <input type="radio" id="modeCheckin" name="scanMode" value="checkin" class="custom-control-input" checked>
                <label class="custom-control-label" for="modeCheckin">Check-in</label>
              </div>
              <div class="custom-control custom-radio custom-control-inline">
                <input type="radio" id="modeCheckout" name="scanMode" value="checkout" class="custom-control-input">
                <label class="custom-control-label" for="modeCheckout">Checkout</label>
              </div>
            </div>
          <div class="d-flex flex-wrap align-items-center" style="gap:.5rem;">
            <select id="cameraSelect" class="form-control" style="max-width:320px"></select>

            <button id="btnStart" class="btn btn-primary">
              <i class="mdi mdi-play"></i> Mulai
            </button>

            <button id="btnStop"  class="btn btn-outline-secondary" disabled>
              <i class="mdi mdi-stop"></i> Stop
            </button>

            <button id="btnFlip"  class="btn btn-outline-info">
              <i class="mdi mdi-camera-switch"></i> Flip
            </button>

            <button id="btnTorch" class="btn btn-outline-warning" disabled>
              <i class="mdi mdi-flashlight"></i> Senter
            </button>

            <!-- Tampil setelah kamera nyala -->
            <button id="btnFull" class="btn btn-outline-dark d-none">
              <i class="mdi mdi-arrow-expand-all"></i> Layar Penuh
            </button>
          </div>

          <h6 class="mb-2 mt-3"><i class="mdi mdi-keyboard-outline"></i> Input Manual / Barcode Gun</h6>
          <div class="input-group">
            <input type="text" id="kodeManual" class="form-control" placeholder="Tempel atau ketik kode QR karyawan lalu Enter">
            <div class="input-group-append">
              <button class="btn btn-outline-primary" id="btnManual">Kirim</button>
            </div>
          </div>
          <small class="text-muted d-block mt-1">
            Format harus sama dengan pada QR karyawan.
          </small>

          <small class="text-muted d-block mt-2">
            Tips: akses via HTTPS/localhost, gunakan kamera belakang untuk akurasi & senter, double-click video / tekan <b>F</b> untuk toggle layar penuh.
          </small>
        </div>
      </div>
    </div>

    <!-- KANAN: TIPS + INPUT MANUAL -->
    <div class="col-lg-5 mt-3 mt-lg-0">
      <div class="card shadow-sm">
        <div class="card-body">
          <h6 class="mb-2"><i class="mdi mdi-shield-check-outline"></i> Info / Tips</h6>
          <ul class="mb-0 pl-3">
            <li>Pilih <b>Check-in</b> untuk absen masuk.</li>
            <li>Pilih <b>Checkout</b> untuk absen pulang.</li>
            <li>Setelah QR terbaca, sistem otomatis lanjut ke <b>foto selfie</b>.</li>
            <li>Pastikan pencahayaan cukup; aktifkan <b>senter</b> bila tersedia.</li>
            <li>Jarak kamera ± <b>15–25 cm</b>; sejajarkan QR di dalam bingkai.</li>
            <li>Untuk <i>barcode gun</i>, fokuskan kursor pada kolom input lalu scan.</li>
          </ul>
        </div>
      </div>

      <div class="card shadow-sm mt-3">
        <div class="card-body">
          <h6 class="mb-2"><i class="mdi mdi-account-clock-outline"></i> Alur Absensi</h6>
          <div class="small text-muted">
            Scan QR karyawan → data karyawan muncul → selfie → simpan check-in / checkout.
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- MODAL SELFIE -->
<div class="modal fade" id="modalSelfie" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title"><i class="mdi mdi-camera-account"></i> Foto Selfie Absensi</h5>
        <button type="button" class="close text-white" id="btnSelfieClose" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="col-md-5">
            <div class="alert alert-light border mb-3">
              <div><b>Mode</b>: <span id="sfMode">-</span></div>
              <div><b>Kode</b>: <code id="sfKode">-</code></div>
              <div><b>Nama</b>: <span id="sfNama">-</span></div>
              <div><b>Jabatan</b>: <span id="sfJabatan">-</span></div>
              <div><b>No HP</b>: <span id="sfNoHp">-</span></div>
            </div>
            <small class="text-muted">Pastikan wajah terlihat jelas. Foto ini menjadi bukti absensi.</small>
          </div>
          <div class="col-md-7">
            <video id="selfiePreview" autoplay muted playsinline></video>
            <canvas id="selfieCanvas" class="d-none"></canvas>
            <img id="selfieResult" class="d-none" alt="Hasil selfie">
            <div id="selfieStatus" class="small text-muted mt-2">Menunggu kamera selfie...</div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" id="btnSelfieRetake" disabled>Ulangi</button>
        <button type="button" class="btn btn-info" id="btnSelfieCapture">Ambil Foto</button>
        <button type="button" class="btn btn-danger" id="btnSelfieSave" disabled>Simpan Absensi</button>
      </div>
    </div>
  </div>
</div>

<!-- SFX nada sederhana -->
<script>
let audioCtx;
function initAudio(){
  if (!audioCtx) {
    const AC = window.AudioContext || window.webkitAudioContext;
    if (AC) audioCtx = new AC();
  }
}
function playTone(freq=880, durMs=180){
  if (!audioCtx) return;
  const ctx = audioCtx;
  const osc = ctx.createOscillator();
  const gain = ctx.createGain();
  osc.type = 'sine';
  osc.frequency.setValueAtTime(freq, ctx.currentTime);
  gain.gain.setValueAtTime(0.0001, ctx.currentTime);
  osc.connect(gain).connect(ctx.destination);
  osc.start();
  gain.gain.exponentialRampToValueAtTime(0.22, ctx.currentTime + 0.02);
  gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + durMs/1000);
  osc.stop(ctx.currentTime + durMs/1000 + 0.02);
}
function sfx(kind){
  if (kind === 'checkin')       playTone(880, 180);
  else if (kind === 'checkout') playTone(523.25, 180);
  else if (kind === 'error')    playTone(200, 220);
}
</script>

<!-- ZXing -->
<script src="<?php echo base_url(); ?>assets/js/zxing-browser.min.js"></script>

<script>
(function(){
  const { BrowserMultiFormatReader, BrowserCodeReader } = window.ZXingBrowser || {};
  if (!BrowserMultiFormatReader) {
    console.error('ZXingBrowser tidak ditemukan. Pastikan zxing-browser.min.js termuat.');
    return;
  }

  // Elemen
  const video     = document.getElementById('preview');
  const wrap      = document.getElementById('cameraWrap');
  const sel       = document.getElementById('cameraSelect');
  const btnStart  = document.getElementById('btnStart');
  const btnStop   = document.getElementById('btnStop');
  const btnFlip   = document.getElementById('btnFlip');
  const btnTorch  = document.getElementById('btnTorch');
  const btnFull   = document.getElementById('btnFull');
  const btnExitFs = document.getElementById('btnExitFs');
  const kodeManual= document.getElementById('kodeManual');
  const btnManual = document.getElementById('btnManual');

  // Selfie elements
  const modalSelfie       = $('#modalSelfie');
  const selfiePreview     = document.getElementById('selfiePreview');
  const selfieCanvas      = document.getElementById('selfieCanvas');
  const selfieResult      = document.getElementById('selfieResult');
  const selfieStatus      = document.getElementById('selfieStatus');
  const btnSelfieClose    = document.getElementById('btnSelfieClose');
  const btnSelfieCapture  = document.getElementById('btnSelfieCapture');
  const btnSelfieRetake   = document.getElementById('btnSelfieRetake');
  const btnSelfieSave     = document.getElementById('btnSelfieSave');

  // State
  const reader    = new BrowserMultiFormatReader();
  let controls    = null;
  let facing      = 'environment';
  let torchTrack  = null;
  let currentStream = null;
  let currentKaryawan = null;
  let currentMode = 'checkin';
  let currentKode = '';
  let selfieStream = null;
  let selfieBase64 = '';

  // Helpers
  function getScanMode(){
    const el = document.querySelector('input[name="scanMode"]:checked');
    return (el ? el.value : 'checkin');
  }
  function isSecureOk(){
    return window.isSecureContext || ['localhost','127.0.0.1'].includes(location.hostname);
  }
  function setMirror(isFront){
    video.style.transform = isFront ? 'scaleX(-1)' : 'none';
  }
  function sanitizeKode(raw){
    const m = (raw||'').match(/[A-Za-z0-9_\-]+/g);
    return (m ? m.join('') : '');
  }

  // Fullscreen
  async function enterFullscreen(){
    try{
      if (wrap && wrap.requestFullscreen) {
        await wrap.requestFullscreen();
        wrap.classList.add('is-fs');
        btnExitFs.classList.remove('d-none');
        return;
      }
      if (video && video.webkitEnterFullscreen) {
        video.webkitEnterFullscreen();
        wrap.classList.add('is-fs');
        btnExitFs.classList.remove('d-none');
        return;
      }
    }catch(e){}
    // fallback CSS
    wrap.classList.add('fullscreen-scan','is-fs');
    document.body.classList.add('scan-lock');
    btnExitFs.classList.remove('d-none');
  }
  function exitFullscreen(){
    if (document.fullscreenElement && document.exitFullscreen) {
      document.exitFullscreen();
    }
    wrap.classList.remove('fullscreen-scan','is-fs');
    document.body.classList.remove('scan-lock');
    btnExitFs.classList.add('d-none');
  }
  document.addEventListener('fullscreenchange', ()=>{
    if (!document.fullscreenElement) {
      wrap.classList.remove('fullscreen-scan','is-fs');
      document.body.classList.remove('scan-lock');
      btnExitFs.classList.add('d-none');
    } else {
      wrap.classList.add('is-fs');
      btnExitFs.classList.remove('d-none');
    }
  });

  // Toggle via double-click & hotkey F
  video.addEventListener('dblclick', ()=>{
    if (document.fullscreenElement || wrap.classList.contains('fullscreen-scan')) exitFullscreen();
    else enterFullscreen();
  });
  document.addEventListener('keydown', (e)=>{
    if (e.key === 'Escape') exitFullscreen();
    if (e.key && e.key.toLowerCase() === 'f'){
      if (document.fullscreenElement || wrap.classList.contains('fullscreen-scan')) exitFullscreen();
      else enterFullscreen();
    }
  });

  // ZXing scan lifecycle
  function stopScan(){
    btnStop.disabled = true;
    if (controls && controls.stop) controls.stop();
    controls = null;

    if (video.srcObject){
      video.srcObject.getTracks().forEach(t=>t.stop());
      video.srcObject = null;
    }
    if (currentStream){
      currentStream.getTracks().forEach(t=>t.stop());
      currentStream = null;
    }
    // reset torch
    btnTorch.disabled = true;
    torchTrack = null;

    btnFull.classList.add('d-none');
    exitFullscreen();
  }

  async function ensureLabels(){
    try { await navigator.mediaDevices.getUserMedia({ video: true, audio: false }); }
    catch(e){}
  }

  async function listCameras(){
    await ensureLabels();
    let devices = [];
    if (BrowserCodeReader?.listVideoInputDevices) {
      devices = await BrowserCodeReader.listVideoInputDevices();
    } else if (navigator.mediaDevices?.enumerateDevices) {
      devices = (await navigator.mediaDevices.enumerateDevices()).filter(d=>d.kind==='videoinput');
    }
    sel.innerHTML = '';
    devices.forEach((d, i)=>{
      const opt = document.createElement('option');
      opt.value = d.deviceId || '';
      opt.textContent = d.label || `Kamera ${i+1}`;
      sel.appendChild(opt);
    });

    const last = localStorage.getItem('scan.camId');
    if (last && [...sel.options].some(o=>o.value===last)) sel.value = last;
    else localStorage.removeItem('scan.camId');

    return devices;
  }

  async function setupTorch(){
    // tunggu stream attach
    for (let i=0;i<25;i++){
      if (video.srcObject) break;
      await new Promise(r=>setTimeout(r,120));
    }
    const stream = video.srcObject;
    if (!stream) { btnTorch.disabled = true; return; }
    torchTrack = stream.getVideoTracks()[0];
    const caps = (torchTrack.getCapabilities && torchTrack.getCapabilities()) || {};
    btnTorch.disabled = !caps.torch;
  }

  function buildBaseConstraints({ deviceId, prefFacing } = {}){
    if (deviceId) {
      return { audio:false, video:{ deviceId:{ exact: deviceId }, width:{ ideal:1280 }, height:{ ideal:720 } } };
    }
    return {
      audio:false,
      video:{
        width:  { ideal:1280 },
        height: { ideal:720  },
        frameRate: { ideal:24, max:30 },
        facingMode: { ideal: (prefFacing || facing) }
      }
    };
  }

  async function startWithConstraints(cons){
    const c = await reader.decodeFromConstraints(cons, video, (res, err)=>{
      if (res && res.text){
        const code = (res.text || '').trim();
        stopScan();            // hentikan supaya tidak multi-trigger
        handleCode(code);      // proses kode
      }
    });
    currentStream = video.srcObject || null;
    controls = c;
    btnStop.disabled = false;
    await listCameras();
    await setupTorch();
    try { await video.play(); } catch(e){}

    btnFull.classList.remove('d-none'); // tampilkan tombol fullscreen
    btnExitFs.classList.add('d-none');
  }

  async function startScan(deviceId){
    stopScan();
    if (!isSecureOk()){
      Swal.fire({
        icon: 'error',
        title: 'Kamera diblokir',
        html: 'Akses kamera hanya diizinkan pada <b>HTTPS</b> atau <code>localhost</code>.',
      });
      return;
    }

    const baseByDevice = deviceId ? buildBaseConstraints({ deviceId }) : buildBaseConstraints({ prefFacing: facing });
    const tries = [
      baseByDevice,
      (deviceId ? buildBaseConstraints({ prefFacing: facing }) : null),
      { audio:false, video:{ width:{ ideal:640 }, height:{ ideal:480 }, facingMode:{ ideal:facing } } },
      { audio:false, video:{ width:{ ideal:640 }, height:{ ideal:480 }, facingMode:{ ideal:'user' } } },
      { audio:false, video:true }
    ].filter(Boolean);

    let lastErr = null;

    for (let i=0;i<tries.length;i++){
      try {
        setMirror(tries[i]?.video?.facingMode?.ideal === 'user' && !deviceId);
        await startWithConstraints(tries[i]);
        return;
      } catch (err) {
        console.warn('✗ getUserMedia/decode gagal:', err.name, err.message, 'constraint:', err.constraint, tries[i]);
        lastErr = err;

        if (err.name === 'OverconstrainedError' && tries[i].video?.deviceId){
          try {
            const alt = buildBaseConstraints({ prefFacing: facing });
            await startWithConstraints(alt);
            return;
          } catch (e2) { lastErr = e2; }
        }
        if (err.name === 'OverconstrainedError' && err.constraint === 'facingMode'){
          try {
            const alt = { audio:false, video:{ width:{ ideal:640 }, height:{ ideal:480 }, facingMode:{ ideal:'user' } } };
            setMirror(true);
            await startWithConstraints(alt);
            return;
          } catch (e3) { lastErr = e3; }
        }
      }
    }

    Swal.fire({
      icon: 'error',
      title: 'Gagal akses kamera',
      html: `${lastErr?.name || 'Unknown'} — ${lastErr?.message || ''}${lastErr?.constraint ? ('<br><small>Constraint: <code>'+lastErr.constraint+'</code></small>') : ''}`
    });
  }

  function toggleTorch(){
    try{
      if (!torchTrack) return;
      const cur = torchTrack.getSettings && torchTrack.getSettings().torch;
      torchTrack.applyConstraints({ advanced:[{torch: !cur}] });
    }catch(e){}
  }

  // Proses kode → cek karyawan → buka selfie
  function handleCode(raw){
    initAudio();
    const kode = sanitizeKode(raw);
    if (!kode){
      sfx('error');
      Swal.fire({ icon:'error', title:'Kode tidak valid', text:'Tidak ada isi yang dapat diproses.' })
        .then(()=> startScan(sel.value || null));
      return;
    }

    const mode = getScanMode();
    const endpoint = '<?= site_url('admin_scan_absen/cek_qr') ?>';

    const params = new URLSearchParams();
    params.set('kode', kode);
    <?php if (config_item('csrf_protection')): ?>
      params.set('<?= $CI->security->get_csrf_token_name() ?>','<?= $CI->security->get_csrf_hash() ?>');
    <?php endif; ?>

    Swal.fire({
      title: 'Memproses…',
      html: `<div class="text-left small">
               <div>Mode: <b>${mode}</b></div>
               <div>Kode: <code>${kode}</code></div>
             </div>`,
      allowOutsideClick: false,
      didOpen: () => Swal.showLoading()
    });

    fetch(endpoint, {
      method:'POST',
      headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},
      body: params.toString(),
      credentials:'same-origin'
    })
    .then(r=>r.json())
    .then(j=>{
      Swal.close();
      if (j.ok){
        sfx(mode === 'checkout' ? 'checkout' : 'checkin');
        openSelfie(mode, kode, j.data || {});
      } else {
        sfx('error');
        Swal.fire({
          icon:'error',
          title:'Gagal',
          html: j.msg ? `<div class="text-left">${j.msg}</div>` : 'Tidak diketahui',
          showCancelButton: true,
          confirmButtonText: 'Coba lagi',
          cancelButtonText: 'Tutup',
          reverseButtons: true
        }).then((res)=>{
          if (res.isConfirmed){
            startScan(sel.value || null);
          }
        });
      }
    })
    .catch(err=>{
      sfx('error');
      Swal.fire({
        icon:'error',
        title:'Error jaringan',
        text: err && err.message ? err.message : String(err),
        confirmButtonText:'Coba lagi'
      }).then(()=> startScan(sel.value || null));
    });
  }

  // SELFIE
  function openSelfie(mode, kode, data){
    currentMode = mode;
    currentKode = kode;
    currentKaryawan = data;
    selfieBase64 = '';

    document.getElementById('sfMode').textContent = mode === 'checkout' ? 'Checkout' : 'Check-in';
    document.getElementById('sfKode').textContent = data.kode_karyawan || kode || '-';
    document.getElementById('sfNama').textContent = data.nama || '-';
    document.getElementById('sfJabatan').textContent = data.jabatan || '-';
    document.getElementById('sfNoHp').textContent = data.no_hp || '-';

    selfieResult.classList.add('d-none');
    selfiePreview.classList.remove('d-none');
    btnSelfieSave.disabled = true;
    btnSelfieRetake.disabled = true;
    btnSelfieCapture.disabled = false;
    selfieStatus.textContent = 'Membuka kamera selfie...';

    modalSelfie.modal({backdrop:'static', keyboard:false});
    setTimeout(startSelfieCamera, 350);
  }

  async function startSelfieCamera(){
    stopSelfieCamera();
    try{
      selfieStream = await navigator.mediaDevices.getUserMedia({
        audio:false,
        video:{ width:{ideal:960}, height:{ideal:720}, facingMode:{ideal:'user'} }
      });
      selfiePreview.srcObject = selfieStream;
      try { await selfiePreview.play(); } catch(e){}
      selfieStatus.textContent = 'Kamera selfie aktif. Klik Ambil Foto.';
    }catch(err){
      console.error(err);
      selfieStatus.innerHTML = '<span class="text-danger">Kamera selfie tidak bisa dibuka: '+(err.name || 'Error')+'</span>';
      Swal.fire({
        icon:'error',
        title:'Gagal akses kamera selfie',
        html:(err.name || 'Error')+' — '+(err.message || '')
      });
    }
  }

  function stopSelfieCamera(){
    if (selfiePreview.srcObject) {
      selfiePreview.srcObject.getTracks().forEach(t=>t.stop());
      selfiePreview.srcObject = null;
    }
    if (selfieStream) {
      selfieStream.getTracks().forEach(t=>t.stop());
      selfieStream = null;
    }
  }

  function captureSelfie(){
    if (!selfiePreview.videoWidth || !selfiePreview.videoHeight) {
      Swal.fire({icon:'warning', title:'Kamera belum siap', text:'Tunggu sebentar lalu coba lagi.'});
      return;
    }
    selfieCanvas.width = selfiePreview.videoWidth;
    selfieCanvas.height = selfiePreview.videoHeight;
    const ctx = selfieCanvas.getContext('2d');
    ctx.drawImage(selfiePreview, 0, 0, selfieCanvas.width, selfieCanvas.height);
    selfieBase64 = selfieCanvas.toDataURL('image/jpeg', 0.86);
    selfieResult.src = selfieBase64;
    selfieResult.classList.remove('d-none');
    selfiePreview.classList.add('d-none');
    btnSelfieSave.disabled = false;
    btnSelfieRetake.disabled = false;
    btnSelfieCapture.disabled = true;
    selfieStatus.textContent = 'Foto berhasil diambil. Klik Simpan Absensi.';
  }

  function retakeSelfie(){
    selfieBase64 = '';
    selfieResult.classList.add('d-none');
    selfiePreview.classList.remove('d-none');
    btnSelfieSave.disabled = true;
    btnSelfieRetake.disabled = true;
    btnSelfieCapture.disabled = false;
    selfieStatus.textContent = 'Silakan ambil ulang foto.';
  }

  function saveSelfieAbsensi(){
    if (!currentKaryawan || !currentKaryawan.id_karyawan) {
      Swal.fire({icon:'error', title:'Data karyawan kosong'});
      return;
    }
    if (!selfieBase64) {
      Swal.fire({icon:'warning', title:'Foto selfie belum diambil'});
      return;
    }

    const params = new URLSearchParams();
    params.set('id_karyawan', currentKaryawan.id_karyawan);
    params.set('mode', currentMode);
    params.set('foto_base64', selfieBase64);
    <?php if (config_item('csrf_protection')): ?>
      params.set('<?= $CI->security->get_csrf_token_name() ?>','<?= $CI->security->get_csrf_hash() ?>');
    <?php endif; ?>

    btnSelfieSave.disabled = true;
    Swal.fire({
      title:'Menyimpan absensi...',
      allowOutsideClick:false,
      didOpen:()=>Swal.showLoading()
    });

    fetch('<?= site_url('admin_scan_absen/simpan_absen') ?>', {
      method:'POST',
      headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},
      body: params.toString(),
      credentials:'same-origin'
    })
    .then(r=>r.json())
    .then(j=>{
      Swal.close();
      if (j.ok) {
        const d = j.data || {};
        const isCheckout = currentMode === 'checkout';
        stopSelfieCamera();
        modalSelfie.modal('hide');
        sfx(isCheckout ? 'checkout' : 'checkin');

        const html = `
          <div class="text-left">
            <div><b>${isCheckout ? 'Checkout' : 'Check-in'} berhasil</b></div>
            <div>Kode: <code>${d.kode_karyawan || currentKaryawan.kode_karyawan || '-'}</code></div>
            <div>Nama: <b>${d.nama || currentKaryawan.nama || '-'}</b></div>
            <div>Jam Masuk: <b>${d.jam_masuk || '-'}</b></div>
            <div>Jam Pulang: <b>${d.jam_pulang || '-'}</b></div>
            ${d.status_masuk ? `<div>Status Masuk: <b>${d.status_masuk}</b></div>` : ''}
            ${d.status_pulang ? `<div>Status Pulang: <b>${d.status_pulang}</b></div>` : ''}
            ${j.already ? '<div class="text-warning mt-1"><small>Aksi ini sudah pernah dilakukan.</small></div>' : ''}
          </div>`;

        Swal.fire({
          icon:'success',
          title: isCheckout ? 'Checkout Berhasil' : 'Check-in Berhasil',
          html,
          showCancelButton:true,
          confirmButtonText:'Scan lagi',
          cancelButtonText:'Tutup',
          reverseButtons:true
        }).then(res=>{
          if (res.isConfirmed) startScan(sel.value || null);
        });
      } else {
        sfx('error');
        btnSelfieSave.disabled = false;
        Swal.fire({icon:'error', title:'Gagal', html:j.msg || 'Absensi gagal disimpan.'});
      }
    })
    .catch(err=>{
      sfx('error');
      btnSelfieSave.disabled = false;
      Swal.fire({icon:'error', title:'Error jaringan', text:err && err.message ? err.message : String(err)});
    });
  }

  btnSelfieCapture.addEventListener('click', captureSelfie);
  btnSelfieRetake.addEventListener('click', retakeSelfie);
  btnSelfieSave.addEventListener('click', saveSelfieAbsensi);
  btnSelfieClose.addEventListener('click', function(){
    stopSelfieCamera();
    modalSelfie.modal('hide');
    startScan(sel.value || null);
  });
  modalSelfie.on('hidden.bs.modal', function(){ stopSelfieCamera(); });

  // UI events
  btnStart.addEventListener('click', ()=> { initAudio(); startScan(sel.value || null); });
  btnStop .addEventListener('click', stopScan);
  btnFlip .addEventListener('click', ()=>{ initAudio(); facing = (facing==='environment' ? 'user' : 'environment'); setMirror(facing === 'user'); startScan(null); });
  btnTorch.addEventListener('click', toggleTorch);

  btnManual.addEventListener('click', ()=> { initAudio(); handleCode(kodeManual.value); });
  kodeManual.addEventListener('keydown', (e)=>{ if (e.key==='Enter'){ initAudio(); handleCode(kodeManual.value); }});

  sel.addEventListener('change', ()=>{
    localStorage.setItem('scan.camId', sel.value);
    setMirror(false);
    startScan(sel.value);
  });

  btnFull.addEventListener('click', async ()=>{
    initAudio();
    if (document.fullscreenElement || wrap.classList.contains('fullscreen-scan')) {
      exitFullscreen();
    } else {
      await enterFullscreen();
    }
  });
  btnExitFs.addEventListener('click', ()=> exitFullscreen());

  // Init daftar kamera & auto refresh saat kembali ke tab
  (async ()=>{
    await listCameras();
    document.addEventListener('visibilitychange', async ()=>{
      if (!document.hidden && !video.srcObject && !controls){
        await listCameras();
      }
    });
  })();

  // Torch update setelah stream mulai
  async function afterStreamAttached(){
    await setupTorch();
  }

  // Hook setelah decodeFromConstraints attach → sudah dipanggil dalam startWithConstraints()
})();
</script>
