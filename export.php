<?php
// Export generik: PDF (via cetak browser), Word (.doc), Excel (.xls)
require_once 'auth.php'; require_login();
$page=$_GET['page']??'';
$format=$_GET['format']??'pdf';
$year=(int)($_GET['tahun']??date('Y'));
$type=$_GET['type']??'';
$tab=$_GET['tab']??'';

$title=''; $headers=[]; $rows=[];

switch($page){
 case 'perencanaan':
  $title='RKAS / Perencanaan Anggaran Tahun '.$year;
  $headers=['No','Tahun','Kode','Kegiatan','Sumber Dana','Pagu','Realisasi','Sisa','Status'];
  $rs=$db->query("SELECT * FROM budgets WHERE tahun=$year ORDER BY kode_kegiatan");
  $n=1; while($r=$rs->fetch_assoc()){$rows[]=[];$i=0;$rows[count($rows)-1]=[$n++,$r['tahun'],$r['kode_kegiatan'],$r['kegiatan'],$r['sumber_dana'],rupiah($r['pagu']),rupiah($r['realisasi']),rupiah($r['pagu']-$r['realisasi']),$r['status']];}
  break;
 case 'kas':
  $t=['bku'=>'Buku Kas Umum','bank'=>'Buku Pembantu Bank','tunai'=>'Buku Pembantu Kas Tunai'][$tab]??'Buku Kas Umum';
  $title=$t;
  $headers=['No','Tanggal','Uraian','No. Bukti','Sumber','Penerimaan','Pengeluaran'];
  $rs=$db->query('SELECT * FROM cash_transactions ORDER BY tanggal,id');
  $n=1; while($r=$rs->fetch_assoc())$rows[]=[$n++,tanggal_id($r['tanggal']),$r['uraian'],$r['nomor_bukti'],$r['sumber_dana'],rupiah($r['penerimaan']),rupiah($r['pengeluaran'])];
  break;
 case 'pajak':
  $title='Buku Pembantu Pajak';
  $headers=['No','Tanggal','No. Bukti','Uraian','Jenis Pajak','Bruto','Pajak'];
  $rs=$db->query('SELECT * FROM tax_transactions ORDER BY tanggal,id');
  $n=1; while($r=$rs->fetch_assoc())$rows[]=[$n++,tanggal_id($r['tanggal']),$r['nomor_bukti'],$r['uraian'],$r['jenis_pajak'],rupiah($r['bruto']),rupiah($r['pajak'])];
  break;
 case 'kode_belanja':
  $title='Master Kode Belanja';
  $headers=['No','Kode Kegiatan','Rekening Belanja','Uraian'];
  $rs=$db->query('SELECT * FROM kode_belanja ORDER BY kode_kegiatan');
  $n=1; while($r=$rs->fetch_assoc())$rows[]=[$n++,$r['kode_kegiatan'],$r['rekening_belanja'],$r['uraian']];
  break;
 case 'pegawai':
  $title='Data Pegawai';
  $headers=['No','Nama','NIP','Jabatan','Unit Kerja','No. HP','Status'];
  $rs=$db->query('SELECT * FROM employees ORDER BY id');
  $n=1; while($r=$rs->fetch_assoc())$rows[]=[$n++,$r['nama'],$r['nip'],$r['jabatan'],$r['unit_kerja'],$r['no_hp'],$r['status']];
  break;
 case 'dokumen':
  $allowed=['Surat Pesanan','Berita Acara Serah Terima (BAST)','Invoice','Proforma Invoice','Kwitansi','Faktur','Surat Perintah Tugas','Surat Perintah Perjalanan Dinas','Tanda Terima','Surat Perintah Kerja','Surat Keterangan Pegawai'];
  if(!in_array($type,$allowed,true))$type='Surat Pesanan';
  $title='Daftar '.$type;
  $headers=['No','Nomor','Tanggal','Judul','Judul Foto','Pembeli/Penerima','Penjual','Bendahara','Total'];
  $s=$db->prepare('SELECT * FROM documents WHERE type=? ORDER BY id');$s->bind_param('s',$type);$s->execute();$rs=$s->get_result();
  $isKw=($type==='Kwitansi');
  $n=1; while($r=$rs->fetch_assoc()){
    if($isKw){
      $dari=$r['pembeli_nama']?:('Bendahara BOS UPT. '.setting('nama_sekolah'));
      $terima=$r['penerima_nama']?:$r['penjual_nama'];
    }else{
      $dari=$r['pembeli_nama']?:$r['penerima_nama'];
      $terima=$r['penjual_nama'];
    }
    $rows[]=[$n++,$r['nomor'],tanggal_id($r['tanggal']),$r['judul'],$r['photo_title'],$dari,$terima,setting('nama_bendahara'),rupiah($r['total'])];
  }
  break;
 case 'foto_arsip':
  $aid=(int)($_GET['id']??0);
  $s=$db->prepare('SELECT * FROM foto_arsip WHERE id=?');$s->bind_param('i',$aid);$s->execute();
  $a=$s->get_result()->fetch_assoc(); if(!$a)die('Arsip tidak ditemukan.');
  $s=$db->prepare('SELECT * FROM foto_arsip_foto WHERE arsip_id=? ORDER BY id');$s->bind_param('i',$aid);$s->execute();
  $fotos=$s->get_result()->fetch_all(MYSQLI_ASSOC);
  $title=$a['judul'];
  // HTML khusus: judul di atas, lalu foto (word) / nama file (excel)
  $fotoHtml='';
  if($format==='word'){
    foreach($fotos as $i=>$p){
      $img=base64_encode(file_get_contents(__DIR__.'/uploads/foto_arsip/'.$p['file_name']));
      $ext=strtolower(pathinfo($p['file_name'],PATHINFO_EXTENSION));
      $mime=($ext==='png')?'image/png':(($ext==='webp')?'image/webp':'image/jpeg');
      $fotoHtml.='<div style="margin:12px 0;text-align:center"><img src="data:'.$mime.';base64,'.$img.'" style="max-width:600px;max-height:420px"><div style="font-size:10pt">Foto '.($i+1).' - '.h($p['original_name']).'</div></div>';
    }
  }
  if($format==='word'){
    header('Content-Type: application/msword; charset=utf-8');
    header('Content-Disposition: attachment; filename="'.preg_replace('/[^A-Za-z0-9]+/','_',$title).'.doc"');
    echo '<html><head><meta charset="utf-8"></head><body style="font-family:\"Times New Roman\",serif">';
    echo '<h2 style="text-align:center">'.h(setting('nama_sekolah')).'</h2><h3 style="text-align:center">'.h($a['judul']).'</h3>';
    if($a['keterangan'])echo '<p style="text-align:center">'.h($a['keterangan']).'</p>';
    echo $fotoHtml;
    echo '<p style="text-align:right">'.h(setting('kabupaten')).', '.h(tanggal_id(date('Y-m-d'))).'<br>Kepala Sekolah<br><br><br><b>'.h(setting('nama_kepala')).'</b><br>NIP. '.h(setting('nip_kepala')).'</p>';
    echo '</body></html>';exit;
  }
  // excel: daftar foto
  $headers=['No','Nama File Foto'];
  $n=1; foreach($fotos as $p)$rows[]=[$n++,$p['original_name']];
  $extraTitle=$a['keterangan'];
  goto after_switch;
 case 'laporan':
  $tabs=['realisasi'=>'Realisasi Anggaran','laporan'=>'Laporan Dana','pajak'=>'Rekap Pajak'];
  if(!isset($tabs[$tab]))$tab='realisasi';
  $title=$tabs[$tab].' Tahun '.$year;
  if($tab==='realisasi'){
   $headers=['No','Kode','Kegiatan','Pagu','Realisasi','Sisa','Status'];
   $rs=$db->query("SELECT * FROM budgets WHERE tahun=$year ORDER BY kode_kegiatan");$n=1;
   while($r=$rs->fetch_assoc())$rows[]=[$n++,$r['kode_kegiatan'],$r['kegiatan'],rupiah($r['pagu']),rupiah($r['realisasi']),rupiah($r['pagu']-$r['realisasi']),$r['status']];
  }elseif($tab==='laporan'){
   $c=$db->query("SELECT COALESCE(SUM(penerimaan),0) masuk,COALESCE(SUM(pengeluaran),0) keluar FROM cash_transactions WHERE YEAR(tanggal)=$year")->fetch_assoc();
   $headers=['Keterangan','Jumlah'];
   $rows=[['Total Penerimaan',rupiah($c['masuk'])],['Total Pengeluaran',rupiah($c['keluar'])],['Saldo Akhir',rupiah($c['masuk']-$c['keluar'])]];
  }else{
   $headers=['No','Jenis Pajak','Bruto','Pajak'];
   $rs=$db->query("SELECT jenis_pajak,SUM(bruto) bruto,SUM(pajak) pajak FROM tax_transactions WHERE YEAR(tanggal)=$year GROUP BY jenis_pajak");$n=1;
   while($r=$rs->fetch_assoc())$rows[]=[$n++,$r['jenis_pajak'],rupiah($r['bruto']),rupiah($r['pajak'])];
  }
  break;
 case 'kwitansi2':
  $kid=(int)($_GET['id']??0);
  $s=$db->prepare('SELECT * FROM documents WHERE id=?');$s->bind_param('i',$kid);$s->execute();
  $k=$s->get_result()->fetch_assoc();if(!$k)die('Dokumen tidak ditemukan.');
  $title='Kwitansi '.($k['nomor']?:$k['id']);
  $terimaDari=$k['pembeli_nama']?:('Bendahara BOS UPT. '.setting('nama_sekolah'));
  $untukPembayaran=$k['judul']?:$k['tujuan'];
  $terbilang=((float)$k['total']>0)?ucwords(trim(terbilang($k['total']))).' rupiah':'';
  $nominal=((float)$k['total']>0)?('Rp. '.number_format((float)$k['total'],0,',','.')):'Rp.';
  if($format==='word'){
   header('Content-Type: application/msword; charset=utf-8');
   header('Content-Disposition: attachment; filename="Kwitansi_Format2_'.preg_replace('/[^A-Za-z0-9]+/','_',$title).'.doc"');
   echo '<html><head><meta charset="utf-8"><style>body{font-family:"Times New Roman",serif;font-size:12pt;color:#111}h1{text-align:center;font-size:22pt;letter-spacing:8px;text-decoration:underline;margin:0 0 10px}.no{text-align:center;margin-bottom:16px}.row{margin:10px 0;line-height:1.7}.lbl{display:inline-block;width:200px;font-weight:bold}.amt{display:inline-block;border:2px solid #111;padding:6px 24px;font-weight:bold;margin-left:8px}.line{border-bottom:1.5px solid #111;height:24px}table.sign{width:100%;margin-top:50px;border-collapse:collapse}table.sign td{width:33%;vertical-align:top}.nm{font-weight:bold;margin-top:14px}</style></head><body>';
   echo '<h1>KWITANSI</h1><div class="no">Nomor : <b>'.h($k['nomor']).'</b></div>';
   echo '<div class="row"><span class="lbl">SUDAH TERIMA DARI</span>: <b>'.h($terimaDari).'</b><br><span style="margin-left:208px">'.h('Kec. '.setting('kecamatan').' Kab. '.setting('kabupaten')).'</span></div>';
   echo '<div class="row"><span class="lbl">BANYAKNYA UANG</span>: <span class="amt">'.h($nominal).'</span></div>';
   echo '<div class="row"><span class="lbl">UNTUK PEMBAYARAN</span>: <div class="line">'.h($untukPembayaran).'</div><div class="line"></div></div>';
   echo '<div class="row"><span class="lbl">TERBILANG</span>: <div class="line">'.h($terbilang).'</div><div class="line"></div></div>';
   echo '<table class="sign"><tr>';
   echo '<td>Setuju Bayar :<br><br>Kepala Sekolah<br>'.h(setting('nama_sekolah')).'<div class="nm">'.h(setting('nama_kepala')).'</div><b>NIP. '.h(setting('nip_kepala')).'</b></td>';
   echo '<td>Lunas Bayar : '.h(setting('kabupaten')).'<br>Tanggal '.h(tanggal_id($k['tanggal'])).'<br>Bendahara<br>'.h(setting('nama_sekolah')).'<div class="nm">'.h(setting('nama_bendahara')).'</div><b>NIP. '.h(setting('nip_bendahara')).'</b></td>';
   echo '<td><br><br><br><br><br><b>Yang Menerima</b><br>'.h($k['penerima_nama']).($k['penerima_nip']?'<br><b>NIP. '.h($k['penerima_nip']).'</b>':'').'</td>';
   echo '</tr></table></body></html>';exit;
  }
  $headers=['Keterangan','Isi'];
  $rows=[['Nomor',$k['nomor']],['Sudah Terima Dari',$terimaDari],['Alamat','Kec. '.setting('kecamatan').' Kab. '.setting('kabupaten')],['Banyaknya Uang',$nominal],['Untuk Pembayaran',$untukPembayaran],['Terbilang',$terbilang],['Tanggal',tanggal_id($k['tanggal'])],['Setuju Bayar (Kepala Sekolah)',setting('nama_kepala').' - NIP. '.setting('nip_kepala')],['Lunas Bayar (Bendahara)',setting('nama_bendahara').' - NIP. '.setting('nip_bendahara')],['Yang Menerima',$k['penerima_nama'].($k['penerima_nip']?' - NIP. '.$k['penerima_nip']:'')]];
  goto after_switch;
 default:
  die('Modul tidak dikenal.');
}
after_switch:
if(!$rows)$rows[]=[];
$safe=preg_replace('/[^A-Za-z0-9]+/','_',$title);

