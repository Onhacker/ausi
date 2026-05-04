MODUL ADMIN_SCAN_ABSEN
======================

Fungsi:
- Scan QR karyawan menggunakan kamera laptop.
- Deteksi karyawan berdasarkan qr_token / kode_karyawan dari tabel karyawan.
- Setelah QR terbaca, sistem membuka kamera selfie.
- Foto selfie wajib diambil sebelum simpan check-in / checkout.
- Menyimpan jam masuk, jam pulang, foto masuk, foto pulang, status terlambat, dan status pulang cepat.

Cara pasang:
1. Extract folder admin_scan_absen ke:
   application/modules/admin_scan_absen/

2. Import SQL:
   application/modules/admin_scan_absen/sql/admin_scan_absen.sql

3. Buat folder upload:
   uploads/absensi/karyawan/

4. Permission Mac/Linux:
   chmod -R 775 uploads/absensi

5. Pastikan file ZXing tersedia:
   assets/js/zxing-browser.min.js

   Jika belum ada, download library ZXing Browser lalu simpan dengan nama tersebut.

6. Akses modul:
   http://localhost/nama_project/admin_scan_absen

Catatan penting:
- Kamera browser hanya aktif pada HTTPS atau localhost.
- Jika akses dari IP LAN seperti http://192.168.x.x, Chrome biasanya memblokir kamera.
- QR dari modul admin_karyawan harus berisi qr_token atau kode_karyawan.

UPDATE FIX KAMERA NOTALLOWEDERROR
- View tidak lagi meminta izin kamera saat halaman pertama kali dibuka.
- Izin kamera hanya diminta setelah user klik tombol Mulai.
- Jika muncul NotAllowedError, reset izin kamera pada ikon gembok/kamera di kiri URL lalu refresh.
- Di macOS, cek System Settings > Privacy & Security > Camera, lalu izinkan Chrome/Safari.


FIX Permissions-Policy Camera
=============================
Jika muncul error:
[Violation] Permissions policy violation: camera is not allowed in this document

Cek hal berikut:
1. Pastikan halaman scanner tidak dibuka di iframe. Jika harus iframe, gunakan:
   <iframe src=".../admin_scan_absen" allow="camera; fullscreen"></iframe>

2. Cek header response di DevTools > Network > admin_scan_absen > Headers.
   Jangan ada:
   Permissions-Policy: camera=()

   Gunakan:
   Permissions-Policy: camera=(self), microphone=(), geolocation=()

3. Jika memakai Apache/.htaccess, contoh:
   Header always set Permissions-Policy "camera=(self), microphone=(), geolocation=()"

4. Jika memakai Nginx, contoh:
   add_header Permissions-Policy "camera=(self), microphone=(), geolocation=()" always;

5. Jika header global di Admin_Controller/MY_Controller/hook mengirim camera=(), hapus/ganti di sana.
