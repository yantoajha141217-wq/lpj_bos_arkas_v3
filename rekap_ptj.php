<?php
require_once 'auth.php'; require_login();
$year=(int)($_GET['tahun']??date('Y'));
if($year<2020)$year=2020;
$periode=$_GET['periode']??'';
$periodeOptions=['Triwulan 1','Triwulan 2','Triwulan 3','Triwulan 4','Semester 1','Semester 2','Tahunan'];
if(!in_array($periode,$periodeOptions,true))$periode='Tahunan';

// Rentang bulan untuk periode
$bulanMap=['Triwulan 1'=>[1,3],'Triwulan 2'=>[4,6],'Triwulan 3'=>[7,9],'Triwulan 4'=>[10,12],'Semester 1'=>[1,6],'Semester 2'=>[7,12],'Tahunan'=>[1,12]];
[$m1,$m2]=$bulanMap[$periode];
$tgl1=sprintf('%04d-%02d-01',$year,$m1);
$tgl2=date('Y-m-t',mktime(0,0,0,$m2,1,$year));

// Anggaran per tahun
$bg=$db->prepare('SELECT COALESCE(SUM(pagu),0) pagu,COALESCE(SUM(realisasi),0) realisasi,COUNT(*) jml FROM budgets WHERE tahun=?');
$bg->bind_param('i',$year);$bg->execute();$b=$bg->get_result()->fetch_assoc();

// Kas dalam rentang periode
$cs=$db->prepare("SELECT COALESCE(SUM(penerimaan),0) masuk,COALESCE(SUM(pengeluaran),0) keluar FROM cash_transactions WHERE tanggal BETWEEN ? AND ?");
$cs->bind_param('ss',$tgl1,$tgl2);$cs->execute();$c=$cs->get_result()->fetch_assoc();

// Pajak dalam periode
$tx=$db->prepare("SELECT jenis_pajak,COALESCE(SUM(bruto),0) bruto,COALESCE(SUM(pajak),0) pajak,COUNT(*) jml FROM tax_transactions WHERE tanggal BETWEEN ? AND ? GROUP BY jenis_pajak ORDER BY jenis_pajak");
$tx->bind_param('ss',$tgl1,$tgl2);$tx->execute();$taxRs=$tx->get_result();
$taxTot=['bruto'=>0,'pajak'=>0,'jml'=>0];
while($r=$taxRs->fetch_assoc()){$taxTot['bruto']+=$r['bruto'];$taxTot['pajak']+=$r['pajak'];$taxTot['jml']+=$r['jml'];$taxRows[]=$r;}

// Dokumen dalam periode
$ds=$db->prepare("SELECT type,COUNT(*) jml,COALESCE(SUM(total),0) total FROM documents WHERE tanggal BETWEEN ? AND ? GROUP BY type ORDER BY type");
$ds->bind_param('ss',$tgl1,$tgl2);$ds->execute();$docRs=$ds->get_result();
$docTot=['jml'=>0,'total'=>0];$docRows=[];
while($r=$docRs->fetch_assoc()){$docTot['jml']+=$r['jml'];$docTot['total']+=$r['total'];$docRows[]=$r;}

// Berkas arsip per tahun+periode
$fa=$db->prepare('SELECT * FROM file_arsip WHERE tahun=? AND periode=? ORDER BY id DESC');
$fa->bind_param('is',$year,$periode);$fa->execute();$arsipRs=$fa->get_result();

// Rekap semua tahun (2020 - sekarang+1)
$rekap=[];
$yr=range(date('Y')+1,2020);
$rb=$db->query('SELECT tahun,COALESCE(SUM(pagu),0) pagu,COALESCE(SUM(realisasi),0) realisasi FROM budgets GROUP BY tahun');
while($r=$rb->fetch_assoc())$rekap[(int)$r['tahun']]['b']=$r;
$rc=$db->query("SELECT YEAR(tanggal) y,COALESCE(SUM(penerimaan),0) masuk,COALESCE(SUM(pengeluaran),0) keluar FROM cash_transactions GROUP BY YEAR(tanggal)");
while($r=$rc->fetch_assoc())$rekap[(int)$r['y']]['c']=$r;
$rp=$db->query("SELECT YEAR(tanggal) y,COALESCE(SUM(pajak),0) pajak,COALESCE(SUM(bruto),0) bruto FROM tax_transactions GROUP BY YEAR(tanggal)");
while($r=$rp->fetch_assoc())$rekap[(int)$r['y']]['t']=$r;

