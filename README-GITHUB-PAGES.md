# LPJ BOS versi GitHub Pages

Folder ini sekarang memiliki aplikasi statis pada `index.html`. Aplikasi tidak membutuhkan PHP, MySQL, XAMPP, atau instalasi paket apa pun, sehingga dapat dipublikasikan di GitHub Pages.

## Yang perlu diketahui

- Data disimpan di `localStorage` browser perangkat yang dipakai. Data tidak berpindah otomatis ke perangkat atau pengguna lain.
- Gunakan menu **Pengaturan → Cadangkan data** untuk mengunduh berkas JSON, dan **Pulihkan data** untuk memindahkannya ke browser/perangkat lain.
- Semua data pada GitHub Pages bersifat publik jika dimasukkan ke berkas situs. Jangan memasukkan data pribadi, kata sandi, atau dokumen sensitif ke repository publik.
- Login, database MySQL, multi-pengguna, dan unggahan berkas ke server memerlukan backend terpisah. Fitur tersebut tidak tersedia pada hosting statis GitHub Pages.

## Menjalankan di komputer sendiri

- Cara paling cepat: buka `C:\\xampp\\htdocs\\lpj_bos_arkas_v3\\index.html` langsung dengan Chrome atau Edge.
- Jika memakai XAMPP, nyalakan **Apache**, lalu buka `http://localhost/lpj_bos_arkas_v3/` (atau gunakan port Apache yang dipakai, misalnya `:8080`). File `.htaccess` pada proyek ini sudah mengutamakan `index.html`, bukan `index.php` lama.

## Publikasi gratis di GitHub Pages

1. Buat repository GitHub **public** yang baru.
2. Unggah **hanya** berkas statis berikut ke root repository tersebut:
   - `index.html`
   - `404.html`
   - `.nojekyll`
   - folder `assets/github-pages.css` dan `assets/github-pages.js`

   Jangan unggah seluruh folder aplikasi lama. Folder tersebut berisi PHP, SQL, serta `uploads/` yang dapat memuat data atau foto yang tidak patut dipublikasikan.
3. Di repository, buka **Settings → Pages**.
4. Pada **Build and deployment**, pilih **Deploy from a branch**.
5. Pilih branch `main` dan folder `/(root)`, lalu klik **Save**.
6. Tunggu proses publikasi. URL proyek biasanya berbentuk `https://NAMA-AKUN.github.io/NAMA-REPOSITORY/`.

Jika repository bernama persis `NAMA-AKUN.github.io`, alamatnya menjadi `https://NAMA-AKUN.github.io/`.

GitHub Pages menyediakan subdomain `github.io` gratis. Nama domain sendiri seperti `sekolahku.id` harus didaftarkan pada penyedia domain dan kemudian dihubungkan sebagai custom domain.

Referensi resmi: <https://docs.github.com/en/pages/getting-started-with-github-pages/creating-a-github-pages-site>
