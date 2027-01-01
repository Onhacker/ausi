// Pemberitahuan Gmail saja. Keputusan menerima pembayaran tetap pada kasir.
(function (w, d) {
  'use strict';
  const panel = d.getElementById('qris-voice');
  if (!panel) return;

  const toggle = d.getElementById('qris-voice-toggle');
  const test = d.getElementById('qris-voice-test');
  const replay = d.getElementById('qris-voice-replay');
  const status = d.getElementById('qris-voice-status');
  const indicator = d.getElementById('qris-voice-indicator');
  const synth = w.speechSynthesis;
  const prefix = 'ausi.qris.';
  const preference = prefix + 'enabled';
  const seenKey = prefix + 'announced';
  const cursorKey = prefix + 'poll';
  const storageError = 'Izinkan penyimpanan browser untuk mengaktifkan suara QRIS.';
  let enabled = false;
  let cursor = null;
  let last = null;
  let speaking = false;
  const waiting = new Map();

  function unavailable(message) {
    status.textContent = message;
    toggle.disabled = test.disabled = replay.disabled = true;
    enabled = false;
    render();
  }

  function render() {
    toggle.setAttribute('aria-pressed', String(enabled));
    toggle.textContent = enabled ? 'Nonaktifkan' : 'Aktifkan';
    replay.disabled = !enabled || !last;
    indicator.hidden = !enabled;
    panel.classList.toggle('is-on', enabled);
  }

  if (!synth || !w.SpeechSynthesisUtterance) {
    unavailable('Browser ini belum mendukung suara. Notifikasi email tetap tersedia.');
    return;
  }

  // Angka dibaca sebagai rupiah utuh agar pemisah ribuan dan kode unik tidak keliru.
  const words = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
  function terbilang(n) {
    if (n < 12) return words[n];
    if (n < 20) return words[n - 10] + ' belas';
    const [scale, unit] = [[1e9, 'miliar'], [1e6, 'juta'], [1000, 'ribu'], [100, 'ratus'], [10, 'puluh']]
      .find(([value]) => n >= value);
    const count = Math.floor(n / scale);
    const part = count === 1 && (scale === 100 || scale === 1000)
      ? 'se' + unit : terbilang(count) + ' ' + unit;
    return part + (n % scale ? ' ' + terbilang(n % scale) : '');
  }

  function speak(text, onFailure) {
    function failed(e) {
      speaking = false;
      if (e.error !== 'canceled' && e.error !== 'interrupted') {
        status.textContent = 'Suara belum diputar. Coba Tes suara dan periksa suara Indonesia di perangkat.';
        if (onFailure && enabled) onFailure(e);
      }
    }
    try {
      const line = new w.SpeechSynthesisUtterance(text);
      line.lang = 'id-ID';
      const voices = synth.getVoices().filter(v => /^id([-_]|$)/i.test(v.lang));
      if (voices.length) line.voice = voices.find(v => v.localService) || voices[0];
      line.rate = 0.97;
      line.onend = () => { speaking = synth.speaking || synth.pending; };
      line.onerror = failed;
      speaking = true;
      // Gunakan antrean bawaan browser agar dua transaksi tidak saling memotong.
      synth.speak(line);
    } catch (err) { failed(err); }
  }

  function setEnabled(value) {
    enabled = value;
    if (!value) {
      last = null;
      waiting.clear();
    }
    if (!value && speaking) {
      synth.cancel();
      speaking = false;
    }
    render();
    status.textContent = value
      ? 'Suara QRIS aktif otomatis di browser ini. Tetap verifikasi pembayaran di bank.'
      : 'Suara nonaktif. Verifikasi kasir tetap manual.';
  }

  try {
    // Browser baru langsung aktif. Hanya pilihan Nonaktifkan yang mematikan suara.
    setEnabled(w.localStorage.getItem(preference) !== '0');
    const saved = JSON.parse(w.sessionStorage.getItem(cursorKey) || 'null');
    if (enabled && saved && Date.now() - saved.at < 90000 && Number.isSafeInteger(saved.id)) cursor = saved.id;
  } catch (_) {
    unavailable(storageError);
    return;
  }

  toggle.addEventListener('click', () => {
    try {
      w.localStorage.setItem(preference, enabled ? '0' : '1');
    } catch (_) { unavailable(storageError); return; }
    setEnabled(!enabled);
    if (enabled) speak('Suara notifikasi kris aktif.');
  });
  w.addEventListener('storage', e => {
    if (e.key === preference || e.key === null) setEnabled(e.newValue !== '0');
  });
  test.addEventListener('click', () => {
    status.textContent = 'Tes suara Rp23.099 · Tidak ada transaksi.';
    speak('Tes suara kris. Contoh, ' + terbilang(23099) + ' rupiah.');
  });
  replay.addEventListener('click', () => {
    if (!last) return;
    waiting.delete(last.key);
    speak('Pengulangan. ' + last.text);
  });

  // Sebagian browser menahan audio sampai kasir berinteraksi dengan halaman.
  // Coba sekali saat interaksi biasa, tanpa membacakan notifikasi yang sudah lama.
  function resumeVoice(e) {
    if (!enabled || !waiting.size || e.repeat || e.target === toggle ||
        e.target === replay || e.target === test) return;
    const now = Date.now();
    for (const [key, item] of waiting) {
      waiting.delete(key);
      if (now - item.at < 60000) {
        item.show();
        speak(item.text, item.warn);
      }
    }
  }
  w.addEventListener('click', resumeVoice, true);
  w.addEventListener('keydown', resumeVoice, true);

  function announce(event, notify) {
    if (!enabled) return;
    const source = event.source === 'pos' ? 'POS' : 'Biliar';
    const amount = 'Rp' + event.amount.toLocaleString('id-ID');
    const title = 'Email QRIS · ' + source + ' · ' + amount;
    const text = 'Notifikasi kris untuk ' + (source === 'POS' ? 'kafe' : 'biliar') +
      '. ' + terbilang(event.amount) + ' rupiah. Silakan verifikasi.';
    last = {key: event.key, text};
    replay.disabled = false;
    const show = () => {
      status.textContent = title + ' · Periksa di bank sebelum melunasi.';
      notify(title, 'Periksa pembayaran di bank sebelum menandai lunas.', 'info');
    };
    const warn = () => notify(title, 'Suara belum diputar. Buka Cek Trx QRIS untuk mengulang dan verifikasi di bank.', 'warn');
    show();
    speak(text, err => {
      if (err.error !== 'not-allowed' && err.name !== 'NotAllowedError') return warn();
      const message = 'Suara belum diputar. Browser menunggu interaksi. Tetap verifikasi di bank.';
      status.textContent = title + ' · ' + message;
      notify(title, message, 'warn');
      const item = {text, at: Date.now(), show, warn};
      waiting.set(event.key, item);
      w.setTimeout(() => {
        if (waiting.get(event.key) === item) waiting.delete(event.key);
      }, 60000);
    });
  }

  // Kunci lintas tab pada origin ini. Hanya sidik referensi disimpan, bukan isi email.
  async function once(event, notify) {
    if (!Number.isSafeInteger(event.amount) || event.amount < 1 || event.amount > 2147483647 ||
        !['pos', 'billiard'].includes(event.source) || !/^[a-f0-9]{64}$/.test(event.key)) return;
    const claim = () => {
      if (!enabled) return;
      const now = Date.now();
      const seen = JSON.parse(w.localStorage.getItem(seenKey) || '{}');
      for (const key of Object.keys(seen)) if (now - seen[key] > 86400000) delete seen[key];
      if (seen[event.key]) return;
      seen[event.key] = now;
      w.localStorage.setItem(seenKey, JSON.stringify(seen));
      announce(event, notify);
    };
    if (w.navigator.locks) await w.navigator.locks.request(seenKey, claim);
    else claim();
  }

  w.AusiQris = {
    params(query) {
      if (enabled && cursor !== null) query.voice_since = cursor;
    },
    async receive(res, notify) {
      const voice = res.voice;
      // Pada pembukaan pertama tetapkan garis awal, termasuk jika inbox kosong.
      const next = voice ? voice.cursor : res.meta.latest_id;
      if (!Number.isSafeInteger(next) || next < 0) return;
      try {
        if (enabled && voice) {
          // Bila dua tab memeriksa bersamaan, beri kesempatan tab kasir yang terlihat.
          if (d.hidden && voice.events.length) await new Promise(resolve => w.setTimeout(resolve, 1500));
          for (const event of voice.events) await once(event, notify);
        }
        cursor = next;
        if (enabled) w.sessionStorage.setItem(cursorKey, JSON.stringify({id:cursor, at:Date.now()}));
        else w.sessionStorage.removeItem(cursorKey);
      } catch (_) { unavailable(storageError); }
    }
  };
})(window, document);