$rincian=$db->prepare("SELECT tanggal,jenis,uraian,nomor_bukti,penerimaan,pengeluaran,sumber_dana FROM cash_transactions WHERE tanggal BETWEEN ? AND ? ORDER BY tanggal,id");
$rincian->bind_param('ss',$tgl1,$tgl2);$rincian->execute();$rincianRs=$rincian->get_result();
$paguPer=$b['pagu']>0?($b['realisasi']/$b['pagu']*100):0;
$keluarPer=$b['pagu']>0?($c['keluar']/$b['pagu']*100):0;
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Rekapan Pertanggungjawaban</title><link rel="stylesheet" href="assets/app.css"><style>@media print{.sidebar,.no-print{display:none!important}.main{margin:0!important}}</style></head><body><div class="app"><?php include 'parts/sidebar.php';?><main class="main"><?php include 'parts/top.php';?><section class="content">
<div class="page-title"><div><div class="crumb">Pelaporan</div><h1>Rekapan Pertanggungjawaban</h1><p>Rekap anggaran, kas, pajak dan dokumen per tahun & periode (Triwulan / Semester / Tahunan), tahun 2020 s.d. berikutnya.</p></div><button class="btn secondary no-print" onclick="window.print()">🖨 Cetak</button></div>
<div class="tabs no-print">
<?php foreach($periodeOptions as $p):?><a class="<?=$p===$periode?'active':''?>" href="?tahun=<?=$year?>&periode=<?=urlencode($p)?>"><?=h($p)?></a><?php endforeach;?>
</div>
<div class="card no-print"><form class="searchbar">
  <label class="label" style="margin:0">Tahun</label>
  <select name="tahun"><?php foreach(range(date('Y')+1,2020) as $y):?><option <?=$y===$year?'selected':''?>><?=$y?></option><?php endforeach;?></select>
  <input type="hidden" name="periode" value="<?=h($periode)?>">
  <button class="btn primary">Tampilkan</button>
</form></div><br>
<div class="cards">
  <div class="card stat"><div class="num"><?=rupiah($b['pagu'])?></div><div class="label">Pagu Anggaran <?=$year?></div></div>
  <div class="card stat"><div class="num"><?=rupiah($b['realisasi'])?></div><div class="label">Realisasi RKAS (<?=round($paguPer,2)?>%)</div></div>
  <div class="card stat"><div class="num"><?=rupiah($c['masuk'])?></div><div class="label">Penerimaan Kas — <?=h($periode)?></div></div>
  <div class="card stat"><div class="num"><?=rupiah($c['keluar'])?></div><div class="label">Pengeluaran Kas — <?=h($periode)?> (<?=round($keluarPer,2)?>%)</div></div>
