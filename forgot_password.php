<?php
require_once 'db.php';
session_start();
$logoKiri=setting('logo_kiri');
$err=''; $msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $user=trim($_POST['username']??'');
 $em=trim($_POST['em']??'');
 if(empty($user)||empty($em)){
  $err='Username dan email wajib diisi.';
 }else{
  $s=$db->prepare('SELECT * FROM users WHERE username=? AND email=? LIMIT 1');
  $s->bind_param('ss',$user,$em);
  $s->execute();
  $u=$s->get_result()->fetch_assoc();
  if(!$u){
   $err='Username atau email tidak ditemukan.';
  }else{
   $newPass=substr(str_shuffle('abcdefghijkmnpqrstuvwxyz23456789'),0,8);
   $hash=password_hash($newPass,PASSWORD_BCRYPT);
   $up=$db->prepare('UPDATE users SET password=? WHERE id=?');
   $up->bind_param('si',$hash,$u['id']);
   $up->execute();
   $msg='Password baru Anda: <b>'.$newPass.'</b><br>Silakan login dan segera ganti password.';
  }
 }
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lupa Password - LPJ BOS</title><link rel="stylesheet" href="assets/app.css"></head><body class="login-page"><div class="login-box">
<div class="login-logo">
 <?php if($logoKiri&&file_exists('uploads/logo/'.$logoKiri)):?>
  <img src="uploads/logo/<?=h($logoKiri)?>" alt="Logo" style="width:42px;height:42px;object-fit:cover;border-radius:11px;">
 <?php else:?>A<?php endif;?>
</div>
<h1>Lupa Password</h1><p>Reset password akun LPJ BOS</p>
<?php if($err):?><div class="alert danger"><?=h($err)?></div><?php endif;?>
<?php if($msg):?><div class="alert success"><?=$msg?></div><?php endif;?>
<form method="post">
 <label>Username</label>
 <input name="username" value="<?=h($_POST['username']??'')?>" required>
 <label>Email</label>
 <input type="email" name="em" value="<?=h($_POST['em']??'')?>" required>
 <button class="btn primary wide" style="margin-top:10px">Reset Password</button>
</form>
<div style="text-align:center;margin-top:12px;font-size:11px">
 <a href="login.php" style="color:var(--blue)">Kembali ke Login</a>
</div>
</div></body></html>