<?php require_once 'auth.php';require_login();
$msg='';
if(isset($_GET['hapus'])){
 $id=(int)$_GET['hapus'];
 $s=$db->prepare('DELETE FROM kode_belanja WHERE id=?');
 $s->bind_param('i',$id);
 $s->execute();
 header('Location:kode_belanja.php');
 exit;
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 $id=(int)($_POST['id']??0);
 $kode=trim($_POST['kode_kegiatan']);
 $rekening=trim($_POST['rekening_belanja']);
 $nama=trim($_POST['nama_kegiatan']);
 $uraian=trim($_POST['uraian']);
 if($id){
  $s=$db->prepare('UPDATE kode_belanja SET kode_kegiatan=?,rekening_belanja=?,uraian=? WHERE id=?');
  $s->bind_param('sssi',$kode,$rekening,$uraian,$id);
 }else{
  $s=$db->prepare('INSERT INTO kode_belanja(kode_kegiatan,rekening_belanja,uraian) VALUES(?,?,?)');
  $s->bind_param('sss',$kode,$rekening,$uraian);
 }
 if($s->execute()) $msg='Data kode belanja tersimpan.';
}
$rs=$db->query('SELECT * FROM kode_belanja ORDER BY kode_kegiatan ASC');
$edit=null;
if(isset($_GET['edit'])){
 $eid=(int)$_GET['edit'];
 $s=$db->prepare('SELECT * FROM kode_belanja WHERE id=?');
 $s->bind_param('i',$eid);
 $s->execute();
 $edit=$s->get_result()->fetch_assoc();
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Kode Belanja</title><link rel="stylesheet" href="assets/app.css"></head><body><div class="app"><?php include 'parts/sidebar.php';?><main class="main"><?php include 'parts/top.php';?><section class="content">
<div class="page-title"><div><div class="crumb">Perencanaan / Kode Belanja</div><h1>Master Kode Belanja</h1><p>Kelola daftar kode kegiatan, rekening belanja, dan uraian untuk memudahkan input RKAS dan transaksi.</p></div></div>
<?php if($msg):?><div class="alert success"><?=h($msg)?></div><?php endif;?>
<div class="card"><div class="section-head">Tambah / Ubah Kode Belanja</div>
<form method="post"><input type="hidden" name="id" value="<?=$edit['id']??0?>">
<div class="formgrid">
<div><label class="label">Kode Kegiatan</label><input name="kode_kegiatan" value="<?=h($edit['kode_kegiatan']??'')?>" placeholder="Contoh: 02.01.01" required></div>
<div><label class="label">Rekening Belanja</label><input name="rekening_belanja" value="<?=h($edit['rekening_belanja']??'')?>" placeholder="Contoh: 5.1.01.01" required></div>
<div><label class="label">Nama Kegiatan</label><input name="nama_kegiatan" value="<?=h($edit['nama_kegiatan']??'')?>" placeholder="Contoh: 5.1.01.01" required></div>
<div class="wide"><label class="label">Uraian</label><input name="uraian" value="<?=h($edit['uraian']??'')?>" placeholder="Uraian kegiatan/belanja" required></div>
</div>
<div class="actions"><button class="btn primary">＋ Simpan</button><?php if($edit):?><a class="btn secondary" href="kode_belanja.php">Batal</a><?php endif;?></div>
</form></div><br>
<div class="card"><div class="section-head">Daftar Kode Belanja</div>
<div class="table-wrap"><table class="table"><thead><tr><th>No</th><th>Kode Kegiatan</th><th>Rekening Belanja</th><th>Uraian</th><th>Aksi</th></tr></thead><tbody>
<?php if(!$rs->num_rows):?><tr><td colspan="5" class="empty">Belum ada data kode belanja.</td></tr>
<?php else:$n=1;while($r=$rs->fetch_assoc()):?><tr>
<td><?=$n++?></td>
<td><?=h($r['kode_kegiatan'])?></td>
<td><?=h($r['rekening_belanja'])?></td>
<td><?=h($r['uraian'])?></td>
<td>
<a class="btn secondary" href="?edit=<?=$r['id']?>">Edit</a>
<a class="btn danger" href="?hapus=<?=$r['id']?>" onclick="return confirm('Hapus kode belanja ini?')">Hapus</a>
</td>
</tr><?php endwhile;endif;?></tbody></table></div></div>
</section></main></div></body></html>