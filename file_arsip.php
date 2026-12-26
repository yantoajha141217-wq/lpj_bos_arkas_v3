<?php
require_once 'auth.php'; require_login();
$err='';
$kategoriList=['Umum','RKAS','LPJ','BKU','Kwitansi','SPJ','Pajak','Surat Menyurat','Foto Kegiatan','Lainnya'];
$acceptList='.pdf,.xls,.xlsx,.doc,.docx,.jpg,.jpeg,.png,.webp,.zip,.rar';
$map=['application/pdf'=>'pdf','application/vnd.ms-excel'=>'xls','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'=>'xlsx','application/msword'=>'doc','application/vnd.openxmlformats-officedocument.wordprocessingml.document'=>'docx','image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','application/zip'=>'zip','application/x-rar-compressed'=>'rar','application/vnd.rar'=>'rar'];
$iconByExt=['pdf'=>'📕','xls'=>'📗','xlsx'=>'📗','doc'=>'📘','docx'=>'📘','jpg'=>'🖼️','jpeg'=>'🖼️','png'=>'🖼️','webp'=>'🖼️','zip'=>'🗜️','rar'=>'🗜️'];
if($_SERVER['REQUEST_METHOD']==='POST'){
  $judul=trim($_POST['judul']??'');
  $keterangan=trim($_POST['keterangan']??'');
  $kategori=in_array($_POST['kategori']??'',$kategoriList,true)?$_POST['kategori']:'Umum';
  $tahun=(int)($_POST['tahun']??date('Y')); if($tahun<2000||$tahun>2100)$tahun=(int)date('Y');
  $periode=$_POST['periode']??'Tahunan';
  $tanggal=!empty($_POST['tanggal'])?$_POST['tanggal']:null;
  if($judul===''){ $err='Judul wajib diisi.'; }
  elseif(!isset($_FILES['files'])||!$_FILES['files']['name'][0]){ $err='Pilih minimal satu file.'; }
  else{
    $finfo=new finfo(FILEINFO_MIME_TYPE);
    $saved=0;
    $dir=__DIR__.'/uploads/file_arsip';
    if(!is_dir($dir))mkdir($dir,0777,true);
    $ins=$db->prepare('INSERT INTO file_arsip(judul,keterangan,kategori,tahun,periode,tanggal,file_name,original_name,file_type,file_size) VALUES(?,?,?,?,?,?,?,?,?,?)');
    $n=count($_FILES['files']['name']);
    for($i=0;$i<$n;$i++){
      if($_FILES['files']['error'][$i]!==UPLOAD_ERR_OK)continue;
      $tmp=$_FILES['files']['tmp_name'][$i];
      $mime=$finfo->file($tmp);
      if(!isset($map[$mime]))continue;
      $ext=$map[$mime];
      $fn='f'.date('YmdHis').'_'.bin2hex(random_bytes(4)).'.'.$ext;
      if(!move_uploaded_file($tmp,$dir.'/'.$fn))continue;
      $sz=(int)$_FILES['files']['size'][$i];$orig=$_FILES['files']['name'][$i];
      $ins->bind_param('sssisssssi',$judul,$keterangan,$kategori,$tahun,$periode,$tanggal,$fn,$orig,$mime,$sz);
      $ins->execute(); $saved++;
    }
    if($saved){header('Location:file_arsip.php?saved='.$saved);exit;}
    $err='Tidak ada file valid yang tersimpan (format diizinkan: PDF, Excel, Word, JPG, PNG, WEBP, ZIP, RAR).';
  }
}
if(isset($_GET['hapus'])){
  $id=(int)$_GET['hapus'];
  $q=$db->prepare('SELECT file_name FROM file_arsip WHERE id=?');$q->bind_param('i',$id);$q->execute();
  $f=$q->get_result()->fetch_assoc();
  if($f)@unlink(__DIR__.'/uploads/file_arsip/'.$f['file_name']);
  $d=$db->prepare('DELETE FROM file_arsip WHERE id=?');$d->bind_param('i',$id);$d->execute();
  header('Location:file_arsip.php');exit;
}
$q=trim($_GET['q']??'');
$fKategori=$_GET['kategori']??''; $fTahun=(int)($_GET['tahun']??0); $fPeriode=$_GET['periode']??'';
$where=[];$params=[];$types='';
if($q!==''){$where[]='(judul LIKE ? OR keterangan LIKE ? OR original_name LIKE ?)';$like='%'.$q.'%';array_push($params,$like,$like,$like);$types.='sss';}
if($fKategori!==''){$where[]='kategori=?';$params[]=$fKategori;$types.='s';}
if($fTahun){$where[]='tahun=?';$params[]=$fTahun;$types.='i';}
if($fPeriode!==''){$where[]='periode=?';$params[]=$fPeriode;$types.='s';}
$sql='SELECT * FROM file_arsip'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY tahun DESC, id DESC';
$s=$db->prepare($sql);
if($params)$s->bind_param($types,...$params);
$s->execute();$files=$s->get_result();
$tahunOptions=range((int)date('Y')+1,2020);
$periodeOptions=['Triwulan 1','Triwulan 2','Triwulan 3','Triwulan 4','Semester 1','Semester 2','Tahunan'];
function ukuran($b){$u=['B','KB','MB','GB'];$i=0;while($b>=1024&&$i<3){$b/=1024;$i++;}return round($b,1).' '.$u[$i];}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Upload Dokumen & Foto</title><link rel="stylesheet" href="assets/app.css"></head><body><div class="app"><?php include 'parts/sidebar.php';?><main class="main"><?php include 'parts/top.php';?><section class="content">
<div class="page-title"><div><div class="crumb">Arsip</div><h1>Upload Dokumen & Foto</h1><p>Unggah berkas PDF, Excel, Word, JPG, PNG, WEBP, ZIP/RAR. Kelola arsip per tahun & periode.</p></div></div>
<?php if(isset($_GET['saved'])):?><div class="alert success"><?= (int)$_GET['saved']?> file berhasil diunggah.</div><?php endif;?>
<?php if($err):?><div class="alert danger"><?=h($err)?></div><?php endif;?>
<div class="card">
  <div class="section-head">Upload Berkas Baru</div>
  <form method="post" enctype="multipart/form-data">
    <div class="formgrid">
      <div class="wide"><label class="label">Judul</label><input name="judul" required placeholder="Contoh: LPJ Triwulan 1 Tahun 2025"></div>
      <div class="wide"><label class="label">Keterangan (opsional)</label><input name="keterangan"></div>
      <div><label class="label">Kategori</label><select name="kategori"><?php foreach($kategoriList as $k):?><option><?=h($k)?></option><?php endforeach;?></select></div>
      <div><label class="label">Tahun</label><select name="tahun"><?php foreach($tahunOptions as $y):?><option <?=$y===(int)date('Y')?'selected':''?>><?=$y?></option><?php endforeach;?></select></div>
      <div><label class="label">Periode</label><select name="periode"><?php foreach($periodeOptions as $p):?><option><?=h($p)?></option><?php endforeach;?></select></div>
      <div><label class="label">Tanggal (opsional)</label><input type="date" name="tanggal"></div>
    </div><br>
    <label class="label">File (bisa lebih dari satu — PDF, XLS/XLSX, DOC/DOCX, JPG, PNG, WEBP, ZIP, RAR)</label>
    <input type="file" name="files[]" multiple accept="<?=h($acceptList)?>">
    <div class="actions"><button class="btn primary">Simpan & Upload</button></div>
  </form>
