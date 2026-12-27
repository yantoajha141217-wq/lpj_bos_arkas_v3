CREATE DATABASE IF NOT EXISTS lpj_bos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lpj_bos;

CREATE TABLE IF NOT EXISTS users (
 id INT AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(50) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 nama VARCHAR(100) NOT NULL,
 email VARCHAR(100) NULL,
 role VARCHAR(30) NOT NULL DEFAULT 'admin',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO users(username,password,nama,role)
VALUES ('admin','$2y$12$/kLREewQQEF/MKtpMlF6vOHpiY54LFRwlDFwLl00MpkzwmIFPbadC','Administrator','admin')
ON DUPLICATE KEY UPDATE username=username;

-- Akun dan data aplikasi untuk versi multi-pengguna berbasis server.
CREATE TABLE IF NOT EXISTS cloud_users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(50) NOT NULL UNIQUE,
 email VARCHAR(190) NOT NULL UNIQUE,
 display_name VARCHAR(100) NOT NULL,
 password_hash VARCHAR(255) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cloud_user_data (
 user_id BIGINT UNSIGNED PRIMARY KEY,
 state_json MEDIUMTEXT NOT NULL,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_cloud_user_data_user FOREIGN KEY (user_id)
  REFERENCES cloud_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
 id INT AUTO_INCREMENT PRIMARY KEY,
 setting_key VARCHAR(100) NOT NULL UNIQUE,
 setting_value TEXT NULL
);
INSERT INTO settings(setting_key,setting_value) VALUES
('nama_sekolah','UPT SD NEGERI 11 PEKUBUAN DOLOK'),('npsn',''),('kecamatan','KECAMATAN LIMAPULUH'),('kabupaten','KABUPATEN BATU BARA'),('alamat_sekolah',''),('telepon_sekolah',''),('npwp_sekolah',''),('nama_kepala','RUMONDANG HOTMAIDA, S.Pd'),('nip_kepala',''),('logo_kiri',''),('logo_kanan','')
ON DUPLICATE KEY UPDATE setting_key=VALUES(setting_key);

CREATE TABLE IF NOT EXISTS kode_belanja (
 id INT AUTO_INCREMENT PRIMARY KEY,
 kode_kegiatan VARCHAR(50) NOT NULL,
 rekening_belanja VARCHAR(100) NOT NULL,
 uraian VARCHAR(255) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS budgets (
 id INT AUTO_INCREMENT PRIMARY KEY,
 tahun YEAR NOT NULL,
 kode_kegiatan VARCHAR(50) NOT NULL,
 kegiatan VARCHAR(255) NOT NULL,
 sumber_dana VARCHAR(100) NOT NULL DEFAULT 'BOSP',
 pagu DECIMAL(18,2) NOT NULL DEFAULT 0,
 realisasi DECIMAL(18,2) NOT NULL DEFAULT 0,
 status VARCHAR(30) NOT NULL DEFAULT 'Draft',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS cash_transactions (
 id INT AUTO_INCREMENT PRIMARY KEY,
 tanggal DATE NOT NULL,
 jenis VARCHAR(20) NOT NULL,
 kode_kegiatan VARCHAR(50) NULL,
 uraian VARCHAR(255) NOT NULL,
 penerimaan DECIMAL(18,2) NOT NULL DEFAULT 0,
 pengeluaran DECIMAL(18,2) NOT NULL DEFAULT 0,
 sumber_dana VARCHAR(100) NOT NULL DEFAULT 'BOSP',
 nomor_bukti VARCHAR(100) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tax_transactions (
 id INT AUTO_INCREMENT PRIMARY KEY,
 tanggal DATE NOT NULL,
 nomor_bukti VARCHAR(100) NULL,
 uraian VARCHAR(255) NOT NULL,
 jenis_pajak VARCHAR(80) NOT NULL,
 bruto DECIMAL(18,2) NOT NULL DEFAULT 0,
 pajak DECIMAL(18,2) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS employees (
 id INT AUTO_INCREMENT PRIMARY KEY,
 nama VARCHAR(150) NOT NULL,
 nip VARCHAR(80) NULL,
 jabatan VARCHAR(100) NULL,
 unit_kerja VARCHAR(150) NULL,
 no_hp VARCHAR(50) NULL,
 alamat VARCHAR(255) NULL,
 status VARCHAR(50) DEFAULT 'Aktif'
);

CREATE TABLE IF NOT EXISTS documents (
 id INT AUTO_INCREMENT PRIMARY KEY,
 type VARCHAR(80) NOT NULL,
 nomor VARCHAR(100) NULL,
 tanggal DATE NULL,
 judul VARCHAR(255) NULL,
 photo_title VARCHAR(255) NULL,
 tempat VARCHAR(150) NULL,
 jalan VARCHAR(255) NULL,
 hp VARCHAR(50) NULL,
 npwp VARCHAR(80) NULL,
 pembeli_nama VARCHAR(150) NULL,
 pembeli_alamat VARCHAR(255) NULL,
 pembeli_tempat VARCHAR(150) NULL,
 pembeli_hp VARCHAR(50) NULL,
 pembeli_npwp VARCHAR(80) NULL,
 penjual_nama VARCHAR(150) NULL,
 penjual_alamat VARCHAR(255) NULL,
 penjual_tempat VARCHAR(150) NULL,
 penjual_hp VARCHAR(50) NULL,
 penjual_npwp VARCHAR(80) NULL,
 penerima_nama VARCHAR(150) NULL,
 penerima_nip VARCHAR(80) NULL,
 tujuan VARCHAR(255) NULL,
 dari_tempat VARCHAR(150) NULL,
 ke_tempat VARCHAR(150) NULL,
 kendaraan VARCHAR(150) NULL,
 uraian TEXT NULL,
 total DECIMAL(18,2) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS document_items (
 id INT AUTO_INCREMENT PRIMARY KEY,
 document_id INT NOT NULL,
 nama_barang VARCHAR(255) NOT NULL,
 volume DECIMAL(15,2) NOT NULL DEFAULT 0,
 satuan VARCHAR(50) NULL,
 harga DECIMAL(18,2) NOT NULL DEFAULT 0,
 jumlah DECIMAL(18,2) NOT NULL DEFAULT 0,
 keterangan VARCHAR(255) NULL,
 CONSTRAINT fk_items_document FOREIGN KEY(document_id) REFERENCES documents(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS document_photos (
 id INT AUTO_INCREMENT PRIMARY KEY,
 document_id INT NOT NULL,
 file_name VARCHAR(255) NOT NULL,
 original_name VARCHAR(255) NULL,
 uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_photos_document FOREIGN KEY(document_id) REFERENCES documents(id) ON DELETE CASCADE
);

-- Kolom foto bukti pada BKU (jalankan sekali jika tabel sudah ada):
-- ALTER TABLE cash_transactions ADD COLUMN foto VARCHAR(255) NULL AFTER nomor_bukti;
