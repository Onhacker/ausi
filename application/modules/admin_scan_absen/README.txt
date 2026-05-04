MODUL: admin_scan_absen

Alur:
Scan QR karyawan -> deteksi karyawan -> kamera selfie -> ambil foto -> simpan check-in/checkout.

Cara pasang:
1. Copy folder admin_scan_absen ke:
   application/modules/admin_scan_absen/

2. Import SQL:
   application/modules/admin_scan_absen/sql/admin_scan_absen.sql

3. Pastikan file ZXing tersedia:
   assets/js/zxing-browser.min.js

4. Buat folder upload:
   uploads/absensi/karyawan/

5. Permission Mac/Linux:
   chmod -R 775 uploads/absensi

6. Akses:
   http://localhost/ausi/admin_scan_absen

Catatan:
- Scanner mengikuti pola modul admin_scan/scan_qr yang sudah berjalan.
- Controller mengirim header:
  Permissions-Policy: camera=(self)
  Feature-Policy: camera 'self'
- Jika kamera tetap ditolak, buka langsung sebagai top-level page, jangan lewat iframe.
