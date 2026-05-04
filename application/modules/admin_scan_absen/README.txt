MODUL: admin_scan_absen

Alur:
1. Admin membuka admin_scan_absen.
2. Klik Mulai untuk membuka scanner QR.
3. Scan QR kartu karyawan.
4. Sistem menampilkan modal selfie.
5. Klik Ambil Foto.
6. Klik Simpan Absensi.

Syarat:
- Tabel karyawan dari modul admin_karyawan sudah ada.
- Kolom karyawan minimal: id, kode_karyawan, nama, jabatan, no_hp, qr_token, status.
- Import sql/admin_scan_absen.sql.
- File assets/js/zxing-browser.min.js harus tersedia seperti modul admin_scan yang sudah berjalan.
- Folder uploads/absensi/karyawan harus bisa ditulis.

Folder upload:
mkdir -p uploads/absensi/karyawan
chmod -R 775 uploads/absensi

URL:
http://localhost/ausi/admin_scan_absen

Catatan:
Versi ini disesuaikan dengan pola modul admin_scan yang sudah berjalan.
Tidak ada header Permissions-Policy tambahan di controller.
