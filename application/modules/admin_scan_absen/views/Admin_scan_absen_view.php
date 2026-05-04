<?php $CI =& get_instance(); ?>

<style>
/* ===========================================
   BASE / HELPERS - disesuaikan dari scanner yang sudah berjalan
   =========================================== */
.ctrl-btn-inner{
  display:flex;
  align-items:center;
  justify-content:center;
  gap:6px;
  font-weight:600;
  line-height:1.2;
  font-size:15px;
}

.ctrl-btn-inner .ico{
  font-size:16px;
  line-height:1;
  display:inline-block;
}

/* ===========================================
   KAMERA WRAP
   =========================================== */
.scan-camera-home{
  width:100%;
  position:relative;
}

#cameraWrap{
  position:relative;
  overflow:hidden;
  border-radius:18px;
  background:radial-gradient(120% 120% at 0% 0%, #1f2937 0%, #0b1220 60%);
  box-shadow:0 18px 45px rgba(15,23,42,.18);
  border:1px solid rgba(255,255,255,.18);
}

#cameraWrap:not(.fullscreen-scan){
  width:100%;
  max-width:680px;
  margin:0 auto 14px auto !important;
}

#cameraWrap video{
  display:block;
  width:100%;
  aspect-ratio:16/9;
  background:#000;
  border-radius:18px;
  position:relative;
  z-index:10;
}

.video-placeholder{
  position:absolute;
  inset:0;
  display:grid;
  place-items:center;
  color:#cbd5e1;
  text-align:center;
  padding:16px;
  z-index:20;
}

.video-placeholder .bubble{
  backdrop-filter:blur(6px);
  background:rgba(15,23,42,.55);
  border:1px solid rgba(255,255,255,.12);
  border-radius:14px;
  padding:16px 18px;
  text-align:center;
  box-shadow:0 12px 32px rgba(0,0,0,.25);
}

.video-placeholder .qr{
  width:42px;
  height:42px;
  margin:0 auto 8px auto;
  opacity:.9;
}

.scan-laser{
  position:absolute;
  left:16%;
  right:16%;
  top:12%;
  height:2px;
  background:rgba(255,0,0,.9);
  animation:scan 2s linear infinite;
  box-shadow:0 0 12px rgba(255,0,0,.7);
  pointer-events:none;
  z-index:30;
}

@keyframes scan{
  0%{transform:translateY(0)}
  50%{transform:translateY(72vh)}
  100%{transform:translateY(0)}
}

.scan-box{
  position:absolute;
  left:50%;
  top:50%;
  transform:translate(-50%,-50%);
  width:60vw;
  max-width:320px;
  aspect-ratio:1/1;
  border:2px solid rgba(255,255,255,.75);
  border-radius:16px;
  box-shadow:
    0 0 30px rgba(0,0,0,.6),
    0 0 8px rgba(255,255,255,.3) inset;
  z-index:40;
  pointer-events:none;
}

#cameraWrap.live .video-placeholder{
  display:none;
}

/* ===========================================
   FULLSCREEN STYLE
   =========================================== */
body.scan-lock{
  overflow:hidden;
}

body.scan-lock > *:not(#cameraWrap){
  display:none!important;
}

body.scan-lock .navbar-bottom,
body.scan-lock .navbar.fixed-bottom,
body.scan-lock .navbar.fixed-top,
body.scan-lock header,
body.scan-lock .site-header,
body.scan-lock .site-footer{
  display:none!important;
}

#cameraWrap.fullscreen-scan{
  position:fixed!important;
  inset:0!important;
  z-index:2147483647!important;
  background:#000;
  margin:0!important;
  border-radius:0!important;
  padding:
    env(safe-area-inset-top)
    env(safe-area-inset-right)
    env(safe-area-inset-bottom)
    env(safe-area-inset-left);
}

#cameraWrap.fullscreen-scan video{
  position:absolute;
  inset:0;
  width:100vw!important;
  height:100svh!important;
  height:100dvh!important;
  height:100vh!important;
  object-fit:cover!important;
  border-radius:0!important;
  aspect-ratio:auto!important;
  background:#000;
}

.fs-exit-btn{
  position:absolute;
  top:10px;
  right:10px;
  z-index:2147483648;
  width:42px;
  height:42px;
  border:0;
  border-radius:999px;
  display:flex;
  align-items:center;
  justify-content:center;
  background:rgba(0,0,0,.6);
  color:#fff;
  line-height:1;
  font-size:20px;
  font-weight:600;
  box-shadow:0 4px 12px rgba(0,0,0,.6);
}

#cameraWrap.fullscreen-scan .fs-exit-btn{
  display:flex!important;
}

