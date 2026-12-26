<?php error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED); session_start(); require_once 'db.php'; require_once 'auth.php'; if(!empty($_SESSION['user_id'])){header('Location:index.php');exit;} $err=''; if($_SERVER['REQUEST_METHOD']==='POST'){ if(login_user(trim($_POST['username']??''),$_POST['password']??'')){header('Location:index.php');exit;} $err='Username atau password salah.'; } $logoKiri=setting('logo_kiri'); ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login LPJ BOS</title><link rel="stylesheet" href="assets/app.css"></head><body class="login-page"><div class="login-box">
<div class="login-logo">
 <?php if($logoKiri&&file_exists('uploads/logo/'.$logoKiri)):?>
  <img src="uploads/logo/<?=h($logoKiri)?>" alt="Logo" style="width:42px;height:42px;object-fit:cover;border-radius:11px;">
 <?php else:?>A<?php endif;?>
</div>
<h1>LPJ BOS</h1><p>Sistem Penatausahaan & Dokumen Sekolah</p>
<?php if($err):?><div class="alert danger"><?=h($err)?></div><?php endif;?>
<form method="post">
 <label>Username</label>
 <input name="username" required>
 <label>Password</label>
 <div style="position:relative">
  <input type="password" name="password" id="pwd" required style="padding-right:40px">
  <span onclick="togglePwd()" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);cursor:pointer;font-size:16px;user-select:none" id="eye">👁️</span>
 </div>
 <button class="btn primary wide" style="margin-top:10px">Masuk</button>
</form>
<div style="display:flex;justify-content:space-between;margin-top:12px;font-size:11px">
 <a href="register.php" style="color:var(--blue)">Buat Akun</a>
 <a href="forgot_password.php" style="color:var(--blue)">Lupa Password?</a>
 <a href="forgot_email.php" style="color:var(--blue)">Lupa Email?</a>
</div>
</div>
<script>function togglePwd(){var p=document.getElementById('pwd'),e=document.getElementById('eye');if(p.type==='password'){p.type='text';e.textContent='🙈'}else{p.type='password';e.textContent='👁️'}}</script>
</body></html>