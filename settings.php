<?php
require_once 'auth.php';
require_login();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $keys = ['nama_sekolah', 'npsn', 'kecamatan', 'kabupaten', 'alamat_sekolah', 'telepon_sekolah', 'npwp_sekolah', 'nama_kepala', 'nip_kepala', 'nama_bendahara', 'nip_bendahara'];
    foreach ($keys as $k) set_setting($k, trim($_POST[$k] ?? ''));
    foreach (['logo_kiri', 'logo_kanan'] as $key) {
        if (isset($_FILES[$key]) && $_FILES[$key]['error'] === UPLOAD_ERR_OK) {
            $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$key]['tmp_name']);
            if (isset($map[$mime])) {
                $fn = $key . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(2)) . '.' . $map[$mime];
                move_uploaded_file($_FILES[$key]['tmp_name'], __DIR__ . '/uploads/logo/' . $fn);
                set_setting($key, $fn);
            }
        }
    }
    if (isset($_FILES['background']) && $_FILES['background']['error'] === UPLOAD_ERR_OK) {
        $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['background']['tmp_name']);
        if (isset($map[$mime])) {
            $fn = 'background_' . date('YmdHis') . '_' . bin2hex(random_bytes(2)) . '.' . $map[$mime];
            move_uploaded_file($_FILES['background']['tmp_name'], __DIR__ . '/uploads/logo/' . $fn);
            set_setting('background', $fn);
        }
    }
    $msg = 'Pengaturan berhasil disimpan.';
}
$bg = setting('background');
?><!doctype html><html lang="id"><head><meta charset="utf-8"><title>Profil Sekolah</title><link rel="stylesheet" href="assets/app.css"><style><?php if($bg):?>body{background:url('uploads/logo/<?=h($bg)?>') center/cover no-repeat fixed;}<?php endif;?></style></head><body><div class="app"><?php include 'parts/sidebar.php';?><main class="main"><?php include 'parts/top.php';?><section class="content"><div class="page-title"><div><div class="crumb">Pengaturan</div><h1>Profil & Kop Sekolah</h1><p>Data ini digunakan otomatis pada dokumen dan cetak.</p></div></div><?php if($msg):?><div class="alert success"><?=h($msg)?></div><?php endif;?><form method="post" enctype="multipart/form-data"><div class="card"><div class="formgrid"><div class="wide"><label class="label">Nama Sekolah</label><input name="nama_sekolah" value="<?=h(setting('nama_sekolah'))?>"></div><div><label class="label">NPSN</label><input name="npsn" value="<?=h(setting('npsn'))?>"></div><div><label class="label">Kecamatan</label><input name="kecamatan" value="<?=h(setting('kecamatan'))?>"></div><div><label class="label">Kabupaten</label><input name="kabupaten" value="<?=h(setting('kabupaten'))?>"></div><div><label class="label">Telepon</label><input name="telepon_sekolah" value="<?=h(setting('telepon_sekolah'))?>"></div><div><label class="label">NPWP Sekolah</label><input name="npwp_sekolah" value="<?=h(setting('npwp_sekolah'))?>"></div><div class="wide"><label class="label">Alamat Sekolah</label><input name="alamat_sekolah" value="<?=h(setting('alamat_sekolah'))?>"></div><div><label class="label">Kepala Sekolah</label><input name="nama_kepala" value="<?=h(setting('nama_kepala'))?>"></div><div><label class="label">NIP Kepala Sekolah</label><input name="nip_kepala" value="<?=h(setting('nip_kepala'))?>"></div><div><label class="label">Bendahara (Kwitansi - Lunas Bayar)</label><input name="nama_bendahara" value="<?=h(setting('nama_bendahara'))?>"></div><div><label class="label">NIP Bendahara</label><input name="nip_bendahara" value="<?=h(setting('nip_bendahara'))?>"></div><div><label class="label">Logo Kiri <?php if(setting('logo_kiri')):?>- <a href="uploads/logo/<?=h(setting('logo_kiri'))?>" target="_blank">Lihat</a><?php endif;?></label><input type="file" name="logo_kiri" accept="image/*"><?php if(setting('logo_kiri')):?><div style="margin-top:6px"><img src="uploads/logo/<?=h(setting('logo_kiri'))?>" style="max-height:60px;border:1px solid #ddd;border-radius:6px;padding:4px;background:#fff"></div><?php endif;?></div><div><label class="label">Logo Kanan <?php if(setting('logo_kanan')):?>- <a href="uploads/logo/<?=h(setting('logo_kanan'))?>" target="_blank">Lihat</a><?php endif;?></label><input type="file" name="logo_kanan" accept="image/*"><?php if(setting('logo_kanan')):?><div style="margin-top:6px"><img src="uploads/logo/<?=h(setting('logo_kanan'))?>" style="max-height:60px;border:1px solid #ddd;border-radius:6px;padding:4px;background:#fff"></div><?php endif;?></div><div class="wide"><label class="label">Background Halaman <?php if($bg):?>- <a href="uploads/logo/<?=h($bg)?>" target="_blank">Lihat</a><?php endif;?></label><input type="file" name="background" accept="image/*"><?php if($bg):?><div style="margin-top:6px"><img src="uploads/logo/<?=h($bg)?>" style="max-height:80px;border:1px solid #ddd;border-radius:6px;padding:4px;background:#fff"></div><?php endif;?></div></div><div class="actions"><button class="btn primary">💾 Simpan Pengaturan</button></div></div></form></section></main></div></body></html>