.fs-hint{
  position:absolute;
  left:0;
  right:0;
  top:calc(env(safe-area-inset-top) + 56px);
  max-width:90%;
  margin:0 auto;
  z-index:2147483648;
  display:none;
  text-align:center;
  font-size:14px;
  line-height:1.4;
  font-weight:500;
  color:#fff;
  text-shadow:0 2px 4px rgba(0,0,0,.8);
  background:rgba(0,0,0,.35);
  border-radius:8px;
  padding:6px 10px;
  box-shadow:0 8px 24px rgba(0,0,0,.7);
}

#cameraWrap.is-fs.scan-active .fs-hint{
  display:block;
}

.fs-torch-btn{
  position:absolute;
  left:50%;
  transform:translateX(-50%);
  bottom:calc(env(safe-area-inset-bottom) + 20px);
  z-index:2147483648;
  min-width:64px;
  min-height:64px;
  border-radius:999px;
  border:2px solid rgba(255,255,255,.4);
  background:rgba(0,0,0,.6);
  color:#fff;
  font-size:13px;
  line-height:1.2;
  font-weight:600;
  text-align:center;
  padding:10px 12px;
  flex-direction:column;
  align-items:center;
  justify-content:center;
  box-shadow:0 8px 24px rgba(0,0,0,.7);
  display:none;
  opacity:.4;
  pointer-events:none;
}

.fs-torch-btn .icon{
  font-size:20px;
  line-height:1;
}

.fs-torch-btn .lbl{
  font-size:12px;
  font-weight:600;
  line-height:1.2;
  margin-top:4px;
  color:#fff;
  text-shadow:0 1px 2px rgba(0,0,0,.9);
}

#cameraWrap.is-fs.scan-active .fs-torch-btn{
  display:flex;
}

#cameraWrap.is-fs.scan-active.torch-ready .fs-torch-btn{
  opacity:1;
  pointer-events:auto;
  border-color:rgba(255,255,255,.8);
  background:rgba(0,0,0,.7);
}

#btnTorch{
  visibility:hidden;
}

#cameraSelect{
  min-width:220px;
}

/* ===========================================
   PERCANTIK CARD / FORM
   =========================================== */
.card.shadow-sm{
  border:0;
  border-radius:18px;
  box-shadow:0 15px 40px rgba(15,23,42,.08)!important;
  overflow:hidden;
}

.card.shadow-sm .card-body{
  padding:22px;
}

.form-inline.mb-2{
  background:#f8fafc;
  border:1px solid #e5e7eb;
  border-radius:14px;
  padding:12px 14px;
  display:flex;
  flex-wrap:wrap;
  gap:10px;
}

.custom-control-label{
  font-weight:600;
  color:#334155;
}

#cameraSelect,
#kodeManual{
  height:42px;
  border-radius:10px;
  border:1px solid #cbd5e1;
}

#btnStart,
#btnStop,
#btnFlip,
#btnFull,
#btnTorch,
#btnManual,
#btnAmbilSelfie,
#btnUlangSelfie,
#btnSimpanAbsen{
  border-radius:10px;
  min-height:42px;
}

#btnStart{
  background:linear-gradient(135deg,#2563eb,#1d4ed8);
  border:0;
  box-shadow:0 10px 25px rgba(37,99,235,.25);
}

#btnStop{
  background:#fff;
}

#resultBox{
  border-radius:14px;
  border:0;
  background:#e0f2fe;
  color:#075985;
}

.badge-soft{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  width:28px;
  height:28px;
  margin-right:8px;
  padding:.35rem .55rem;
  border-radius:999px;
  background:#dc2626;
  color:#fff;
  font-weight:700;
}

/* ===========================================
   SELFIE
   =========================================== */
.selfie-preview{
  width:100%;
  border-radius:18px;
  background:#000;
  aspect-ratio:4/3;
  object-fit:cover;
  box-shadow:0 12px 32px rgba(15,23,42,.18);
}

.selfie-canvas{
  display:none;
}

.selfie-photo{
  width:100%;
  border-radius:18px;
  border:1px solid #ddd;
  display:none;
  box-shadow:0 12px 32px rgba(15,23,42,.18);
}

#modalSelfie .modal-content{
  border:0;
  border-radius:18px;
  overflow:hidden;
}

#modalSelfie .modal-header{
  background:linear-gradient(135deg,#b91c1c,#dc2626)!important;
}

#modalSelfie .btn{
  border-radius:10px;
}

@media (max-width:991.98px){
  .card.shadow-sm .card-body{
    padding:16px;
  }

  .form-inline.mb-2{
    display:block;
  }

  .custom-control.custom-radio{
    display:block;
    margin-bottom:8px;
  }
}
</style>

