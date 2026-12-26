<?php
require_once 'db.php';
session_start();
$logoKiri=setting('logo_kiri');
$err=''; $msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $user=trim($_POST['username']??'');
 if(empty($user)){
  $err='Username wajib diisi.';
 }else{
  $s=$db->prepare('SELECT * FROM users WHERE username=? LIMIT 1');
  $s->bind_param('s',$user);
  $s->execute();
  $u=$s->get_result()->fetch_assoc();
  if(!$u){
   $err='Username tidak ditemukan.';
  }elseif(empty($u['email'])){
   $err='Akun ini tidak memiliki email terdaftar.';
  }else{
   $email=$u['email'];
   $masked=substr($email,0,3).'***'.substr($email,strpos($email,'@'));
   $msg='Email untuk username <b>'.h($user).'</b> adalah: <b>'.h($masked).'</b><br>Hubungi administrator jika perlu bantuan.';
  }
 }
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lupa Email - LPJ BOS</title><link rel="stylesheet" href="assets/app.css"></head><body class="login-page"><div class="login-box">
<div class="login-logo">
 <?php if($logoKiri&&file_exists('uploads/logo/'.$logoKiri)):?>
  <img src="uploads/logo/<?=h($logoKiri)?>" alt="Logo" style="width:42px;height:42px;object-fit:cover;border-radius:11px;">
 <?php else:?>A<?php endif;?>
</div>
<h1>Lupa Email</h1><p>Cek email terdaftar akun LPJ BOS</p>
<?php if($err):?><div class="alert danger"><?=h($err)?></div><?php endif;?>
<?php if($msg):?><div class="alert success"><?=$msg?></div><?php endif;?>
<form method="post">
 <label>Username</label>
 <input name="username" value="<?=h($_POST['username']??'')?>" required>
 <button class="btn primary wide" style="margin-top:10px">Cek Email</button>
</form>
<div style="text-align:center;margin-top:12px;font-size:11px">
 <a href="login.php" style="color:var(--blue)">Kembali ke Login</a>
</div>
</div></body></html>