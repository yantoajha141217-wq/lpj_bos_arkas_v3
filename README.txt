LPJ BOS - ARKAS STYLE V3
========================

PENTING
Versi ini menggunakan layout aplikasi administrasi bergaya ARKAS: sidebar biru, topbar putih, menu Perencanaan, Penatausahaan, Pelaporan, Dokumen dan Pengaturan. Ini adalah aplikasi mandiri untuk kebutuhan administrasi sekolah, bukan aplikasi ARKAS resmi.

INSTALASI MULTI-PENGGUNA (XAMPP)
1. Ekstrak folder ini ke C:\xampp\htdocs\lpj_bos_arkas_v3
2. Jalankan Apache dan MySQL pada XAMPP. Konfigurasi koneksi aplikasi memakai MySQL port 8095.
3. Buka phpMyAdmin (biasanya http://localhost:8445/phpmyadmin pada XAMPP ini).
4. Import file database.sql ke MySQL.
5. Buka http://localhost:8445/lpj_bos_arkas_v3/ (port 8445 adalah port Apache).
6. Pilih Buat Akun untuk mendaftarkan pengguna. Data setiap akun tersimpan terpisah.

Jika port MySQL di XAMPP Anda berbeda, ubah default LPJ_DB_PORT di db.php atau atur environment variable LPJ_DB_PORT.

MENU
- Beranda / Dashboard
- Perencanaan: RKAS/Kertas Kerja, Perubahan Anggaran
- Penatausahaan: BKU, Pembantu Bank, Kas Tunai, Pembantu Pajak, Bukti Transaksi
- Pelaporan: Realisasi Anggaran, Laporan Dana, Rekap Pajak
- Dokumen: Surat Pesanan, Invoice, Proforma Invoice, Kwitansi, SPT, SPPD, Tanda Terima, SPK, Surat Keterangan Pegawai
- Pengaturan: Profil Akun, Profil Sekolah, Cadangkan/Pulihkan Data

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
- MySQL memakai port 8095; Apache memakai port 8445.
- Di komputer ini Apache berjalan di port 8445, jadi URL lokal memakai :8445.
- Bila upload foto gagal, periksa hak akses folder uploads/photos dan ukuran upload PHP (upload_max_filesize/post_max_size).
