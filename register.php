<?php
require_once 'db.php';
session_start();
$logoKiri=setting('logo_kiri');
$err=''; $msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $p=$_POST;
 $username=trim($p['username']??'');
 $password=$p['password']??'';
 $nm=trim($p['nm']??'');
 $em=trim($p['em']??'');
 if(strlen($username)<3) $err='Username minimal 3 karakter.';
 elseif(strlen($password)<6) $err='Password minimal 6 karakter.';
 elseif(empty($nm)) $err='Nama wajib diisi.';
 else{
  $ck=$db->prepare('SELECT id FROM users WHERE username=?');
  $ck->bind_param('s',$username);
  $ck->execute();
  if($ck->get_result()->num_rows) $err='Username sudah digunakan.';
  else{
   $hash=password_hash($password,PASSWORD_BCRYPT);
   $ins=$db->prepare('INSERT INTO users(username,password,nama,email,role) VALUES(?,?,?,?,?)');
   $ins->bind_param('sssss',$username,$hash,$nm,$em,'admin');
   if($ins->execute()){ $msg='Akun berhasil dibuat. Silakan <a href="login.php">login</a>.'; }
   else $err='Gagal membuat akun.';
  }
 }
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Buat Akun - LPJ BOS</title><link rel="stylesheet" href="assets/app.css"></head><body class="login-page"><div class="login-box">
<div class="login-logo">
 <?php if($logoKiri&&file_exists('uploads/logo/'.$logoKiri)):?>
  <img src="uploads/logo/<?=h($logoKiri)?>" alt="Logo" style="width:42px;height:42px;object-fit:cover;border-radius:11px;">
 <?php else:?>A<?php endif;?>
</div>
<h1>Buat Akun</h1><p>Daftar akun baru LPJ BOS</p>
<?php if($err):?><div class="alert danger"><?=h($err)?></div><?php endif;?>
<?php if($msg):?><div class="alert success"><?=$msg?></div><?php endif;?>
<form method="post">
 <label>Nama Lengkap</label>
 <input name="nm" value="<?=h($p['nm']??'')?>" required>
 <label>Email</label>
 <input type="email" name="em" value="<?=h($p['em']??'')?>">
 <label>Username</label>
 <input name="username" value="<?=h($p['username']??'')?>" required>
 <label>Password</label>
 <div style="position:relative">
  <input type="password" name="password" id="pwd" required style="padding-right:40px">
  <span onclick="togglePwd()" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);cursor:pointer;font-size:16px;user-select:none" id="eye">👁️</span>
 </div>
 <button class="btn primary wide" style="margin-top:10px">Daftar</button>
</form>
<div style="text-align:center;margin-top:12px;font-size:11px">
 <a href="login.php" style="color:var(--blue)">Kembali ke Login</a>
</div>
</div>
<script>function togglePwd(){var p=document.getElementById('pwd'),e=document.getElementById('eye');if(p.type==='password'){p.type='text';e.textContent='🙈'}else{p.type='password';e.textContent='👁️'}}</script>
</body></html>