<div class="container-fluid">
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
    <div class="col-lg-7">
      <div class="card shadow-sm">
        <div class="card-body">

          <div id="cameraHome" class="scan-camera-home">
            <div id="cameraWrap" class="mb-2">
              <video id="video" playsinline autoplay muted></video>

              <div class="scan-laser"></div>
              <div class="scan-box" aria-hidden="true"></div>
              <div class="fs-hint">Arahkan QR karyawan ke kotak tengah</div>

              <button id="btnExitFs" type="button" class="fs-exit-btn d-none" aria-label="Tutup layar penuh">✕</button>

              <button id="btnTorchFS" type="button" class="fs-torch-btn" aria-label="Senter">
                <div class="icon">🔦</div>
                <div class="lbl">Senter</div>
              </button>

              <div class="video-placeholder">
                <div class="bubble">
                  <svg class="qr" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" style="display:block">
                    <rect x="3" y="3" width="8" height="8" rx="1"></rect>
                    <rect x="13" y="3" width="8" height="8" rx="1"></rect>
                    <rect x="3" y="13" width="8" height="8" rx="1"></rect>
                    <path d="M13 13h4v4h-4zM19 13h2v2h-2zM17 19h-4v2h6v-4h-2z"></path>
                  </svg>
                  <div class="small">klik <b>Buka Kamera</b> untuk scan QR karyawan</div>
                </div>
              </div>
            </div>
          </div>

          <div class="form-inline mb-2">
            <div class="custom-control custom-radio custom-control-inline">
              <input type="radio" id="modeCheckin" name="scanMode" value="checkin" class="custom-control-input" checked>
              <label class="custom-control-label" for="modeCheckin">Check-in / Absen Masuk</label>
            </div>

            <div class="custom-control custom-radio custom-control-inline">
              <input type="radio" id="modeCheckout" name="scanMode" value="checkout" class="custom-control-input">
              <label class="custom-control-label" for="modeCheckout">Checkout / Absen Keluar</label>
            </div>
          </div>

          <div class="mb-2" style="max-width:520px">
            <label for="cameraSelect" class="small text-muted d-block mb-1">Pilih kamera</label>
            <select id="cameraSelect" class="form-control"></select>
          </div>

          <div style="max-width:520px">
            <div class="row no-gutters">
              <div class="col-6 pr-1 mb-2">
                <button id="btnStart" class="btn btn-primary btn-block">
                  <span class="ctrl-btn-inner">
                    <span class="ico">📷</span>
                    <span>Buka Kamera</span>
                  </span>
                </button>
              </div>

              <div class="col-6 pl-1 mb-2">
                <button id="btnStop" class="btn btn-outline-secondary btn-block" disabled>
                  <span class="ctrl-btn-inner">
                    <span class="ico">✕</span>
                    <span>Tutup</span>
                  </span>
                </button>
              </div>
            </div>

            <div class="row no-gutters">
              <div class="col-4 pr-1 mb-2">
                <button id="btnFlip" class="btn btn-outline-info btn-block">
                  <span class="ctrl-btn-inner">
                    <span class="ico">🔄</span>
                    <span>Flip</span>
                  </span>
                </button>
              </div>

              <div class="col-4 px-1 mb-2">
                <button id="btnFull" class="btn btn-outline-dark btn-block d-none">
                  <span class="ctrl-btn-inner">
                    <span class="ico">⛶</span>
                    <span>Full</span>
                  </span>
                </button>
              </div>

              <div class="col-4 pl-1 mb-2">
                <button id="btnTorch" class="btn btn-outline-warning btn-block" disabled>
                  <span class="ctrl-btn-inner">
                    <span class="ico">🔦</span>
                    <span>Senter</span>
                  </span>
                </button>
              </div>
            </div>
          </div>

          <h6 class="mb-2">
            <i class="mdi mdi-keyboard-outline"></i> Input Manual / Barcode Gun
          </h6>

          <div class="input-group" style="max-width:520px">
            <input type="text" id="kodeManual" class="form-control" placeholder="Tempel/kirim token QR atau kode karyawan lalu Enter">
            <div class="input-group-append">
              <button class="btn btn-outline-primary" id="btnManual">Kirim</button>
            </div>
          </div>

          <small class="text-muted d-block mt-2">
            Tips: akses via HTTPS/localhost. Double-click video atau tekan <b>F</b> untuk layar penuh.
          </small>

          <div id="resultBox" class="alert alert-info d-none mt-3" role="alert" style="max-width:520px">
            <div class="font-weight-bold mb-1">Status:</div>
            <div id="resultText" class="text-break"></div>
          </div>

        </div>
      </div>
    </div>

    <div class="col-lg-5 mt-3 mt-lg-0">
      <div class="card shadow-sm">
        <div class="card-body">
          <h6 class="mb-2">
            <i class="mdi mdi-shield-check-outline"></i> Info / Tips
          </h6>

          <ul class="mb-0 pl-3">
            <li>Scan QR kartu karyawan.</li>
            <li>Setelah QR terbaca, sistem otomatis membuka kamera selfie.</li>
            <li>Foto selfie wajib diambil sebelum menyimpan absensi.</li>
            <li>Mode <b>Check-in</b> untuk jam masuk, <b>Checkout</b> untuk jam pulang.</li>
            <li>Pastikan folder <code>uploads/absensi/karyawan</code> bisa ditulis.</li>
          </ul>
        </div>
      </div>

      <div class="card shadow-sm mt-3">
        <div class="card-body">
          <h6>Alur</h6>

          <div>
            <span class="badge-soft">1</span> Scan QR
          </div>

          <div class="mt-2">
            <span class="badge-soft">2</span> Deteksi karyawan
          </div>

          <div class="mt-2">
            <span class="badge-soft">3</span> Foto selfie
          </div>

          <div class="mt-2">
            <span class="badge-soft">4</span> Simpan absensi
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal Selfie -->
<div class="modal fade" id="modalSelfie" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static" data-keyboard="false">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">

      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title text-white">Foto Selfie Absensi</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" id="btnCloseSelfie">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <div class="modal-body">
        <div class="row">

          <div class="col-md-6">
            <video id="selfieVideo" class="selfie-preview" autoplay muted playsinline></video>
            <canvas id="selfieCanvas" class="selfie-canvas"></canvas>
            <img id="selfiePhoto" class="selfie-photo" alt="Foto Selfie">
          </div>

          <div class="col-md-6 mt-3 mt-md-0">
            <div class="alert alert-light border">
              <div><b>Nama</b>: <span id="infoNama">-</span></div>
              <div><b>Kode</b>: <span id="infoKode">-</span></div>
              <div><b>Jabatan</b>: <span id="infoJabatan">-</span></div>
              <div><b>Mode</b>: <span id="infoMode">-</span></div>
            </div>

            <div class="d-flex flex-wrap" style="gap:.5rem">
              <button type="button" class="btn btn-primary" id="btnAmbilSelfie">Ambil Foto</button>
              <button type="button" class="btn btn-warning" id="btnUlangSelfie" disabled>Ulang Foto</button>
              <button type="button" class="btn btn-success" id="btnSimpanAbsen" disabled>Simpan Absensi</button>
            </div>

            <small class="text-dark d-block mt-2">
              Pastikan wajah terlihat jelas sebelum klik Simpan Absensi.
            </small>
          </div>

        </div>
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
  if (kind === 'checkin') playTone(880,180);
  else if (kind === 'checkout') playTone(523.25,180);
  else if (kind === 'error') playTone(200,220);
}
</script>

