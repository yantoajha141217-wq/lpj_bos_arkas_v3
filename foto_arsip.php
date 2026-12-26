<?php
require_once 'auth.php'; require_login();
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $judul=trim($_POST['judul']??'');
  $keterangan=trim($_POST['keterangan']??'');
  if($judul===''){ $err='Judul wajib diisi.'; }
  else{
    $files=$_FILES['photos']??null;
    $valid=[];
    if($files){
      $map=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
      $finfo=new finfo(FILEINFO_MIME_TYPE);
      $n=count($files['name']);
      for($i=0;$i<$n;$i++){
        if(count($valid)>=10)break;
        if($files['error'][$i]!==UPLOAD_ERR_OK)continue;
        $mime=$finfo->file($files['tmp_name'][$i]);
        if(!isset($map[$mime]))continue;
        $valid[]=['tmp'=>$files['tmp_name'][$i],'ext'=>$map[$mime],'orig'=>$files['name'][$i]];
      }
      if(!$valid)$err='Tidak ada foto valid yang diunggah (gunakan JPG, PNG atau WEBP).';
      else{
        $s=$db->prepare('INSERT INTO foto_arsip(judul,keterangan) VALUES(?,?)');
        $s->bind_param('ss',$judul,$keterangan); $s->execute();
        $aid=$db->insert_id;
        $dir=__DIR__.'/uploads/foto_arsip';
        if(!is_dir($dir))mkdir($dir,0777,true);
        $pi=$db->prepare('INSERT INTO foto_arsip_foto(arsip_id,file_name,original_name) VALUES(?,?,?)');
        foreach($valid as $v){
          $fn='a'.$aid.'_'.date('YmdHis').'_'.bin2hex(random_bytes(3)).'.'.$v['ext'];
          if(move_uploaded_file($v['tmp'],$dir.'/'.$fn)){
            $pi->bind_param('iss',$aid,$fn,$v['orig']); $pi->execute();
          }
        }
        header('Location:foto_arsip.php?saved=1'); exit;
      }
    } else $err='Pilih minimal satu foto.';
  }
}
if(isset($_GET['hapus'])){
  $aid=(int)$_GET['hapus'];
  $q=$db->prepare('SELECT file_name FROM foto_arsip_foto WHERE arsip_id=?'); $q->bind_param('i',$aid); $q->execute();
  foreach($q->get_result() as $r)@unlink(__DIR__.'/uploads/foto_arsip/'.$r['file_name']);
  $d=$db->prepare('DELETE FROM foto_arsip WHERE id=?'); $d->bind_param('i',$aid); $d->execute();
  header('Location:foto_arsip.php'); exit;
}
$edit=null;$editPhotos=[];if(isset($_GET['edit'])){$eid=(int)$_GET['edit'];$s=$db->prepare('SELECT * FROM foto_arsip WHERE id=?');$s->bind_param('i',$eid);$s->execute();$edit=$s->get_result()->fetch_assoc();if($edit){$s=$db->prepare('SELECT * FROM foto_arsip_foto WHERE arsip_id=? ORDER BY id');$s->bind_param('i',$eid);$s->execute();$editPhotos=$s->get_result()->fetch_all(MYSQLI_ASSOC);}}
if(isset($_GET['delfoto'])){
  $pid=(int)$_GET['delfoto'];
  $q=$db->prepare('SELECT arsip_id,file_name FROM foto_arsip_foto WHERE id=?');$q->bind_param('i',$pid);$q->execute();
  $ph=$q->get_result()->fetch_assoc();
  if($ph){@unlink(__DIR__.'/uploads/foto_arsip/'.$ph['file_name']);$d=$db->prepare('DELETE FROM foto_arsip_foto WHERE id=?');$d->bind_param('i',$pid);$d->execute();}
  header('Location:foto_arsip.php?edit='.$ph['arsip_id']); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['edit_id'])){
  $s=$db->prepare('UPDATE foto_arsip SET judul=?,keterangan=? WHERE id=?');$jid=(int)$_POST['edit_id'];$jt=trim($_POST['judul']);$jk=trim($_POST['keterangan']);$s->bind_param('ssi',$jt,$jk,$jid);$s->execute();
  header('Location:foto_arsip.php'); exit;
}
$search=trim($_GET['q']??'');
if($search){$like='%'.$search.'%';$s=$db->prepare('SELECT a.*, (SELECT COUNT(*) FROM foto_arsip_foto f WHERE f.arsip_id=a.id) jml FROM foto_arsip a WHERE a.judul LIKE ? OR a.keterangan LIKE ? ORDER BY a.id DESC');$s->bind_param('ss',$like,$like);$s->execute();$arsips=$s->get_result();}else{$arsips=$db->query('SELECT a.*, (SELECT COUNT(*) FROM foto_arsip_foto f WHERE f.arsip_id=a.id) jml FROM foto_arsip a ORDER BY a.id DESC');}
$photosBy=[];
$pf=$db->query('SELECT * FROM foto_arsip_foto ORDER BY id');
while($r=$pf->fetch_assoc())$photosBy[$r['arsip_id']][]=$r;
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Upload Foto</title><link rel="stylesheet" href="assets/app.css"></head><body><div class="app"><?php include 'parts/sidebar.php';?><main class="main"><?php include 'parts/top.php';?><section class="content">
<div class="page-title"><div><div class="crumb">Dokumen</div><h1>Upload Foto</h1><p>Unggah foto arsip hingga 10 foto per judul, lengkap dengan cetak dan export.</p></div></div>
<?php if(isset($_GET['saved'])):?><div class="alert success">Foto berhasil diunggah.</div><?php endif;?>
<?php if($err):?><div class="alert danger"><?=h($err)?></div><?php endif;?>
<div class="card">
  <div class="section-head"><?= $edit?'Edit Judul & Keterangan':'Judul Foto'?></div>
  <?php if($edit):?><form method="post">
    <input type="hidden" name="edit_id" value="<?=h($edit['id'])?>">
    <div class="section-head">Foto Tersimpan</div>
    <div id="savedGrid" style="display:grid;grid-template-columns:repeat(5,1fr);gap:10px;margin-top:10px;margin-bottom:14px">
      <?php foreach($editPhotos as $p):?><div class="pv"><img src="uploads/foto_arsip/<?=h($p['file_name'])?>" style="width:100%;height:90px;object-fit:cover;border-radius:6px;border:1px solid #d9dfe8"><small style="font-size:9px;color:#718096;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?=h($p['original_name'])?></small><a class="btn danger" style="width:100%;justify-content:center;margin-top:4px" href="?edit=<?=$edit['id']?>&delfoto=<?=$p['id']?>" onclick="return confirm('Hapus foto ini?')">Hapus</a></div><?php endforeach;?>
    </div>
    <div class="formgrid"><div class="wide"><label class="label">Judul</label><input name="judul" required value="<?=h($edit['judul'])?>"></div><div class="wide"><label class="label">Keterangan</label><input name="keterangan" value="<?=h($edit['keterangan'])?>"></div></div>
    <div class="actions"><button class="btn primary">Simpan Perubahan</button><a class="btn secondary" href="foto_arsip.php">Batal</a><a class="btn success" target="_blank" href="print_foto.php?id=<?=h($edit['id'])?>">🖨 Cetak</a><a class="btn secondary" target="_blank" href="print_foto.php?id=<?=h($edit['id'])?>&pdf=1">📄 PDF</a><a class="btn secondary" href="export.php?page=foto_arsip&id=<?=h($edit['id'])?>&format=word">📝 Word</a><a class="btn secondary" href="export.php?page=foto_arsip&id=<?=h($edit['id'])?>&format=excel">📊 Excel</a></div>
  </form><?php else:?><form method="post" enctype="multipart/form-data">
    <div class="formgrid">
      <div class="wide"><label class="label">Judul (tampil di atas foto saat dicetak/export)</label><input name="judul" required placeholder="Contoh: Dokumentasi Kegiatan Renovasi Ruang Kelas"></div>
      <div class="wide"><label class="label">Keterangan (opsional)</label><input name="keterangan" placeholder="Keterangan tambahan"></div>
    </div><br>
    <label class="label">Foto (maksimal 10 file, JPG/PNG/WEBP)</label>
    <div id="fotoInputs"></div>
    <button type="button" class="btn secondary" id="addFoto">+ Tambah Upload Foto</button>
    <script>
    var fotoCount=0;
    function addFotoInput(){
      if(fotoCount>=10){alert('Maksimal 10 foto per judul.');return;}
      fotoCount++;
      var d=document.createElement('div');
      d.className='foto-row';
      d.style.marginBottom='8px';
      d.innerHTML='<label class="label">Upload Foto '+fotoCount+'</label><br><input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp"> <button type="button" class="btn danger" onclick="if(fotoCount>1){this.parentNode.remove();renumberFoto();}else{alert(\'Minimal 1 foto.\');}">Hapus</button>';
      var inp=d.querySelector('input[type=file]');
      inp.addEventListener('change',updatePreview);
      document.getElementById('fotoInputs').appendChild(d);
      updatePreview();
    }
    function updatePreview(){
      var g=document.getElementById('previewGrid');g.innerHTML='';var files=[];
      document.querySelectorAll('#fotoInputs input[type=file]').forEach(function(i){if(i.files&&i.files[0])files.push(i.files[0]);});
      document.getElementById('fotoCountInfo').textContent=files.length+' dari 10 foto dipilih.';
      files.forEach(function(f){
        var dv=document.createElement('div');dv.className='pv';
        var im=document.createElement('img');im.src=URL.createObjectURL(f);
        var sm=document.createElement('small');sm.textContent=f.name;
        dv.appendChild(im);dv.appendChild(sm);g.appendChild(dv);
      });
    }
    function renumberFoto(){
      var rows=document.querySelectorAll('#fotoInputs .foto-row');
      fotoCount=0;
      rows.forEach(function(r){fotoCount++;r.querySelector('.label').textContent='Upload Foto '+fotoCount;});
    }
    document.getElementById('addFoto').addEventListener('click',addFotoInput);
    addFotoInput();
    </script>
    <div class="section-head" style="margin-top:14px">Preview Foto Terpilih</div>
    <div id="previewGrid" style="display:grid;grid-template-columns:repeat(5,1fr);gap:10px;margin-top:10px"></div>
    <small id="fotoCountInfo" style="display:block;margin-top:6px;color:#52617a">0 dari 10 foto dipilih.</small>
    <div class="actions"><button class="btn primary">Simpan & Upload</button></div>
  </form><?php endif;?>
