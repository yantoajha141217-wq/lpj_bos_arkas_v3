<?php require_once 'db.php';
$db->query('CREATE TABLE IF NOT EXISTS file_arsip (
 id INT AUTO_INCREMENT PRIMARY KEY,
 judul VARCHAR(255) NOT NULL,
 keterangan VARCHAR(500) NULL,
 kategori VARCHAR(80) NOT NULL DEFAULT "Umum",
 tahun YEAR NOT NULL,
 periode VARCHAR(20) NOT NULL DEFAULT "Tahunan",
 tanggal DATE NULL,
 file_name VARCHAR(255) NOT NULL,
 original_name VARCHAR(255) NULL,
 file_type VARCHAR(100) NULL,
 file_size INT NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
echo $db->error ? 'ERR: '.$db->error : 'OK';
