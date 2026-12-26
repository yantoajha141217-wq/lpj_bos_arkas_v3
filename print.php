<?php require_once 'auth.php';require_login();$id=(int)($_GET['id']??0);$s=$db->prepare('SELECT * FROM documents WHERE id=?');$s->bind_param('i',$id);$s->execute();$d=$s->get_result()->fetch_assoc();if(!$d)die('Dokumen tidak ditemukan.');$kwfmt=$_GET['format']??'1';$s=$db->prepare('SELECT * FROM document_items WHERE document_id=? ORDER BY id');$s->bind_param('i',$id);$s->execute();$items=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s=$db->prepare('SELECT * FROM document_photos WHERE document_id=? ORDER BY id');$s->bind_param('i',$id);$s->execute();$photos=$s->get_result()->fetch_all(MYSQLI_ASSOC);
?><!doctype html><html lang="id"><head><meta charset="utf-8"><title><?=h($d['type'])?> - <?=h($d['nomor'])?></title><style>@page{size:A4;margin:13mm}body{font-family:"Times New Roman",serif;font-size:12pt;color:#111;margin:0}.toolbar{position:sticky;top:0;background:#eef4ff;padding:9px;font-family:Arial,sans-serif}.toolbar button{padding:8px 13px;margin-right:5px}.paper{max-width:96%;margin:15px auto}.kop{display:flex;align-items:center;border-bottom:3px double #111;padding-bottom:8px}.logo{width:72px;height:72px;object-fit:contain}.koptext{flex:1;text-align:center}.koptext b{display:block;font-size:17px}.koptext div{font-size:11px}.title{text-align:center;font-weight:bold;text-transform:uppercase;font-size:16px;margin-top:18px}.sub{text-align:center;margin-top:4px}.info{width:100%;border-collapse:collapse;margin:13px 0}.info td{padding:3px 5px}.party{display:flex;gap:15px}.box{border:1px solid #222;padding:9px;flex:1;min-height:105px}.tbl{width:100%;border-collapse:collapse}.tbl th,.tbl td{border:1px solid #222;padding:6px}.tbl th{text-align:center}.right{text-align:right}.center{text-align:center}.signature{width:270px;text-align:center;margin:35px 0 0 auto}.photos{page-break-before:always}.photos h3{text-align:center}.photo-grid{display:flex;flex-wrap:wrap;justify-content:center;align-items:flex-start;gap:12px}.photo-grid>div{width:calc(50% - 6px)}.photo-grid img{width:100%;height:250px;object-fit:contain;border:1px solid #aaa}@media print{.no-print{display:none}.paper{margin:0;max-width:none}} </style></head><body class="<?= $d['type']==='Surat Pesanan'?'surat-pesanan':'' ?>"<?=isset($_GET['pdf'])?' onload="window.print()"':''?>><div class="toolbar no-print"><button onclick="window.print()">🖨 Cetak / Simpan PDF</button><button onclick="location='dokumen.php?type='+encodeURIComponent('<?=h($d['type'])?>')">← Kembali</button><?php if($d['type']==='Kwitansi'):?><button onclick="location='?id=<?=$id?>&format=1<?=isset($_GET['pdf'])?'&pdf=1':''?>'">Format 1 (Terisi)</button><button onclick="location='?id=<?=$id?>&format=2<?=isset($_GET['pdf'])?'&pdf=1':''?>'">Format 2 (Form)</button><a href="export.php?page=kwitansi2&id=<?=$id?>&format=word"><button type="button">📝 Word</button></a><a href="export.php?page=kwitansi2&id=<?=$id?>&format=excel"><button type="button">📊 Excel</button></a><?php elseif($d['type']==='Tanda Terima'):?><button onclick="location='?id=<?=$id?>&format=transport<?=isset($_GET['pdf'])?'&pdf=1':''?>'">Format Transportasi</button><?php endif;?><?php if($d['type']!=='Surat Pesanan'):?><select id="psize" onchange="pgApply()" style="padding:7px;margin-left:8px"><option value="A4">A4 210 x 297 mm</option><option value="100mm 150mm">10 x 15 cm (4 x 6 in)</option><option value="127mm 178mm">13 x 18 cm (5 x 7 in)</option><option value="A6">A6 105 x 148 mm</option><option value="A5">A5 148 x 210 mm</option><option value="B5">B5 182 x 257 mm</option><option value="128mm 182mm">B6 128 x 182 mm</option><option value="90mm 130mm">9 x 13 cm (3,5 x 5 in)</option><option value="127mm 203mm">5 x 8 in (127 x 203 mm)</option><option value="203mm 254mm">20 x 25 cm (8 x 10 in)</option><option value="215mm 330mm">F4/Folio 215 x 330 mm</option><option value="Letter">Letter 216 x 279 mm</option><option value="216mm 330mm">8.5 x 13 in (216 x 330 mm)</option><option value="215mm 345mm">India-Legal 215 x 345 mm</option><option value="Legal">Legal 8.5 x 14 in (216 x 356 mm)</option><option value="A3">A3 297 x 420 mm</option><option value="329mm 483mm">A3+ 329 x 483 mm</option><option value="A2">A2 420 x 594 mm</option><option value="B4">B4 257 x 364 mm</option><option value="B3">B3 364 x 515 mm</option><option value="270mm 390mm">8K 270 x 390 mm</option><option value="195mm 270mm">16K 195 x 270 mm</option><option value="160mm 90mm">Ukuran lebar 16:9 (4 x 7,11 in)</option><option value="100mm 148mm">100 x 148 mm</option><option value="105mm 241mm">Amplop #10 105 x 241 mm</option><option value="110mm 220mm">Amplop DL 110 x 220 mm</option><option value="80mm auto">Struk 80mm</option></select><select id="porient" onchange="pgApply()" style="padding:7px"><option value="portrait">Tegak (Portrait)</option><option value="landscape">Miring (Landscape)</option></select><select id="pmargin" onchange="pgApply()" style="padding:7px"><option value="13mm">Margin Normal</option><option value="8mm">Margin Sempit</option><option value="20mm">Margin Lebar</option><option value="0mm">Tanpa Margin</option></select><?php endif;?></div><div class="paper">
<?php if(!in_array($d['type'],['Kwitansi','Surat Pesanan'],true)): ?><div class="kop"><?php if(setting('logo_kiri')):?><img class="logo" src="uploads/logo/<?=h(setting('logo_kiri'))?>"><?php endif;?><div class="koptext"><b><?=h(setting('nama_sekolah'))?></b><div><?=h(setting('kecamatan'))?></div><div><?=h(setting('kabupaten'))?></div><div><?=h(setting('alamat_sekolah'))?> <?=h(setting('telepon_sekolah'))?></div></div><?php if(setting('logo_kanan')):?><img class="logo" src="uploads/logo/<?=h(setting('logo_kanan'))?>"><?php endif;?></div>
<div class="title"><?=h($d['type'])?></div><div class="sub">Nomor: <?=h($d['nomor'])?></div><table class="info"><tr><td width="18%">Judul / Catatan</td><td>: <?=h($d['judul'])?></td></tr><tr><td>Tanggal</td><td>: <?=h(tanggal_id($d['tanggal']))?></td></tr><tr><td>Tempat</td><td>: <?=h($d['tempat'])?></td></tr></table><?php endif; ?>
<?php if($d['type']==='Kwitansi'): ?><style>
.kw-wrap{border:1px solid #111;padding:3px;margin:14px auto 0;max-width:96%;font-family:"Times New Roman",serif}
.kw-inner{border:1px solid #111;padding:16px 26px 24px}
@page{size:A4;margin:13mm}
@media print{
.kw-wrap{margin:0 auto;max-width:100%;page-break-inside:avoid}
.kw-amount,.kw2-par{-webkit-print-color-adjust:exact;print-color-adjust:exact}
}
.kw-head{display:flex;align-items:center;gap:12px;border-bottom:3px double #111;padding-bottom:10px}
.kw-head .logo{width:62px;height:62px}
.kw-head .koptext b{font-size:14.5px;letter-spacing:.5px}
.kw-spacer{flex:0 0 165px}
.kw-no{flex:0 0 165px;text-align:right;font-size:12pt;min-width:0}
.kw-no b{text-decoration:underline;word-break:break-word}
.kw-title{text-align:center;font-weight:bold;font-size:20pt;letter-spacing:10px;text-decoration:underline;text-underline-offset:6px;margin:14px 0 6px;text-indent:10px}
.kw-terima{font-size:12.5pt;margin:10px 0 8px;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.kw-terima b{text-decoration:underline;text-underline-offset:3px}
.kw-amount{display:inline-block;border:2px solid #111;padding:7px 30px;font-weight:bold;font-size:13pt;transform:skewX(-14deg);margin-left:12px;background:#f5f5f5;border-radius:2px;white-space:nowrap}
.kw-amount span{display:inline-block;transform:skewX(14deg)}
.kw-row{display:flex;align-items:flex-start;gap:8px;font-size:12pt;margin:9px 0}
.kw-kolom{flex:0 0 175px;letter-spacing:.3px}
.kw-kolom2{flex:0 0 16px;text-align:center}
.kw-nilai{flex:1;font-weight:bold;line-height:1.45}
.kw-nilai.tdk{font-weight:normal;font-style:italic}
.kw-signrow{width:100%;margin-top:42px;font-size:11.5pt;text-align:center;border-collapse:collapse;table-layout:fixed}
.kw-signrow td{width:33.3%;vertical-align:top;padding:0 6px;line-height:1.5}
.kw-headrow{height:92px;vertical-align:top}
.kw-signdesc{font-size:11pt}
.kw-name{font-weight:bold;text-decoration:underline;text-underline-offset:3px;overflow-wrap:break-word}
.kw-nip{font-size:11pt}
.kw-screen-note{display:none}
<?php if($d['type']==='Kwitansi'):?>.signature,.photos{display:none}<?php endif;?>
.kw-no-print{<?php if($d['type']==='Kwitansi'):?>display:none;<?php endif;?>}
@media print{
.kw-no-print{display:none!important}
.kw-wrap{page-break-inside:avoid}
.kw2{page-break-inside:avoid}
.paper{margin:0!important;max-width:none!important}
}
<?php if($kwfmt==='2'): ?>.kw-wrap{display:none}<?php else: ?>.kw2{display:none}<?php endif; ?>
.kw2{font-family:"Times New Roman",serif;font-size:12pt;color:#111;padding:6px 4px}
@media print{.kw2{padding:0}}
.kw2 h1{text-align:center;font-weight:bold;font-size:21pt;letter-spacing:10px;text-decoration:underline;text-underline-offset:6px;margin:0 0 12px;text-indent:10px}
.kw2-no{text-align:center;margin-bottom:22px;font-size:12.5pt}
.kw2-no b{text-decoration:underline;text-underline-offset:3px}
.kw2-row{display:flex;margin:12px 0;font-size:12.5pt;line-height:1.6}
.kw2-lbl{flex:0 0 180px;font-weight:bold;letter-spacing:.3px}
.kw2-c2{flex:0 0 16px}
.kw2-val{flex:1;min-width:0}
.kw2-par{display:inline-block;border:2px solid #111;padding:7px 28px;transform:skewX(-14deg);font-weight:bold;background:#f5f5f5;border-radius:2px;vertical-align:middle;white-space:nowrap}
.kw2-par span{display:inline-block;transform:skewX(14deg)}
.kw2-line{border-bottom:1px solid #444;height:28px;font-size:12pt}
.kw2-sign{width:100%;margin-top:56px;border-collapse:collapse;font-size:11.5pt;table-layout:fixed}
.kw2-sign td{width:33.3%;vertical-align:top;padding:0 8px;text-align:center;line-height:1.5}
.kw2-headrow{height:118px;vertical-align:top}
.kw2-name{font-weight:bold;text-decoration:underline;text-underline-offset:3px;overflow-wrap:break-word}
.kw2-nip{font-size:11pt;font-weight:normal}
.kw2-und2{border-bottom:1px solid #444;height:30px;margin-top:60px}
</style>
<div class="kw-wrap"><div class="kw-inner">
<div class="kw-head"><div class="kw-spacer"><?php if(setting('logo_kiri')):?><img class="logo" src="uploads/logo/<?=h(setting('logo_kiri'))?>"><?php endif;?></div><div class="koptext"><b><?=h(setting('nama_sekolah'))?></b><div><?=h(setting('kecamatan'))?></div><div><?=h(setting('kabupaten'))?></div><div><?=h(setting('alamat_sekolah'))?> <?=h(setting('telepon_sekolah'))?></div></div><div class="kw-no"><?php if(trim($d['nomor'])):?>No: <b><?=h($d['nomor'])?></b><?php endif;?></div></div>
<div class="kw-title">KWITANSI</div>
<div class="kw-terima">SUDAH TERIMA DARI <b><?=h($d['pembeli_nama']?:setting('nama_sekolah'))?></b></div>
<div class="kw-terima">BANYAKNYA UANG<span class="kw-amount"><span>Rp <?=number_format((float)$d['total'],0,',','.')?>,-</span></span></div>
<div class="kw-row"><div class="kw-kolom">UNTUK PEMBAYARAN</div><div class="kw-kolom2">:</div><div class="kw-nilai"><?=h($d['judul']?:$d['tujuan'])?></div></div>
<div class="kw-row"><div class="kw-kolom">TERBILANG</div><div class="kw-kolom2">:</div><div class="kw-nilai tdk"><?=((float)$d['total']>0)?h(ucwords(trim(terbilang($d['total'])))).' rupiah':'-'?></div></div>
<div class="kw-row"><div class="kw-kolom">TANGGAL</div><div class="kw-kolom2">:</div><div class="kw-nilai"><?=h(tanggal_id($d['tanggal']))?></div></div>
<table class="kw-signrow"><tr class="kw-headrow">
<td><div class="kw-signdesc">Setuju Bayar,<br><?=h(setting('nama_sekolah'))?></div></td>
<td><div class="kw-signdesc">Lunas Bayar,<br><?=h($d['tempat']?:setting('kabupaten'))?>, <?=h(tanggal_id($d['tanggal']))?></div></td>
<td><div class="kw-signdesc">Yang Menerima,</div></td>
</tr><tr>
<td><div class="kw-name"><?=h(setting('nama_kepala'))?></div><div class="kw-nip"><?=setting('nip_kepala')?'NIP. '.h(setting('nip_kepala')):'&nbsp;'?></div></td>
<td><div class="kw-name"><?=h(setting('nama_bendahara'))?></div><div class="kw-nip"><?=setting('nip_bendahara')?'NIP. '.h(setting('nip_bendahara')):'&nbsp;'?></div></td>
<td><div class="kw-name"><?=h($d['penerima_nama']?:$d['penjual_nama'])?></div><div class="kw-nip"><?=$d['penerima_nip']?'NIP. '.h($d['penerima_nip']):'&nbsp;'?></div></td>
</tr></table>
</div></div>
<div class="kw2">
<h1>KWITANSI</h1>
<div class="kw2-no"><?php if(trim($d['nomor'])):?>Nomor : <b><?=h($d['nomor'])?></b><?php endif;?></div>
<div class="kw2-row"><span class="kw2-lbl">SUDAH TERIMA DARI</span><span class="kw2-c2">:</span><span class="kw2-val"><b><?=h($d['pembeli_nama']?:('Bendahara BOS UPT. '.setting('nama_sekolah')))?></b><br><?=h('Kec. '.setting('kecamatan').' Kab. '.setting('kabupaten'))?></span></div>
<div class="kw2-row"><span class="kw2-lbl">BANYAKNYA UANG</span><span class="kw2-c2">:</span><span class="kw2-val"><span class="kw2-par"><span>Rp. <?=((float)$d['total']>0)?number_format((float)$d['total'],0,',','.'):''?></span></span></span></div>
<div class="kw2-row"><span class="kw2-lbl">UNTUK PEMBAYARAN</span><span class="kw2-c2">:</span><span class="kw2-val"><div class="kw2-line"><?=h($d['judul'])?></div><div class="kw2-line"></div></span></div>
<div class="kw2-row"><span class="kw2-lbl">TERBILANG</span><span class="kw2-c2">:</span><span class="kw2-val"><div class="kw2-line"><?=((float)$d['total']>0)?h(ucwords(trim(terbilang($d['total'])))).' rupiah':'-'?></div><div class="kw2-line"></div></span></div>
<table class="kw2-sign"><tr class="kw2-headrow">
<td>Setuju Bayar :<br><br>Kepala Sekolah<br><?=h(setting('nama_sekolah'))?></td>
<td>Lunas Bayar : <?=h(setting('kabupaten'))?><br>Tanggal <?=h(tanggal_id($d['tanggal']))?><br>Bendahara<br><?=h(setting('nama_sekolah'))?></td>
<td>Yang Menerima :</td>
</tr><tr>
<td><div class="kw2-name"><?=h(setting('nama_kepala'))?></div><div class="kw2-nip"><?=setting('nip_kepala')?'NIP. '.h(setting('nip_kepala')):'&nbsp;'?></div></td>
<td><div class="kw2-name"><?=h(setting('nama_bendahara'))?></div><div class="kw2-nip"><?=setting('nip_bendahara')?'NIP. '.h(setting('nip_bendahara')):'&nbsp;'?></div></td>
<td><div class="kw2-name"><?=h($d['penerima_nama'])?></div><div class="kw2-nip"><?=$d['penerima_nip']?'NIP. '.h($d['penerima_nip']):'&nbsp;'?></div></td>
</tr></table>
</div>
<?php elseif($d['type']==='Tanda Terima' && $kwfmt==='transport'): ?>
<style>
.kop,.title,.sub,.info,.signature,.photos{display:none}
.ttt{font-family:"Times New Roman",serif;color:#111}
.ttt-no{text-align:center;margin-top:8px;font-size:12pt}
.ttt h2{margin:0;text-align:center;font-size:15pt}
.ttt h3{margin:4px 0 0;text-align:center;font-size:12.5pt;text-decoration:underline}
.ttt .row{display:flex;margin:7px 0;font-size:12pt;align-items:baseline}
.ttt .lbl{flex:0 0 195px;font-weight:bold}
.ttt .c2{flex:0 0 14px}
.ttt .val{flex:1}
.ttt .arrow{display:inline-block;border-top:1.5px solid #111;border-bottom:1.5px solid #111;padding:6px 22px;transform:skewX(-16deg);font-weight:bold;max-width:460px}
.ttt .arrow span{display:inline-block;transform:skewX(16deg)}
.ttt table{width:100%;border-collapse:collapse;font-size:10pt;margin-top:12px}
.ttt th,.ttt td{border:1px solid #111;padding:4px 5px;vertical-align:top}
.ttt-foot th,.ttt-foot td{border:none;padding:0}
.ttt th{text-align:center}
.ttt .c{text-align:center}.ttt .r{text-align:right}
.ttt .total-row td{font-size:12pt;padding:8px}
.ttt-foot{width:100%;margin-top:36px;border-collapse:collapse;font-size:11.5pt;table-layout:fixed}
.ttt-foot td{vertical-align:top;text-align:left}
.ttt-foot .sp{height:58px}
.ttt-foot .nm{font-weight:bold}
</style>
<div class="ttt">
<h2>TANDA TERIMA TRANSPORTASI</h2>
<h3>KEGIATAN KELOMPOK KERJA GURU (KKG) - <?=h($d['judul'])?></h3>
<div class="ttt-no"><?php if(trim($d['nomor'])):?>Nomor : <b><?=h($d['nomor'])?></b><?php endif;?></div>
<div class="row"><span class="lbl">SUDAH TERIMA DARI</span><span class="c2">:</span><span class="val"><b><?=h($d['pembeli_nama']?:('Bendahara BOS-UPT. '.setting('nama_sekolah').' Kec. '.setting('kecamatan')))?></b></span></div>
<div class="row"><span class="lbl">UANG SEJUMLAH</span><span class="c2">:</span><span class="val"><span class="arrow"><span><?=((float)$d['total']>0)?h(ucwords(trim(terbilang($d['total'])))).' rupiah':'-'?></span></span></span></div>
<div class="row"><span class="lbl">UNTUK PEMBAYARAN</span><span class="c2">:</span><span class="val"><b>Transport <?=h($d['tujuan']?:'Kegiatan KKG')?></b></span></div>
<div class="row"><span class="lbl">Pada Tahap ke</span><span class="c2">:</span><span class="val"><?=h(($d['nomor_bukti']??'') ?: '-')?></span></div>
<div class="row"><span class="lbl">Bulan</span><span class="c2">:</span><span class="val"><?=h($d['tempat']?:'-')?></span></div>
<table>
<tr><th colspan="8">DAFTAR PENERIMA UANG TRANSPORTASI KEGIATAN KELOMPOK KERJA GURU (KKG)</th></tr>
<tr><th>1</th><th>2</th><th>3</th><th>4</th><th>5</th><th>6</th><th>7</th><th>8</th></tr>
<tr><th>No</th><th>Nama Guru</th><th>Gol</th><th>Jabatan</th><th>Bulan</th><th>Perhitungan</th><th>Jumlah Diterima</th><th>Tanda Tangan</th></tr>
<?php $n=1;foreach($items as $it):?><tr>
<td class="c"><?=$n++?></td>
<td><?=h($it['nama_barang'])?></td>
<td class="c"><?=h($it['keterangan'])?></td>
<td><?=h($it['satuan'])?></td>
<td class="c"><?=h($d['tempat'])?></td>
<td class="c"><?=h('1 Orang x '.rtrim(rtrim(number_format((float)$it['volume'],2,'.',','),'0'),'.')." Bulan x ".rupiah($it['harga']))?></td>
<td class="r"><?=rupiah($it['jumlah'])?></td>
<td style="width:90px"></td>
</tr><?php endforeach;?>
<tr class="total-row"><td colspan="6" class="c"><b>JUMLAH</b></td><td class="r"><b><?=rupiah($d['total'])?></b></td><td></td></tr>
</table>
<table class="ttt-foot"><tr>
<td style="width:50%">Diketahui / Disetujuhi Oleh :<br>Ka. UPT. <?=h(setting('nama_sekolah').' Kec. '.setting('kecamatan'))?><div class="sp"></div><div class="nm"><?=h(setting('nama_kepala'))?></div><div><?=setting('nip_kepala')?'NIP. '.h(setting('nip_kepala')):'&nbsp;'?></div></td>
<td style="width:50%"><div><?=h($d['tempat']?:setting('kecamatan'))?>, <?=h(tanggal_id($d['tanggal']))?></div>Bendahara BOS - <?=h(setting('nama_sekolah'))?><div class="sp"></div><div class="nm"><?=h(setting('nama_bendahara'))?></div><div><?=setting('nip_bendahara')?'NIP. '.h(setting('nip_bendahara')):'&nbsp;'?></div></td>
</tr></table>
</div>
<?php elseif($d['type']==='Tanda Terima'): ?>
<style>
.kop,.title,.sub,.info,.party,.signature,.photos{display:none}
.tt{font-family:"Times New Roman",serif;color:#111}
.tt-kop{display:flex;align-items:center;gap:12px;border-bottom:3px double #111;padding-bottom:10px}
.tt-kop .logo{width:62px;height:62px}
.tt-kop .koptext b{font-size:14.5px;letter-spacing:.5px}
.tt-spacer{flex:0 0 190px}
.tt{overflow:hidden}
.tt-no{flex:0 0 190px;text-align:right;font-size:11.5pt;white-space:nowrap}
.tt-no b{text-decoration:underline;overflow-wrap:break-word}
.tt h2{text-align:center;font-size:17pt;font-weight:bold;letter-spacing:3px;text-decoration:underline;text-underline-offset:5px;margin:18px 0 2px}
.tt .tt-judul{text-align:center;font-size:11.5pt;margin-bottom:14px}
.tt-info{width:100%;border-collapse:collapse;font-size:11.5pt;margin:0 0 10px}
.tt-info td{padding:3px 4px;vertical-align:top}
.tt-info td.k{width:150px;font-weight:bold}.tt-info td.s{width:14px;text-align:center}
.tt-tbl{width:100%;border-collapse:collapse;font-size:10.5pt;table-layout:fixed}
.tt-tbl th,.tt-tbl td{border:1px solid #111;padding:5px 6px;vertical-align:top;overflow-wrap:break-word}
.tt-tbl th{background:#eee;text-align:center;font-size:10.5pt}
.tt-c{text-align:center}.tt-r{text-align:right}
.tt-tbl tr.total td{background:#f4f4f4;font-weight:bold;font-size:11.5pt;padding:7px}
.tt-terbilang{margin-top:10px;font-size:11.5pt}
.tt-terbilang i{text-decoration:underline}
.tt-sign{width:100%;margin-top:44px;border-collapse:collapse;font-size:11.5pt;table-layout:fixed}
.tt-sign td{width:33.3%;vertical-align:top;text-align:center;padding:0 6px;line-height:1.5}
.tt-headrow{height:92px;vertical-align:top}
.tt-sign .role{font-weight:bold}
.tt-sign .nm{font-weight:bold;text-decoration:underline;text-underline-offset:3px;overflow-wrap:break-word}
.tt-sign .nip{font-size:11pt}
@media print{.tt{page-break-inside:avoid}}
</style>
<div class="tt">
<div class="tt-kop"><div class="tt-spacer"><?php if(setting('logo_kiri')):?><img class="logo" src="uploads/logo/<?=h(setting('logo_kiri'))?>"><?php endif;?></div><div class="koptext"><b><?=h(setting('nama_sekolah'))?></b><div><?=h(setting('kecamatan'))?></div><div><?=h(setting('kabupaten'))?></div><div><?=h(setting('alamat_sekolah'))?> <?=h(setting('telepon_sekolah'))?></div></div><div class="tt-no"><?php if(trim($d['nomor'])):?>No: <b><?=h($d['nomor'])?></b><?php endif;?></div></div>
<h2>TANDA TERIMA</h2>
<div class="tt-judul"><?=h($d['judul'])?></div>
<table class="tt-info">
<tr><td class="k">Nomor</td><td class="s">:</td><td><?=h($d['nomor']?:'-')?></td></tr>
<tr><td class="k">Tanggal</td><td class="s">:</td><td><?=h(tanggal_id($d['tanggal']))?></td></tr>
<tr><td class="k">Tempat</td><td class="s">:</td><td><?=h($d['tempat'])?></td></tr>
<tr><td class="k">Diterima dari</td><td class="s">:</td><td><?=h($d['pembeli_nama']?:$d['penjual_nama'])?></td></tr>
<tr><td class="k">Untuk</td><td class="s">:</td><td><?=h($d['tujuan'])?></td></tr>
</table>
<table class="tt-tbl"><thead><tr><th style="width:5%">No</th><th>Nama Barang / Jasa</th><th style="width:10%">Volume</th><th style="width:12%">Satuan</th><th style="width:17%">Harga</th><th style="width:18%">Jumlah</th></tr></thead><tbody>
<?php $n=1;foreach($items as $it):?><tr><td class="tt-c"><?=$n++?></td><td><?=h($it['nama_barang'])?></td><td class="tt-c"><?=h($it['volume'])?></td><td class="tt-c"><?=h($it['satuan'])?></td><td class="tt-r"><?=rupiah($it['harga'])?></td><td class="tt-r"><?=rupiah($it['jumlah'])?></td></tr><?php endforeach;?>
<tr class="total"><td colspan="5" class="tt-c">TOTAL</td><td class="tt-r"><?=rupiah($d['total'])?></td></tr>
</tbody></table>
<div class="tt-terbilang"><b>Terbilang:</b> <i><?=((float)$d['total']>0)?h(ucwords(trim(terbilang($d['total'])))).' rupiah':'-'?></i></div>
<table class="tt-sign"><tr class="tt-headrow">
<td>Yang Menyerahkan,</td>
<td><?=h($d['tempat']?:setting('kabupaten'))?>, <?=h(tanggal_id($d['tanggal']))?><br>Bendahara,</td>
<td>Yang Menerima,</td>
</tr><tr>
<td><div class="nm"><?=h($d['penjual_nama']?:$d['pembeli_nama'])?></div></td>
<td><div class="nm"><?=h(setting('nama_bendahara'))?></div><div class="nip"><?=setting('nip_bendahara')?'NIP. '.h(setting('nip_bendahara')):'&nbsp;'?></div></td>
<td><div class="nm"><?=h($d['penerima_nama'])?></div><div class="nip"><?=$d['penerima_nip']?'NIP. '.h($d['penerima_nip']):'&nbsp;'?></div></td>
</tr></table>
</div>
<?php elseif($d['type']==='Faktur'): ?>
<style>
.fa-wrap{font-family:Arial,Helvetica,sans-serif;font-size:11pt;color:#111}
.fa-head{display:flex;justify-content:space-between;align-items:flex-start}
.fa-co b{font-size:16pt}.fa-co div{font-size:10pt;line-height:1.35}
.fa-title{text-align:right}.fa-title h1{margin:0;font-size:26pt;letter-spacing:2px}.fa-title div{font-size:10.5pt;margin-top:4px}
.fa-info{width:100%;border-collapse:collapse;margin-top:12px;font-size:10.5pt}
.fa-info td{padding:2.5px 4px;vertical-align:top}
.fa-info td.k{width:110px}.fa-info td.s{width:12px}
.fa-tbl{width:100%;border-collapse:collapse;margin-top:10px;font-size:10pt}
.fa-tbl th,.fa-tbl td{border:1px solid #111;padding:5px 6px}.fa-tbl th{background:#eee;text-align:center}.fa-c{text-align:center}.fa-r{text-align:right}
.fa-foot{display:flex;justify-content:space-between;margin-top:26px;font-size:10pt}
.fa-contact{max-width:260px}.fa-contact b{border-bottom:1px solid #111}
.fa-signs{display:flex;gap:40px;text-align:center;margin-top:10px}.fa-signs>div{min-width:150px}.fa-signs .nm{margin-top:58px;font-weight:bold;text-decoration:underline}
.fa-total{margin-top:18px;display:flex;justify-content:space-between;align-items:flex-end}.fa-total b{font-size:12pt}.fa-total .amt{border:1.5px solid #111;padding:7px 16px;font-size:13pt;font-weight:bold}
@media print{.fa-wrap{page-break-inside:avoid}}
</style>
<div class="fa-wrap">
<div class="fa-head">
  <div class="fa-co"><b><?=h($d['penjual_nama']?:setting('nama_sekolah'))?></b><?=($d['penjual_alamat']||setting('alamat_sekolah'))?'<div>'.h($d['penjual_alamat']?:setting('alamat_sekolah')).'</div>':''?><?=($d['penjual_hp']||setting('telepon_sekolah'))?'<div>Phone : '.h($d['penjual_hp']?:setting('telepon_sekolah')).'</div>':''?><?=setting('email')?'<div>Email : '.h(setting('email')).'</div>':''?></div>
  <div class="fa-title"><h1>FAKTUR</h1><div>No. Faktur : <b><?=h($d['nomor'])?></b><br>Tanggal : <?=h(tanggal_id($d['tanggal']))?></div></div>
</div>
<table class="fa-info">
<tr><td class="k">Nama Penjualan</td><td class="s">:</td><td><?=h($d['judul'])?></td></tr>
<tr><td class="k">No. Faktur</td><td class="s">:</td><td><?=h($d['nomor'])?></td></tr>
<tr><td class="k">Tanggal</td><td class="s">:</td><td><?=h(tanggal_id($d['tanggal']))?></td></tr>
<tr><td class="k">No. SJ</td><td class="s">:</td><td><?=h($d['nomor_bukti']??'')?></td></tr>
<tr><td class="k">TO</td><td class="s">:</td><td><?=h($d['pembeli_nama']?:$d['penerima_nama'])?></td></tr>
<tr><td class="k">Address</td><td class="s">:</td><td><?=h($d['pembeli_alamat'])?></td></tr>
<tr><td class="k">Attn</td><td class="s">:</td><td><?=h($d['penerima_nama'])?></td></tr>
</table>
<table class="fa-tbl"><thead><tr><th style="width:34px">No</th><th>Nama Barang</th><th style="width:64px">Qty</th><th style="width:84px">Satuan</th><th style="width:120px">Harga Satuan</th><th style="width:130px">Jumlah</th></tr></thead><tbody>
<?php $n=1;foreach($items as $it):?><tr><td class="fa-c"><?=$n++?></td><td><?=h($it['nama_barang'])?></td><td class="fa-c"><?=rtrim(rtrim(number_format((float)$it['volume'],2,'.',','),'0'),'.')?></td><td class="fa-c"><?=h($it['satuan'])?></td><td class="fa-r"><?=rupiah($it['harga'])?></td><td class="fa-r"><?=rupiah($it['jumlah'])?></td></tr><?php endforeach;?>
</tbody></table>
<div class="fa-foot">
  <div class="fa-contact"><b>Contact</b><br><?=h($d['penjual_nama']?:setting('nama_sekolah'))?><br><?=h($d['penjual_hp']?:setting('telepon_sekolah'))?></div>
  <div class="fa-signs"><div>Hormat Kami,<div class="nm"><?=h($d['penjual_nama'])?></div></div><div>Diterima oleh,<div class="nm"><?=h($d['pembeli_nama']?:$d['penerima_nama'])?></div></div></div>
</div>
<div class="fa-total"><div><b>Terbilang:</b> <?=h(ucwords(trim(terbilang($d['total']))))?> rupiah</div><div>GRAND TOTAL &nbsp; <span class="amt"><?=rupiah($d['total'])?></span></div></div>
</div>
<?php elseif($d['type']==='Berita Acara Serah Terima (BAST)'): ?><style>
.bast-wrap{font-family:"Times New Roman",serif;color:#111}
.bast-tbl{width:100%;border-collapse:collapse;margin-top:12px;font-size:11pt}
.bast-tbl th,.bast-tbl td{border:1px solid #111;padding:5px 6px}.bast-tbl th{background:#eee;text-align:center}.bast-c{text-align:center}.bast-r{text-align:right}
.bast-p{width:100%;border-collapse:collapse;margin-top:10px;font-size:11pt}.bast-p td{padding:3px 4px;vertical-align:top}.bast-p td.k{width:170px}
.bast-sign{width:100%;margin-top:40px;text-align:center;font-size:11pt}
.bast-sign td{width:33%}.bast-nm{margin-top:70px;font-weight:bold;text-decoration:underline}.bast-nip{font-size:10pt}
.bast-para{text-align:justify;line-height:1.6;margin-top:10px}
</style>
<div class="bast-wrap">
<table class="bast-p">
<tr><td class="k">Nomor</td><td>: <?=h($d['nomor'])?></td></tr>
<tr><td class="k">Hari / Tanggal</td><td>: <?=h(tanggal_id($d['tanggal']))?></td></tr>
<tr><td class="k">Tempat</td><td>: <?=h($d['tempat'])?></td></tr>
</table>
<p class="bast-para">Pada hari ini <?=h(tanggal_id($d['tanggal']))?>, bertempat di <?=h($d['tempat']?:setting('alamat_sekolah'))?>, kami yang bertanda tangan di bawah ini:</p>
<table class="bast-p">
<tr><td class="k">Nama</td><td>: <b><?=h($d['penjual_nama']?:$d['pembeli_nama'])?></b></td></tr>
<tr><td class="k">NIP</td><td>: <?=h($d['penjual_npwp']?:'-')?></td></tr>
<tr><td class="k">Jabatan</td><td>: <?=h($d['tujuan']?:'Penyerah')?></td></tr>
</table>
<p class="bast-para">Dalam hal ini bertindak untuk dan atas nama pihak yang menyerahkan, selanjutnya menyerahkan kepada:</p>
<table class="bast-p">
<tr><td class="k">Nama</td><td>: <b><?=h($d['penerima_nama'])?></b></td></tr>
<tr><td class="k">NIP</td><td>: <?=h($d['penerima_nip']?:'-')?></td></tr>
<tr><td class="k">Alamat</td><td>: <?=h($d['pembeli_alamat']?:setting('alamat_sekolah'))?></td></tr>
</table>
<p class="bast-para">Dengan daftar barang / hasil pekerjaan serah terima sebagai berikut:</p>
<table class="bast-tbl"><thead><tr><th style="width:5%">No</th><th>Nama Barang / Jasa</th><th style="width:10%">Volume</th><th style="width:12%">Satuan</th><th style="width:17%">Harga</th><th style="width:18%">Jumlah</th></tr></thead><tbody>
<?php $n=1;foreach($items as $it):?><tr><td class="bast-c"><?=$n++?></td><td><?=h($it['nama_barang'])?></td><td class="bast-c"><?=h($it['volume'])?></td><td class="bast-c"><?=h($it['satuan'])?></td><td class="bast-r"><?=rupiah($it['harga'])?></td><td class="bast-r"><?=rupiah($it['jumlah'])?></td></tr><?php endforeach;?>
<tr><td colspan="5" class="bast-c"><b>TOTAL</b></td><td class="bast-r"><b><?=rupiah($d['total'])?></b></td></tr>
</tbody></table>
<p class="bast-para"><b>Terbilang:</b> <?=((float)$d['total']>0)?h(ucwords(trim(terbilang($d['total'])))).' rupiah':'-'?>.</p>
<?php if($d['uraian']):?><p class="bast-para"><b>Keterangan:</b><br><?=nl2br(h($d['uraian']))?></p><?php endif;?>
<p class="bast-para">Demikian berita acara serah terima ini dibuat dengan sebenarnya, untuk dipergunakan sebagaimana mestinya.</p>
<table class="bast-sign"><tr>
<td>Yang Menyerahkan,<div class="bast-nm"><?=h($d['penjual_nama']?:$d['pembeli_nama'])?></div></td>
<td><?=h($d['tempat']?:setting('kabupaten'))?>, <?=h(tanggal_id($d['tanggal']))?><br>Bendahara,<div class="bast-nm"><?=h(setting('nama_bendahara'))?></div><div class="bast-nip"><?=setting('nip_bendahara')?'NIP. '.h(setting('nip_bendahara')):'&nbsp;'?></div></td>
<td>Yang Menerima,<div class="bast-nm"><?=h($d['penerima_nama'])?></div><div class="bast-nip"><?=$d['penerima_nip']?'NIP. '.h($d['penerima_nip']):'&nbsp;'?></div></td>
</tr></table>
</div>
<?php elseif($d['type']==='Surat Pesanan'): ?><style>
@page{size:A4 portrait;margin:8mm}
body.surat-pesanan{font-size:9pt}
.surat-pesanan .paper{width:100%;max-width:none;margin:0}
.sp-wrap{font-family:"Times New Roman",serif;color:#111}
.sp-kop{display:flex;align-items:center;gap:2mm;border-bottom:1.5px solid #111;padding:0 0 2mm}
.sp-logo-slot{width:18mm;flex:0 0 18mm;text-align:center}
.sp-logo{width:16mm;height:16mm;object-fit:contain}
.sp-koptext{flex:1;text-align:center;line-height:1.15}
.sp-koptext div:first-child{font-size:9pt;font-weight:bold}
.sp-koptext div{font-size:8pt;font-weight:bold}
.sp-wrap h2{text-align:center;font-size:11pt;margin:2mm 0 0;text-transform:uppercase}
.sp-no{text-align:center;font-size:8pt;margin:0 0 3mm}
.sp-recipient{text-align:right;line-height:1.25;margin:0 0 3mm}
.sp-greeting{margin:0 0 1mm}
.sp-open{line-height:1.25;margin:0 0 2mm;text-align:justify}
.sp-tbl{width:100%;border-collapse:collapse;font-size:7.5pt;table-layout:fixed}
.sp-tbl th,.sp-tbl td{border:1px solid #111;padding:.7mm 1mm;vertical-align:middle;overflow-wrap:break-word}
.sp-tbl th{text-align:center;font-weight:normal}
.sp-tbl td{height:5mm}
.sp-c{text-align:center}.sp-r{text-align:right}
.sp-money{display:flex;justify-content:space-between;gap:1mm;white-space:nowrap}
.sp-tbl tr.total td{font-weight:bold}
.sp-sign{width:100%;margin-top:5mm;border-collapse:collapse;font-size:8pt;table-layout:fixed}
.sp-sign td{width:50%;vertical-align:top;line-height:1.25}
.sp-receiver{padding-top:14mm}
.sp-receiver-line{width:58mm;border-bottom:1px solid #111;margin-top:10mm}
.sp-signer{text-align:center}
.sp-signer-space{height:13mm}
.sp-signer .nm{font-weight:bold;text-decoration:underline}
.sp-signer .nip{font-size:7.5pt}
@media print{
  .surat-pesanan .paper{margin:0!important}
  .sp-tbl thead{display:table-header-group}
  .sp-tbl tr{page-break-inside:avoid}
}
</style>
<?php $docDate=$d['tanggal']?:date('Y-m-d');$docTimestamp=strtotime($docDate);$docYear=(int)date('Y',$docTimestamp);$schoolYearStart=(int)date('n',$docTimestamp)>=7?$docYear:$docYear-1;$rowCount=max(24,count($items));?>
<div class="sp-wrap">
<div class="sp-kop">
  <div class="sp-logo-slot"><?php if(setting('logo_kiri')):?><img class="sp-logo" src="uploads/logo/<?=h(setting('logo_kiri'))?>"><?php endif;?></div>
  <div class="sp-koptext"><div>DINAS PENDIDIKAN</div><div><?=h(setting('nama_sekolah'))?></div><div><?=h(setting('kecamatan'))?></div><div><?=h(setting('kabupaten'))?></div></div>
  <div class="sp-logo-slot"><?php if(setting('logo_kanan')):?><img class="sp-logo" src="uploads/logo/<?=h(setting('logo_kanan'))?>"><?php endif;?></div>
</div>
<h2>Nota Pesanan Barang</h2>
<div class="sp-no"><?php if(trim($d['nomor'])):?>Nomor : <b><?=h($d['nomor'])?></b><?php endif;?></div>
<div class="sp-recipient">Kepada Yth.<br>Sdr. <?=h($d['penjual_nama']?:'Pengusaha')?><br>Di -<br>Tempat</div>
<div class="sp-greeting">Dengan hormat,</div>
<div class="sp-open">1. Sehubungan dengan telah dialokasikannya Dana Bantuan Operasional Sekolah (BOS) Tahun Pelajaran <?=h($schoolYearStart.'/'.($schoolYearStart+1))?>, kami memesan barang dengan rincian sebagai berikut:</div>
<table class="sp-tbl"><thead><tr><th style="width:5%">NO</th><th style="width:33%">NAMA BARANG PESANAN</th><th style="width:11%">BANYAK BARANG</th><th style="width:12%">SATUAN</th><th style="width:16%">HARGA SATUAN</th><th style="width:16%">JUMLAH</th><th style="width:7%">KET.</th></tr></thead><tbody>
<?php for($i=0;$i<$rowCount;$i++):$it=$items[$i]??null;?>
<tr><td class="sp-c"><?=$i+1?></td><td><?=h($it['nama_barang']??'')?></td><td class="sp-c"><?=isset($it['volume'])?h(rtrim(rtrim(number_format((float)$it['volume'],2,'.',','),'0'),'.')):''?></td><td class="sp-c"><?=h($it['satuan']??'')?></td><td><?php if($it):?><div class="sp-money"><span>Rp</span><span><?=number_format((float)$it['harga'],0,',','.')?></span></div><?php endif;?></td><td><?php if($it):?><div class="sp-money"><span>Rp</span><span><?=number_format((float)$it['jumlah'],0,',','.')?></span></div><?php endif;?></td><td><?=h($it['keterangan']??'')?></td></tr>
<?php endfor;?>
<tr class="total"><td colspan="5" class="sp-c">Jumlah</td><td><div class="sp-money"><span>Rp</span><span><?=number_format((float)$d['total'],0,',','.')?></span></div></td><td></td></tr>
</tbody></table>
<table class="sp-sign"><tr><td class="sp-receiver">Penerima Pesanan<div class="sp-receiver-line"></div></td><td class="sp-signer"><?=h($d['tempat']?:setting('kabupaten'))?>, <?=h(tanggal_id($d['tanggal']))?><br>Pemesan,<br><?=h(setting('nama_sekolah'))?><div class="sp-signer-space"></div><div class="nm"><?=h(setting('nama_kepala'))?></div><div class="nip"><?=setting('nip_kepala')?'NIP. '.h(setting('nip_kepala')):'&nbsp;'?></div></td></tr></table>
</div>
<?php elseif(in_array($d['type'],['Invoice','Proforma Invoice'],true)): ?><div class="party"><div class="box"><b>PEMBELI</b><br><?=h($d['pembeli_nama'])?><br><?=h($d['pembeli_alamat'])?><br><?=h($d['pembeli_tempat'])?><br>HP: <?=h($d['pembeli_hp'])?><br>NPWP: <?=h($d['pembeli_npwp'])?></div><div class="box"><b>PENJUAL</b><br><?=h($d['penjual_nama'])?><br><?=h($d['penjual_alamat'])?><br><?=h($d['penjual_tempat'])?><br>HP: <?=h($d['penjual_hp'])?><br>NPWP: <?=h($d['penjual_npwp'])?></div></div><br><table class="tbl"><thead><tr><th>No</th><th>Nama Barang / Jasa</th><th>Volume</th><th>Satuan</th><th>Harga</th><th>Jumlah</th><th>Keterangan</th></tr></thead><tbody><?php $n=1;foreach($items as $it):?><tr><td class="center"><?=$n++?></td><td><?=h($it['nama_barang'])?></td><td class="center"><?=h($it['volume'])?></td><td><?=h($it['satuan'])?></td><td class="right"><?=rupiah($it['harga'])?></td><td class="right"><?=rupiah($it['jumlah'])?></td><td><?=h($it['keterangan'])?></td></tr><?php endforeach;?><tr><td colspan="5" class="right"><b>TOTAL</b></td><td class="right"><b><?=rupiah($d['total'])?></b></td><td></td></tr></tbody></table><p><b>Terbilang:</b> <?=h(ucwords(trim(terbilang($d['total']))))?> rupiah.</p><?php else: ?><div class="box"><b>PERIHAL / TUJUAN:</b> <?=h($d['tujuan'])?><br><br><?=nl2br(h($d['uraian']))?></div><div class="party"><div><b>PENERIMA / PIHAK I</b><br><?=h($d['penerima_nama'])?><br>NIP. <?=h($d['penerima_nip'])?></div><div><b>PIHAK II</b><br><?=h($d['penjual_nama']?:$d['pembeli_nama'])?><br><?=h($d['penjual_alamat']?:$d['pembeli_alamat'])?></div></div><?php if($d['type']==='Surat Perintah Perjalanan Dinas'):?><div class="box" style="margin-top:12px"><b>PERJALANAN DINAS</b><br>Dari: <?=h($d['dari_tempat'])?> &nbsp; Ke: <?=h($d['ke_tempat'])?><br>Kendaraan: <?=h($d['kendaraan'])?></div><?php endif;?><?php endif;?>
<?php if($d['type']!=='Surat Pesanan'):?><div class="signature"><?=h($d['tempat']?:setting('kabupaten'))?>, <?=h(tanggal_id($d['tanggal']))?><br><?=h(setting('nama_sekolah'))?><br><br><br><b><u><?=h(setting('nama_kepala'))?></u></b><br>NIP. <?=h(setting('nip_kepala'))?></div><?php endif;?>
<?php if($photos):?><div class="photos"><h3><?=h($d['photo_title']?:'Lampiran Foto / Bukti Dokumen')?></h3><div class="photo-grid"><?php foreach($photos as $p):?><div><img src="uploads/photos/<?=h($p['file_name'])?>"><div style="font-size:10pt;margin-top:4px"><?=h($p['original_name'])?></div></div><?php endforeach;?></div><?php endif;?></div></body>
<script>
function pgApply(){
 var isSuratPesanan=document.body.classList.contains('surat-pesanan');
 var s=isSuratPesanan?'A4':document.getElementById('psize').value,o=isSuratPesanan?'portrait':document.getElementById('porient').value,m=isSuratPesanan?'8mm':document.getElementById('pmargin').value;
 if(!isSuratPesanan){try{localStorage.setItem('pgsize',s);localStorage.setItem('pgorient',o);localStorage.setItem('pgmargin',m);}catch(e){}}
 var st=document.getElementById('pgstyle');
 if(!st){st=document.createElement('style');st.id='pgstyle';document.head.appendChild(st);}
 st.textContent='@page{size:'+s+' '+o+';margin:'+m+'}';
}
(function(){
 var d={'psize':'pgsize','porient':'pgorient','pmargin':'pgmargin'};
 for(var id in d){var el=document.getElementById(id);if(!el)continue;var v=null;try{v=localStorage.getItem(d[id]);}catch(e){}
 if(v){for(var i=0;i<el.options.length;i++){if(el.options[i].value===v){el.value=v;break;}}}}
 pgApply();
})();
</script></html>
