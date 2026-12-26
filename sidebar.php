<?php $page=basename($_SERVER['PHP_SELF']); $type=$_GET['type']??''; ?>
<aside class="sidebar"><div class="logo"><div class="logo-mark">A</div><div><strong>LPJ BOS</strong><small>ARKAS STYLE</small></div></div><nav class="menu">
<a class="<?= $page==='index.php'?'active':''?>" href="index.php">🏠 <span>Beranda</span></a>
<div class="menu-title">PERENCANAAN</div>
<a class="<?= $page==='perencanaan.php'?'active':''?>" href="perencanaan.php?tab=rkas">📊 <span>RKAS / Kertas Kerja</span></a>
<a class="<?= $page==='kode_belanja.php'?'active':''?>" href="kode_belanja.php">🏷️ <span>Kode Belanja</span></a>
<a class="<?= $page==='perencanaan.php'&&($_GET['tab']??'')==='revisi'?'active':''?>" href="perencanaan.php?tab=revisi">📝 <span>Perubahan Anggaran</span></a>
<div class="menu-title">PENATAUSAHAAN</div>
<a href="kas.php?tab=bku" class="<?= $page==='kas.php'&&($_GET['tab']??'')==='bku'?'active':''?>">📒 <span>Buku Kas Umum</span></a>
<a href="kas.php?tab=bank" class="<?= $page==='kas.php'&&($_GET['tab']??'')==='bank'?'active':''?>">🏦 <span>Buku Pembantu Bank</span></a>
<a href="kas.php?tab=tunai" class="<?= $page==='kas.php'&&($_GET['tab']??'')==='tunai'?'active':''?>">💵 <span>Buku Pembantu Kas Tunai</span></a>
<a href="pajak.php">🧾 <span>Buku Pembantu Pajak</span></a>
<a href="transaksi.php">📋 <span>Bukti Transaksi</span></a>
<a href="foto_arsip.php" class="<?= $page==='foto_arsip.php'?'active':''?>">🖼️ <span>Upload Foto</span></a>
<a href="file_arsip.php" class="<?= $page==='file_arsip.php'?'active':''?>">📁 <span>Upload Dokumen & Foto</span></a>
<div class="menu-title">PELAPORAN</div>
<a href="laporan.php?tab=realisasi">📈 <span>Realisasi Anggaran</span></a>
<a href="laporan.php?tab=laporan">📄 <span>Laporan Dana</span></a>
<a href="laporan.php?tab=pajak">🔎 <span>Rekap Pajak</span></a>
<a href="laporan.php?tab=lampiran2">📑 <span>Lampiran 2</span></a>
<a href="laporan.php?tab=lampiran4">📑 <span>Lampiran 4</span></a>
<a href="laporan.php?tab=mapping">🗺️ <span>Mapping</span></a>
<a href="rekap_ptj.php">📑 <span>Rekap Pertanggungjawaban</span></a>
<div class="menu-title">REKAP</div>
<a href="laporan.php?tab=aset_buku">📚 <span>Rekap Aset Buku</span></a>
<a href="laporan.php?tab=peralatan_mesin">⚙️ <span>Rekap Peralatan & Mesin</span></a>
<a href="laporan.php?tab=operasional">📦 <span>Rekap Operasional</span></a>
<div class="menu-title">DOKUMEN</div>
<?php $docs=[['Surat Pesanan','🛒'],['Berita Acara Serah Terima (BAST)','🤝'],['Invoice','💳'],['Proforma Invoice','📄'],['Kwitansi','🧾'],['Faktur','🧾'],['Surat Perintah Tugas','📋'],['Surat Perintah Perjalanan Dinas','🚗'],['Tanda Terima','✍️'],['Surat Perintah Kerja','🛠️'],['Surat Keterangan Pegawai','👤']]; foreach($docs as $d): ?><a class="<?= $type===$d[0]?'active':''?>" href="dokumen.php?type=<?=urlencode($d[0])?>"><?=$d[1]?> <span><?=h($d[0])?></span></a><?php endforeach; ?>
<div class="menu-title">PENGATURAN</div>
<a href="pegawai.php">👥 <span>Data Pegawai</span></a>
<a href="settings.php">⚙️ <span>Profil & Kop Sekolah</span></a>
<a href="backup.php">💾 <span>Backup Database</span></a>
<a href="logout.php">🚪 <span>Keluar</span></a>
</nav><script>document.addEventListener('DOMContentLoaded',function(){var a=document.querySelector('.menu a.active');if(a)a.scrollIntoView({block:'nearest'});});</script><div style="padding:15px;font-size:10px;color:rgba(255,255,255,.5);text-align:center;border-top:1px solid rgba(255,255,255,.1);margin-top:10px;">© YANTO SYAHPUTRA</div></aside>