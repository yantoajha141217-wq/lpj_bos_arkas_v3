<?php
mysqli_report(MYSQLI_REPORT_OFF);
$host=getenv('LPJ_DB_HOST') ?: '127.0.0.1';
$user=getenv('LPJ_DB_USER') ?: 'root';
$pass=getenv('LPJ_DB_PASSWORD') ?: '';
$name=getenv('LPJ_DB_NAME') ?: 'lpj_bos';
$port=(int)(getenv('LPJ_DB_PORT') ?: 8095);
$db=new mysqli($host,$user,$pass,$name,$port);
if($db->connect_errno){
 http_response_code(500);
 if(defined('APP_API_REQUEST')){
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['error'=>'Database belum terhubung. Periksa konfigurasi koneksi database.']);
 }else{
  die('Database belum terhubung. Periksa konfigurasi koneksi database.');
 }
 exit;
}
$db->set_charset('utf8mb4');
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function rupiah($v){return 'Rp '.number_format((float)$v,0,',','.');}
function setting($key){global $db; $s=$db->prepare('SELECT setting_value FROM settings WHERE setting_key=?');$s->bind_param('s',$key);$s->execute();return $s->get_result()->fetch_assoc()['setting_value']??'';}
function set_setting($key,$value){global $db;$s=$db->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');$s->bind_param('ss',$key,$value);$s->execute();}
function tanggal_id($d){if(!$d)return ''; $m=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];$t=strtotime($d);return date('d',$t).' '.$m[(int)date('n',$t)-1].' '.date('Y',$t);}
function terbilang($n){$n=abs((int)round($n));$a=['','satu','dua','tiga','empat','lima','enam','tujuh','delapan','sembilan','sepuluh','sebelas'];if($n<12)return $a[$n];if($n<20)return terbilang($n-10).' belas';if($n<100)return terbilang(intdiv($n,10)).' puluh '.terbilang($n%10);if($n<200)return 'seratus '.terbilang($n-100);if($n<1000)return terbilang(intdiv($n,100)).' ratus '.terbilang($n%100);if($n<2000)return 'seribu '.terbilang($n-1000);if($n<1000000)return terbilang(intdiv($n,1000)).' ribu '.terbilang($n%1000);if($n<1000000000)return terbilang(intdiv($n,1000000)).' juta '.terbilang($n%1000000);return terbilang(intdiv($n,1000000000)).' miliar '.terbilang($n%1000000000);}