<!-- ZXing -->
<script src="<?php echo base_url('assets/js/zxing-browser.min.js'); ?>"></script>

<script>
(function(){
  const { BrowserMultiFormatReader, BrowserCodeReader } = window.ZXingBrowser || {};

  if (!BrowserMultiFormatReader) {
    console.error('ZXingBrowser tidak ditemukan. Pastikan zxing-browser.min.js termuat.');
    return;
  }

  const video        = document.getElementById('video');
  const wrap         = document.getElementById('cameraWrap');
  const cameraHome   = document.getElementById('cameraHome');
  const btnExitFs    = document.getElementById('btnExitFs');
  const btnTorchFS   = document.getElementById('btnTorchFS');
  const resultBox    = document.getElementById('resultBox');
  const resultText   = document.getElementById('resultText');
  const btnStart     = document.getElementById('btnStart');
  const btnStop      = document.getElementById('btnStop');
  const btnFull      = document.getElementById('btnFull');
  const btnFlip      = document.getElementById('btnFlip');
  const btnTorch     = document.getElementById('btnTorch');
  const cameraSelect = document.getElementById('cameraSelect');
  const kodeManual   = document.getElementById('kodeManual');
  const btnManual    = document.getElementById('btnManual');

  const selfieVideo  = document.getElementById('selfieVideo');
  const selfieCanvas = document.getElementById('selfieCanvas');
  const selfiePhoto  = document.getElementById('selfiePhoto');
  const btnAmbilSelfie = document.getElementById('btnAmbilSelfie');
  const btnUlangSelfie = document.getElementById('btnUlangSelfie');
  const btnSimpanAbsen = document.getElementById('btnSimpanAbsen');
  const btnCloseSelfie = document.getElementById('btnCloseSelfie');

  const reader       = new BrowserMultiFormatReader();

  let running        = false;
  let controlsObj    = null;
  let currentStream  = null;
  let torchTrack     = null;
  let facing         = 'environment';
  let __placeholder  = null;
  let selfieStream   = null;
  let activeKaryawan = null;
  let activeMode     = 'checkin';
  let fotoBase64     = '';

  function swalFire(opts){
    if (window.Swal) return Swal.fire(opts);

    alert(opts.text || opts.html || opts.title || 'Info');
    return Promise.resolve({isConfirmed:true});
  }

  function showResult(s){
    resultText.textContent = s;
    resultBox.classList.remove('d-none');
  }

  function getScanMode(){
    const el = document.querySelector('input[name="scanMode"]:checked');
    return el ? el.value : 'checkin';
  }

  function sanitizeKode(raw){
  return (raw || '').trim();
}

  function setMirror(isFront){
    video.style.transform = isFront ? 'scaleX(-1)' : 'none';
  }

  function disableTorchUI(){
    wrap.classList.remove('torch-ready');

    btnTorch.disabled = true;
    btnTorch.style.visibility = 'hidden';

    btnTorchFS.style.opacity = '0.4';
    btnTorchFS.style.pointerEvents = 'none';

    torchTrack = null;
  }

  function setupTorchUI(){
    const stream = video.srcObject;

    if (!stream){
      disableTorchUI();
      return;
    }

    const track = stream.getVideoTracks()[0];

    if (!track){
      disableTorchUI();
      return;
    }

    const caps = (track.getCapabilities && track.getCapabilities()) || {};
    let supported = false;

    if (caps.torch) {
      supported = true;
    } else if (
      caps.fillLightMode &&
      Array.isArray(caps.fillLightMode) &&
      (caps.fillLightMode.includes('flash') || caps.fillLightMode.includes('torch'))
    ) {
      supported = true;
    }

    if (supported) {
      torchTrack = track;
      wrap.classList.add('torch-ready');

      btnTorch.disabled = false;
      btnTorch.style.visibility = 'visible';

      btnTorchFS.style.opacity = '1';
      btnTorchFS.style.pointerEvents = 'auto';
    } else {
      disableTorchUI();
    }

    try {
      track.applyConstraints({ advanced: [{ focusMode: 'continuous' }] });
    } catch(e){}
  }

  function toggleTorch(){
    try{
      if (!torchTrack) return;

      const cur = torchTrack.getSettings && torchTrack.getSettings().torch;
      torchTrack.applyConstraints({ advanced:[{torch: !cur}] });
    }catch(e){
      console.warn('toggleTorch gagal:', e);
    }
  }

  async function ensureLabels(){
    try {
      await navigator.mediaDevices.getUserMedia({video:true, audio:false});
    } catch(e){}
  }

  async function listCameras(){
    await ensureLabels();

    let devices = [];

    if (BrowserCodeReader?.listVideoInputDevices) {
      devices = await BrowserCodeReader.listVideoInputDevices();
    } else if (navigator.mediaDevices?.enumerateDevices) {
      devices = (await navigator.mediaDevices.enumerateDevices()).filter(d=>d.kind==='videoinput');
    }

    let backGuess = devices.find(d => /back|rear|environment/i.test(d.label || ''));

    if (!backGuess && devices.length > 1) {
      backGuess = devices[devices.length - 1];
    }

    cameraSelect.innerHTML = '';

    devices.forEach((d,i)=>{
      const opt = document.createElement('option');
      opt.value = d.deviceId || '';
      opt.textContent = d.label || `Kamera ${i+1}`;
      cameraSelect.appendChild(opt);
    });

    if (backGuess) {
      cameraSelect.value = backGuess.deviceId || '';
    } else if (devices[0]) {
      cameraSelect.value = devices[0].deviceId || '';
    }

    return devices;
  }

  function buildBaseConstraints({ deviceId, prefFacing } = {}){
    const highRes = {
      audio:false,
      video:{
        width:{ ideal:1920 },
        height:{ ideal:1080 },
        frameRate:{ ideal:30, max:60 }
      }
    };

    if (deviceId) {
      highRes.video.deviceId = { exact: deviceId };
    } else {
      highRes.video.facingMode = { ideal: (prefFacing || facing) };
    }

    return highRes;
  }

  async function startWithConstraints(cons){
    controlsObj = await reader.decodeFromConstraints(cons, video, (res, err)=>{
      if (res && res.text) {
        const codeText = (res.text || '').trim();
        stopScan();
        handleCode(codeText);
      }
    });

    currentStream = video.srcObject || null;

    wrap.classList.add('live','scan-active');

    btnStop.disabled  = false;
    btnStart.disabled = true;

    btnFull.classList.remove('d-none');
    btnExitFs.classList.add('d-none');

    const isFrontNow =
      (cons.video && cons.video.facingMode && /user/i.test(cons.video.facingMode.ideal||'')) ||
      (facing === 'user');

    setMirror(isFrontNow);
    setupTorchUI();
  }

  async function startScan(deviceId){
    running = true;

    const tries = [];

    if (deviceId) {
      tries.push(buildBaseConstraints({ deviceId }));
    }

    tries.push(buildBaseConstraints({ prefFacing:'environment' }));

    tries.push({
      audio:false,
      video:{
        width:{ ideal:1280 },
        height:{ ideal:720 },
        frameRate:{ ideal:30, max:60 },
        facingMode:{ ideal:'environment' }
      }
    });

    tries.push({
      audio:false,
      video:{
        width:{ ideal:640 },
        height:{ ideal:480 },
        facingMode:{ ideal:'environment' }
      }
    });

    tries.push({
      audio:false,
      video:true
    });

    let lastErr = null;

    for (let i=0;i<tries.length;i++) {
      try {
        await startWithConstraints(tries[i]);
        return;
      } catch(err) {
        console.warn('getUserMedia/decode gagal:', err.name, err.message, 'constraint:', err.constraint, tries[i]);
        lastErr = err;
      }
    }

    running = false;

    btnStart.disabled = false;
    btnStop.disabled = true;

    exitFullscreen();

    const name = lastErr && lastErr.name;
    const msg = lastErr && lastErr.message;

    showResult(
      (name==='NotAllowedError')
        ? 'Akses kamera ditolak. Cek izin situs di address bar.'
        : (name==='NotFoundError')
          ? 'Kamera tidak ditemukan.'
          : (name==='NotReadableError')
            ? 'Kamera sedang dipakai aplikasi lain.'
            : (name==='OverconstrainedError')
              ? 'Kamera yang diminta tidak tersedia. Coba pilih kamera lain.'
              : (name==='SecurityError')
                ? 'Butuh HTTPS atau halaman tidak dibatasi iframe/policy.'
                : ('Gagal buka kamera: ' + (msg || name || 'tidak diketahui'))
    );
  }

  function stopScan(){
    btnStop.disabled = true;
    btnStart.disabled = false;
    running = false;

    if (controlsObj && controlsObj.stop) {
      try { controlsObj.stop(); } catch(_){}
    }

    controlsObj = null;

    try{
      const s = video.srcObject;

      if (s && s.getTracks) {
        s.getTracks().forEach(t => t.stop());
      }
    }catch(_){}

    video.srcObject = null;

    if (currentStream && currentStream.getTracks) {
      currentStream.getTracks().forEach(t=>t.stop());
    }

    currentStream = null;

    wrap.classList.remove('live','scan-active','torch-ready');

    btnFull.classList.add('d-none');

    disableTorchUI();
    exitFullscreen();
  }

  function enterFullscreen(){
    if (!cameraHome) return;

    if (!__placeholder) {
      __placeholder = document.createElement('div');
      __placeholder.id = 'cameraWrapPlaceholderTmp';
    }

    if (!__placeholder.parentNode && wrap.parentNode === cameraHome) {
      cameraHome.insertBefore(__placeholder, wrap);
    }

    document.body.appendChild(wrap);

    wrap.classList.add('fullscreen-scan','is-fs');
    document.body.classList.add('scan-lock');
    btnExitFs.classList.remove('d-none');
  }

  function exitFullscreen(){
    const wasFullscreen =
      wrap.classList.contains('fullscreen-scan') ||
      document.body.classList.contains('scan-lock');

    wrap.classList.remove('fullscreen-scan','is-fs');
    document.body.classList.remove('scan-lock');
    btnExitFs.classList.add('d-none');

    if (!wasFullscreen) {
      return;
    }

    if (cameraHome) {
      if (__placeholder && __placeholder.parentNode === cameraHome) {
        cameraHome.replaceChild(wrap, __placeholder);
      } else if (wrap.parentNode !== cameraHome) {
        cameraHome.appendChild(wrap);
      }
    }
  }

  function toggleFullscreen(){
    if (wrap.classList.contains('fullscreen-scan')) {
      exitFullscreen();
    } else {
      enterFullscreen();
    }
  }

  function handleCode(raw){
    initAudio();

    const kode = sanitizeKode(raw);

    if (!kode) {
      sfx('error');

      swalFire({
        icon:'error',
        title:'Kode tidak valid',
        text:'Tidak ada isi yang dapat diproses.'
      }).then(()=>startScan(cameraSelect.value || null));

      return;
    }

    activeMode = getScanMode();

    showResult('QR terbaca. Memeriksa data karyawan...');

    const params = new URLSearchParams();
    params.set('kode', kode);

    <?php if (config_item('csrf_protection')): ?>
    params.set('<?= $CI->security->get_csrf_token_name() ?>','<?= $CI->security->get_csrf_hash() ?>');
    <?php endif; ?>

    fetch('<?= site_url('admin_scan_absen/cek_qr') ?>', {
      method:'POST',
      headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},
      body:params.toString(),
      credentials:'same-origin'
    })
    .then(r=>r.json())
    .then(j=>{
      if (!j.ok) {
        sfx('error');

        return swalFire({
          icon:'error',
          title:'Gagal',
          html:j.msg || 'Karyawan tidak ditemukan'
        }).then(()=>startScan(cameraSelect.value || null));
      }

      activeKaryawan = j.data || null;

      sfx(activeMode === 'checkout' ? 'checkout' : 'checkin');

      openSelfieModal(activeKaryawan, activeMode);
    })
    .catch(err=>{
      sfx('error');

      swalFire({
        icon:'error',
        title:'Error jaringan',
        text:err.message || String(err)
      }).then(()=>startScan(cameraSelect.value || null));
    });
  }

  async function openSelfieModal(k, mode){
    fotoBase64 = '';

    document.getElementById('infoNama').textContent = k.nama || '-';
    document.getElementById('infoKode').textContent = k.kode_karyawan || k.kode || '-';
    document.getElementById('infoJabatan').textContent = k.jabatan || '-';
    document.getElementById('infoMode').textContent = mode === 'checkout' ? 'Checkout / Pulang' : 'Check-in / Masuk';

    selfiePhoto.style.display = 'none';
    selfiePhoto.src = '';

    selfieVideo.style.display = 'block';

    btnAmbilSelfie.disabled = false;
    btnUlangSelfie.disabled = true;
    btnSimpanAbsen.disabled = true;

    $('#modalSelfie').modal('show');

    await startSelfieCamera();
  }

  async function startSelfieCamera(){
    stopSelfieCamera();

    try{
      selfieStream = await navigator.mediaDevices.getUserMedia({
        audio:false,
        video:{
          width:{ ideal:1280 },
          height:{ ideal:720 },
          facingMode:{ ideal:'user' }
        }
      });
    }catch(e){
      try{
        selfieStream = await navigator.mediaDevices.getUserMedia({
          audio:false,
          video:true
        });
      }catch(err){
        swalFire({
          icon:'error',
          title:'Kamera selfie gagal',
          text:(err.name || '') + ' - ' + (err.message || '')
        });

        return;
      }
    }

    selfieVideo.srcObject = selfieStream;

    try{
      await selfieVideo.play();
    }catch(e){}
  }

  function stopSelfieCamera(){
    if (selfieStream && selfieStream.getTracks) {
      selfieStream.getTracks().forEach(t=>t.stop());
    }

    selfieStream = null;
    selfieVideo.srcObject = null;
  }

  function ambilSelfie(){
    const w = selfieVideo.videoWidth || 640;
    const h = selfieVideo.videoHeight || 480;

    selfieCanvas.width = w;
    selfieCanvas.height = h;

    const ctx = selfieCanvas.getContext('2d');

    ctx.drawImage(selfieVideo, 0, 0, w, h);

    fotoBase64 = selfieCanvas.toDataURL('image/jpeg', 0.86);

    selfiePhoto.src = fotoBase64;
    selfiePhoto.style.display = 'block';

    selfieVideo.style.display = 'none';

    btnAmbilSelfie.disabled = true;
    btnUlangSelfie.disabled = false;
    btnSimpanAbsen.disabled = false;

    stopSelfieCamera();
  }

  function simpanAbsen(){
    if (!activeKaryawan || !activeKaryawan.id_karyawan) {
      swalFire({
        icon:'error',
        title:'Data karyawan kosong'
      });

      return;
    }

    if (!fotoBase64) {
      swalFire({
        icon:'warning',
        title:'Ambil foto dulu'
      });

      return;
    }

    btnSimpanAbsen.disabled = true;
    btnSimpanAbsen.textContent = 'Menyimpan...';

    const params = new URLSearchParams();

    params.set('id_karyawan', activeKaryawan.id_karyawan);
    params.set('mode', activeMode);
    params.set('foto_base64', fotoBase64);

    <?php if (config_item('csrf_protection')): ?>
    params.set('<?= $CI->security->get_csrf_token_name() ?>','<?= $CI->security->get_csrf_hash() ?>');
    <?php endif; ?>

    fetch('<?= site_url('admin_scan_absen/simpan_absen') ?>', {
      method:'POST',
      headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},
      body:params.toString(),
      credentials:'same-origin'
    })
    .then(r=>r.json())
    .then(j=>{
      btnSimpanAbsen.disabled = false;
      btnSimpanAbsen.textContent = 'Simpan Absensi';

      if (!j.ok) {
        sfx('error');

        return swalFire({
          icon:'error',
          title:'Gagal Simpan',
          html:j.msg || 'Absensi gagal disimpan'
        });
      }

      const d = j.data || {};

      $('#modalSelfie').modal('hide');

      stopSelfieCamera();

      sfx(activeMode === 'checkout' ? 'checkout' : 'checkin');

      swalFire({
        icon:'success',
        title: activeMode === 'checkout' ? 'Checkout Berhasil' : 'Check-in Berhasil',
        html:
          `<div class="text-left">
            <div>Nama: <b>${d.nama || activeKaryawan.nama || '-'}</b></div>
            <div>Kode: <code>${d.kode_karyawan || activeKaryawan.kode_karyawan || '-'}</code></div>
            <div>Jam Masuk: <b>${d.jam_masuk || '-'}</b></div>
            <div>Jam Pulang: <b>${d.jam_pulang || '-'}</b></div>
            ${j.already ? '<div class="text-warning mt-2"><small>Data ini sudah pernah tersimpan.</small></div>' : ''}
          </div>`,
        confirmButtonText:'Scan Lagi'
      }).then(()=>startScan(cameraSelect.value || null));
    })
    .catch(err=>{
      btnSimpanAbsen.disabled = false;
      btnSimpanAbsen.textContent = 'Simpan Absensi';

      sfx('error');

      swalFire({
        icon:'error',
        title:'Error jaringan',
        text:err.message || String(err)
      });
    });
  }

  video.addEventListener('dblclick', toggleFullscreen);

  btnExitFs.addEventListener('click', exitFullscreen);

  document.addEventListener('keydown', (e)=>{
    if (e.key === 'Escape') exitFullscreen();

    if (e.key && e.key.toLowerCase() === 'f') {
      toggleFullscreen();
    }
  });

  btnStart.addEventListener('click', async ()=>{
    initAudio();

    if (!(window.isSecureContext || ['localhost','127.0.0.1'].includes(location.hostname))) {
      showResult('Akses kamera butuh HTTPS atau localhost.');
      return;
    }

    await listCameras();

    const devId = cameraSelect.value || null;

    stopScan();

    await startScan(devId);
  });

  btnStop.addEventListener('click', stopScan);

  btnFull.addEventListener('click', toggleFullscreen);

  btnTorch.addEventListener('click', toggleTorch);

  btnTorchFS.addEventListener('click', toggleTorch);

  btnFlip.addEventListener('click', ()=>{
    initAudio();

    facing = (facing === 'environment' ? 'user' : 'environment');

    setMirror(facing === 'user');

    stopScan();

    startScan(null);
  });

  cameraSelect.addEventListener('change', ()=>{
    if (running) {
      const devId = cameraSelect.value || null;

      stopScan();

      startScan(devId);
    }
  });

  btnManual.addEventListener('click', ()=>{
    initAudio();

    stopScan();

    handleCode(kodeManual.value);
  });

  kodeManual.addEventListener('keydown', (e)=>{
    if (e.key === 'Enter') {
      initAudio();

      stopScan();

      handleCode(kodeManual.value);
    }
  });

  btnAmbilSelfie.addEventListener('click', ambilSelfie);

  btnUlangSelfie.addEventListener('click', ()=>{
    fotoBase64 = '';

    selfiePhoto.style.display = 'none';
    selfieVideo.style.display = 'block';

    btnAmbilSelfie.disabled = false;
    btnUlangSelfie.disabled = true;
    btnSimpanAbsen.disabled = true;

    startSelfieCamera();
  });

  btnSimpanAbsen.addEventListener('click', simpanAbsen);

  btnCloseSelfie.addEventListener('click', ()=>{
    stopSelfieCamera();

    startScan(cameraSelect.value || null);
  });

  $('#modalSelfie').on('hidden.bs.modal', function(){
    stopSelfieCamera();
  });

  (async ()=>{
    try {
      await listCameras();
    } catch(_){}
  })();
})();
</script>