</div><br>
<div class="grid2">
<div class="card"><div class="section-head">Ringkasan Pertanggungjawaban — <?=h($periode)?> Tahun <?=$year?></div>
<table class="table"><tr><th>Periode</th><td><?=h($periode)?> (<?=tanggal_id($tgl1)?> s.d. <?=tanggal_id($tgl2)?>)</td></tr>
<tr><th>Total Penerimaan</th><td><?=rupiah($c['masuk'])?></td></tr>
<tr><th>Total Pengeluaran</th><td><?=rupiah($c['keluar'])?></td></tr>
<tr><th>Saldo Periode</th><td><b><?=rupiah($c['masuk']-$c['keluar'])?></b></td></tr>
<tr><th>Jumlah Dokumen</th><td><?=$docTot['jml']?> dokumen (nilai <?=rupiah($docTot['total'])?>)</td></tr>
<tr><th>Total Pajak</th><td><?=rupiah($taxTot['pajak'])?> dari bruto <?=rupiah($taxTot['bruto'])?> (<?=$taxTot['jml']?> transaksi)</td></tr>
<tr><th>Kegiatan RKAS</th><td><?=$b['jml']?> kegiatan</td></tr></table></div>
<div class="card"><div class="section-head">Dokumen per Jenis — <?=h($periode)?> <?=$year?></div>
<div class="table-wrap"><table class="table"><thead><tr><th>Jenis</th><th>Jumlah</th><th>Total Nilai</th></tr></thead><tbody>
<?php if(empty($docRows)):?><tr><td colspan="3" class="empty">Tidak ada dokumen pada periode ini.</td></tr><?php else:foreach($docRows as $d):?>
<tr><td><?=h($d['type'])?></td><td><?=$d['jml']?></td><td><?=rupiah($d['total'])?></td></tr><?php endforeach;endif;?></tbody></table></div></div>
</div><br>
<div class="card"><div class="section-head">Rekap Pajak — <?=h($periode)?> <?=$year?></div>
<div class="table-wrap"><table class="table"><thead><tr><th>No</th><th>Jenis Pajak</th><th>Bruto</th><th>Pajak</th><th>Jumlah Transaksi</th></tr></thead><tbody>
<?php if(empty($taxRows)):?><tr><td colspan="5" class="empty">Tidak ada transaksi pajak pada periode ini.</td></tr><?php else:$n=1;foreach($taxRows as $t):?>
<tr><td><?=$n++?></td><td><?=h($t['jenis_pajak'])?></td><td><?=rupiah($t['bruto'])?></td><td><?=rupiah($t['pajak'])?></td><td><?=$t['jml']?></td></tr><?php endforeach;endif;?></tbody></table></div></div><br>
<div class="card"><div class="section-head">Rincian Kas — <?=h($periode)?> <?=$year?></div>
<div class="table-wrap"><table class="table"><thead><tr><th>No</th><th>Tanggal</th><th>Jenis</th><th>Uraian</th><th>No. Bukti</th><th>Penerimaan</th><th>Pengeluaran</th></tr></thead><tbody>
<?php if(!$rincianRs->num_rows):?><tr><td colspan="7" class="empty">Tidak ada transaksi kas pada periode ini.</td></tr><?php else:$n=1;while($r=$rincianRs->fetch_assoc()):?>
<tr><td><?=$n++?></td><td><?=h(tanggal_id($r['tanggal']))?></td><td><span class="pill"><?=h($r['jenis'])?></span></td><td><?=h($r['uraian'])?></td><td><?=h($r['nomor_bukti'])?></td><td><?=rupiah($r['penerimaan'])?></td><td><?=rupiah($r['pengeluaran'])?></td></tr><?php endwhile;endif;?></tbody></table></div></div><br>
<div class="card"><div class="section-head">Berkas Arsip — <?=h($periode)?> <?=$year?></div>
<div class="table-wrap"><table class="table"><thead><tr><th>No</th><th>Judul</th><th>Kategori</th><th>Nama File</th><th>Aksi</th></tr></thead><tbody>
<?php if(!$arsipRs->num_rows):?><tr><td colspan="5" class="empty">Belum ada berkas untuk periode ini.</td></tr><?php else:$n=1;while($a=$arsipRs->fetch_assoc()):?>
<tr><td><?=$n++?></td><td><b><?=h($a['judul'])?></b></td><td><span class="pill"><?=h($a['kategori'])?></span></td><td><?=h($a['original_name'])?></td><td><a class="btn success" href="uploads/file_arsip/<?=h($a['file_name'])?>" target="_blank" download="<?=h($a['original_name'])?>">⬇ Unduh</a></td></tr><?php endwhile;endif;?></tbody></table></div></div><br>
<div class="card"><div class="section-head">Rekap Pertanggungjawaban Semua Tahun</div>
<div class="table-wrap"><table class="table"><thead><tr><th>No</th><th>Tahun</th><th>Pagu</th><th>Realisasi RKAS</th><th>% Realisasi</th><th>Penerimaan Kas</th><th>Pengeluaran Kas</th><th>Saldo Kas</th><th>Pajak</th></tr></thead><tbody>
<?php $n=1;foreach(range(date('Y')+1,2020) as $y):$bb=$rekap[$y]['b']??['pagu'=>0,'realisasi'=>0];$cc=$rekap[$y]['c']??['masuk'=>0,'keluar'=>0];$tt=$rekap[$y]['t']??['pajak'=>0];
$p=$bb['pagu']>0?($bb['realisasi']/$bb['pagu']*100):0;$aktif=($bb['pagu']>0||$cc['masuk']>0||$cc['keluar']>0||$tt['pajak']>0);
if(!$aktif&&$y>date('Y'))continue;?>
<tr <?=$y===$year?'style="background:#fff7e6"':''?>><td><?=$n++?></td><td><b><?=$y?></b></td><td><?=rupiah($bb['pagu'])?></td><td><?=rupiah($bb['realisasi'])?></td><td><?=round($p,2)?>%</td><td><?=rupiah($cc['masuk'])?></td><td><?=rupiah($cc['keluar'])?></td><td><?=rupiah($cc['masuk']-$cc['keluar'])?></td><td><?=rupiah($tt['pajak'])?></td></tr>
<?php $n++;endforeach;?></tbody></table></div>
<p class="mini-note">Baris tahun tanpa data (di atas tahun berjalan) disembunyikan. Dropdown tahun otomatis bertambah setiap tahun berjalan (2020 s.d. selamanya).</p></div>
</section></main></div></body></html>