</div><br>
<div class="card">
  <form class="searchbar" method="get" style="margin-bottom:12px">
    <input name="q" placeholder="Cari judul / keterangan / nama file..." value="<?=h($q)?>">
    <select name="kategori"><option value="">Semua Kategori</option><?php foreach($kategoriList as $k):?><option <?=$fKategori===$k?'selected':''?>><?=h($k)?></option><?php endforeach;?></select>
    <select name="tahun"><option value="">Semua Tahun</option><?php foreach($tahunOptions as $y):?><option <?=$fTahun===$y?'selected':''?>><?=$y?></option><?php endforeach;?></select>
    <select name="periode"><option value="">Semua Periode</option><?php foreach($periodeOptions as $p):?><option <?=$fPeriode===$p?'selected':''?>><?=h($p)?></option><?php endforeach;?></select>
    <button class="btn secondary">Filter</button>
    <a class="btn secondary" href="file_arsip.php">Reset</a>
  </form>
  <div class="table-wrap"><table class="table"><thead><tr><th>No</th><th>Judul</th><th>Kategori</th><th>Tahun</th><th>Periode</th><th>Tanggal</th><th>File</th><th>Ukuran</th><th>Aksi</th></tr></thead><tbody>
  <?php $n=1;if(!$files->num_rows):?><tr><td colspan="9" class="empty">Belum ada berkas.</td></tr><?php else:while($r=$files->fetch_assoc()):
    $ext=strtolower(pathinfo($r['file_name'],PATHINFO_EXTENSION));$icon=$iconByExt[$ext]??'📄';?>
  <tr><td><?=$n++?></td><td><b><?=h($r['judul'])?></b><?=h($r['keterangan']?' — '.$r['keterangan']:'')?></td><td><span class="pill"><?=h($r['kategori'])?></span></td><td><?=h($r['tahun'])?></td><td><?=h($r['periode'])?></td><td><?=h($r['tanggal']?tanggal_id($r['tanggal']):'-')?></td>
  <td><?=h($icon.' '.$r['original_name'])?></td><td><?=ukuran($r['file_size'])?></td>
  <td><div class="actions"><a class="btn success" href="uploads/file_arsip/<?=h($r['file_name'])?>" target="_blank" download="<?=h($r['original_name'])?>">⬇ Unduh</a><a class="btn danger" href="?hapus=<?=$r['id']?>" onclick="return confirm('Hapus berkas ini?')">Hapus</a></div></td></tr>
  <?php endwhile;endif;?></tbody></table></div>
</div>
</section></main></div></body></html>
