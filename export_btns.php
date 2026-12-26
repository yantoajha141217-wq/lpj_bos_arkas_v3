<?php // Tombol Cetak / Export. Set $export_page (dan opsional $export_type/$export_tab) sebelum include.
$ep=$export_page??'';$eq='page='.urlencode($ep);
if(!empty($export_type))$eq.='&type='.urlencode($export_type);
if(!empty($export_tab))$eq.='&tab='.urlencode($export_tab);
if(isset($year))$eq.='&tahun='.(int)$year;
?>
<div class="actions" style="margin:10px 0"><a class="btn success" href="export.php?<?=$eq?>&format=cetak" target="_blank">🖨 Cetak</a><a class="btn secondary" href="export.php?<?=$eq?>&format=pdf" target="_blank">📄 PDF</a><a class="btn secondary" href="export.php?<?=$eq?>&format=word">📝 Word</a><a class="btn secondary" href="export.php?<?=$eq?>&format=excel">📊 Excel</a></div>
