LPJ BOS - ARKAS STYLE V3
========================

PENTING
Versi ini menggunakan layout aplikasi administrasi bergaya ARKAS: sidebar biru, topbar putih, menu Perencanaan, Penatausahaan, Pelaporan, Dokumen dan Pengaturan. Ini adalah aplikasi mandiri untuk kebutuhan administrasi sekolah, bukan aplikasi ARKAS resmi.

INSTALASI
1. Ekstrak folder ini ke C:\xampp\htdocs\lpj_bos_arkas_v3
2. Jalankan Apache dan MySQL pada XAMPP.
3. Buka http://localhost/phpmyadmin
4. Import file database.sql ke MySQL.
5. Buka http://localhost:8080/lpj_bos_arkas_v3/login.php  (port 8080 sesuai konfigurasi Apache XAMPP di komputer ini)
6. Login awal: admin / admin123

MENU
- Beranda / Dashboard
- Perencanaan: RKAS/Kertas Kerja, Perubahan Anggaran
- Penatausahaan: BKU, Pembantu Bank, Kas Tunai, Pembantu Pajak, Bukti Transaksi
- Pelaporan: Realisasi Anggaran, Laporan Dana, Rekap Pajak
- Dokumen: Surat Pesanan, Invoice, Proforma Invoice, Kwitansi, SPT, SPPD, Tanda Terima, SPK, Surat Keterangan Pegawai
- Pengaturan: Data Pegawai, Profil & Kop Sekolah, Backup Database

DOKUMEN
- Pembeli: nama, alamat/jalan, tempat, HP, NPWP
- Penjual: nama, alamat/jalan, tempat, HP, NPWP
- Nomor surat, tanggal, judul/catatan, tempat
- Daftar barang/jasa: volume, satuan, harga, jumlah dan keterangan
- Total otomatis dan terbilang
- Upload maksimal 10 foto/dokumen
- Cetak A4 / Simpan sebagai PDF dari dialog cetak browser

TROUBLESHOOTING
- Pastikan MySQL aktif.
- Pastikan database.sql sudah diimport ke database lpj_bos.
- Bila port MySQL bukan 3306, ubah koneksi di db.php.
- Di komputer ini Apache berjalan di port 8080, jadi semua URL memakai :8080.
- Bila upload foto gagal, periksa hak akses folder uploads/photos dan ukuran upload PHP (upload_max_filesize/post_max_size).