function export_table($headers,$rows){echo '<table border="1" cellspacing="0" cellpadding="4"><thead><tr>';foreach($headers as $hd)echo '<th>'.h($hd).'</th>';echo '</tr></thead><tbody>';foreach($rows as $row){echo '<tr>';foreach($row as $cell)echo '<td>'.h($cell).'</td>';echo '</tr>';}echo '</tbody></table>';}

if($format==='word'){
 header('Content-Type: application/msword; charset=utf-8');
 header('Content-Disposition: attachment; filename="'.$safe.'.doc"');
 echo '<html><head><meta charset="utf-8"><style>body{font-family:"Times New Roman",serif;font-size:11pt}table{border-collapse:collapse;width:100%}th{background:#eef4ff}h2{text-align:center}</style></head><body>';
 echo '<h2>'.h(setting('nama_sekolah')).'</h2><h3 style="text-align:center">'.h($title).'</h3>';
 export_table($headers,$rows);
 echo '</body></html>';exit;
}
if($format==='excel'){
 header('Content-Type: application/vnd.ms-excel; charset=utf-8');
 header('Content-Disposition: attachment; filename="'.$safe.'.xls"');
 echo '<html><head><meta charset="utf-8"><style>table{border-collapse:collapse}th{background:#eef4ff;font-weight:bold}</style></head><body>';
 echo '<h3>'.h(setting('nama_sekolah')).' - '.h($title).'</h3>';
 export_table($headers,$rows);
 echo '</body></html>';exit;
}
// Cetak & PDF: tampilkan halaman ramah-print. format=cetak -> manual (tombol cetak), format=pdf -> auto dialog cetak
$auto=($format==='pdf');
?><!doctype html><html lang="id"><head><meta charset="utf-8"><title><?=h($title)?></title><style>@page{size:A4 landscape;margin:12mm}body{font-family:Arial,Helvetica,sans-serif;font-size:10.5pt;color:#111;margin:0}.toolbar{position:sticky;top:0;background:#eef4ff;padding:9px}.toolbar button{padding:8px 13px;margin-right:5px}.wrap{max-width:1000px;margin:15px auto}.kop{text-align:center;border-bottom:3px double #111;padding-bottom:8px}.kop b{font-size:16px}.kop div{font-size:11px}h3{text-align:center;margin:14px 0}table{border-collapse:collapse;width:100%}th,td{border:1px solid #222;padding:5px 7px}th{background:#f0f0f0;text-align:center}.ttd{margin-top:36px;width:100%}.ttd .tanggal{text-align:right;width:280px;margin-left:auto}@media print{.no-print{display:none}.wrap{margin:0;max-width:none}}</style></head><body<?= $auto?' onload="window.print()"':''?>><div class="toolbar no-print"><button onclick="window.print()">🖨 Cetak / Simpan PDF</button><button onclick="history.back()">← Kembali</button></div><div class="wrap">
<div class="kop"><b><?=h(setting('nama_sekolah'))?></b><div><?=h(setting('kecamatan'))?> — <?=h(setting('kabupaten'))?></div><div><?=h(setting('alamat_sekolah'))?> <?=h(setting('telepon_sekolah'))?></div></div>
<h3><?=h($title)?></h3>
<?php export_table($headers,$rows); ?>
<div class="ttd"><div class="tanggal"><?=h(setting('kabupaten'))?>, <?=h(tanggal_id(date('Y-m-d')))?></div><table style="border:none;width:100%;margin-top:10px"><tr>
<td style="border:none;width:50%;text-align:center;vertical-align:top">Bendahara<br><br><br><br><b><?=h(setting('nama_bendahara'))?></b><br><?=setting('nip_bendahara')?'NIP. '.h(setting('nip_bendahara')):'&nbsp;'?></td>
<td style="border:none;width:50%;text-align:center;vertical-align:top">Kepala Sekolah<br><br><br><br><b><?=h(setting('nama_kepala'))?></b><br>NIP. <?=h(setting('nip_kepala'))?></td>
</tr></table></div>
</div></body></html>
