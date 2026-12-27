# LPJ BOS versi browser statis dan multi-pengguna

Antarmuka aplikasi tersedia pada `index.html`. Fitur akun bersama dan penyimpanan lintas perangkat menggunakan `api.php` serta MySQL, sehingga harus dijalankan pada hosting yang mendukung PHP dan MySQL. GitHub Pages hanya dapat menjalankan versi statis lokal.

## Yang perlu diketahui

- Pada hosting PHP + MySQL, setiap akun memiliki data yang terpisah di database server dan dapat masuk dari perangkat mana pun.
- Password disimpan sebagai hash; koneksi database dikonfigurasi melalui environment variables dan tidak boleh dimasukkan ke repository.
- GitHub Pages tidak menjalankan PHP. Saat server tidak tersedia, pilih **Lanjutkan di Browser Ini** untuk memakai penyimpanan lokal. Data mode browser hanya tersimpan di browser/perangkat itu, tanpa akun atau sinkronisasi antarperangkat.
- Gunakan HTTPS untuk melindungi sesi akun dan data yang dikirim melalui jaringan.

## Menjalankan versi multi-pengguna

1. Gunakan hosting dengan PHP 8+, ekstensi `mysqli`, `fileinfo`, `mbstring`, dan MySQL/MariaDB.
2. Unggah aplikasi ke hosting dan import `database.sql` pada MySQL. Skrip membuat tabel `cloud_users` dan `cloud_user_data` untuk akun versi multi-pengguna.
3. Atur environment variables PHP `LPJ_DB_HOST`, `LPJ_DB_USER`, `LPJ_DB_PASSWORD`, `LPJ_DB_NAME`, dan `LPJ_DB_PORT` sesuai hosting. Kredensial database jangan ditaruh di repository.
4. Aktifkan HTTPS, lalu buka URL aplikasi dan pilih **Buat Akun**. Setiap pendaftar akan memiliki profil dan data administrasinya sendiri.

### Menjalankan dengan Docker

1. Salin `.env.example` menjadi `.env`, lalu ganti kedua password contoh dengan password acak yang kuat.
2. Jalankan `docker compose up -d --build`.
3. Buka `http://localhost:8445/`. MySQL tersedia hanya di komputer lokal pada port `8095`.

Database diinisialisasi dari `database.sql` saat volume database pertama kali dibuat. Simpan `.env` dengan aman dan jangan unggah ke repository.

File PHP lama di folder proyek menggunakan tabel bersama dan dibatasi oleh `.htaccess`; gunakan antarmuka `index.html` untuk versi multi-pengguna.

Pada XAMPP, taruh folder di `C:\\xampp\\htdocs\\lpj_bos_arkas_v3`, jalankan Apache dan MySQL (Apache pada port `8445`, MySQL pada port `8095`), import `database.sql`, lalu buka `http://localhost:8445/lpj_bos_arkas_v3/`. Ubah `LPJ_DB_PORT` bila port MySQL di XAMPP berbeda.

## Menjalankan versi statis lokal

- Cara paling cepat: buka `C:\\xampp\\htdocs\\lpj_bos_arkas_v3\\index.html` langsung dengan Chrome atau Edge.
- Pilih **Lanjutkan di Browser Ini** saat server tidak tersedia untuk menyimpan data secara lokal. Pendaftaran dan penyimpanan lintas perangkat memerlukan PHP + MySQL.

## Publikasi gratis di GitHub Pages

1. Buat repository GitHub **public** yang baru.
2. Unggah **hanya** berkas statis berikut ke root repository tersebut:
   - `index.html`
   - `404.html`
   - `.nojekyll`
   - folder `assets/github-pages.css` dan `assets/github-pages.js`

   Jangan unggah seluruh folder aplikasi ke repository publik jika terdapat data pribadi atau unggahan. GitHub Pages tetap tidak menyediakan backend PHP atau penyimpanan akun.
3. Di repository, buka **Settings → Pages**.
4. Pada **Build and deployment**, pilih **Deploy from a branch**.
5. Pilih branch `main` dan folder `/(root)`, lalu klik **Save**.
6. Tunggu proses publikasi. URL proyek biasanya berbentuk `https://NAMA-AKUN.github.io/NAMA-REPOSITORY/`.

Jika repository bernama persis `NAMA-AKUN.github.io`, alamatnya menjadi `https://NAMA-AKUN.github.io/`.

GitHub Pages menyediakan subdomain `github.io` gratis. Nama domain sendiri seperti `sekolahku.id` harus didaftarkan pada penyedia domain dan kemudian dihubungkan sebagai custom domain.

Referensi resmi: <https://docs.github.com/en/pages/getting-started-with-github-pages/creating-a-github-pages-site>