</div><br>
<div class="card"><form class="searchbar" method="get" style="margin-bottom:12px"><input name="q" placeholder="Cari judul / keterangan..." value="<?=h($search)?>"><button class="btn secondary">Cari</button><?php if($search):?><a class="btn secondary" href="foto_arsip.php">Reset</a><?php endif;?></form><div class="table-wrap"><table class="table"><thead><tr><th>No</th><th>Judul</th><th>Keterangan</th><th>Jumlah Foto</th><th>Preview</th><th>Aksi</th></tr></thead><tbody>
<?php $n=1;if(!$arsips->num_rows):?><tr><td colspan="6" class="empty">Belum ada arsip foto.</td></tr><?php else:while($a=$arsips->fetch_assoc()):?>
<tr><td><?=$n++?></td><td><b><?=h($a['judul'])?></b></td><td><?=h($a['keterangan'])?></td><td><?=h($a['jml'])?> foto</td>
<td><div class="photo-grid" style="grid-template-columns:repeat(5,1fr)"><?php foreach(($photosBy[$a['id']]??[]) as $p):?><img src="uploads/foto_arsip/<?=h($p['file_name'])?>" style="width:100%;height:60px;object-fit:cover;border-radius:6px"><?php endforeach;?></div></td>
<td><div class="actions">
<a class="btn secondary" href="?edit=<?=$a['id']?>">Edit</a>
<a class="btn success" target="_blank" href="print_foto.php?id=<?=$a['id']?>">🖨 Cetak</a>
<a class="btn secondary" target="_blank" href="print_foto.php?id=<?=$a['id']?>&pdf=1">📄 PDF</a>
<a class="btn secondary" href="export.php?page=foto_arsip&id=<?=$a['id']?>&format=word">📝 Word</a>
<a class="btn secondary" href="export.php?page=foto_arsip&id=<?=$a['id']?>&format=excel">📊 Excel</a>
<a class="btn danger" href="?hapus=<?=$a['id']?>" onclick="return confirm('Hapus arsip foto ini?')">Hapus</a>
</div></td></tr>
<?php endwhile;endif;?></tbody></table></div></div>
</section></main></div></body></html>
