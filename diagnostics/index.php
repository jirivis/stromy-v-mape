<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/auth.php';
if((int)($_SESSION['is_super_admin']??0)!==1){http_response_code(403);exit('Pouze správce systému.');}
header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
$_SESSION['diagnostics_csrf']??=bin2hex(random_bytes(24));$message='';
$dir=svmMonitorDir();
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['diagnostics_csrf'],(string)($_POST['csrf']??''))){http_response_code(403);exit('Obnovte formulář.');}
 if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Nelze vytvořit úložiště.');
 $action=$_POST['action']??'';
 if($action==='start'){
  foreach(glob($dir.'/*.jsonl')?:[] as $f)if(filemtime($f)<time()-7*86400)unlink($f);
  if(file_put_contents($dir.'/until',(string)(time()+7*86400),LOCK_EX)===false)throw new RuntimeException('Nelze zapnout monitoring.');
  $message='Měření zapnuto na sedm dní. Nyní běžně pracujte v aplikaci.';
 }elseif($action==='stop'){file_put_contents($dir.'/until','0',LOCK_EX);$message='Měření vypnuto.';}
}
$until=(int)@file_get_contents($dir.'/until');$groups=[];$bytes=0;
foreach(glob($dir.'/*.jsonl')?:[] as $f){
 if(filemtime($f)<time()-7*86400)continue;$bytes+=filesize($f);$stream=fopen($f,'rb');if(!$stream)continue;
 while(($line=fgets($stream,4096))!==false){$r=json_decode($line,true);if(!is_array($r)||!isset($r['route'],$r['ms'],$r['kind']))continue;
  $key=$r['kind'].' '.$r['route'];$g=&$groups[$key];if(!$g)$g=['n'=>0,'errors'=>0,'values'=>[],'sql'=>0,'connect'=>0,'queries'=>0];
  $g['n']++;$g['errors']+=($r['status']??200)>=400?1:0;$g['values'][]=(float)$r['ms'];$g['sql']+=$r['sql_ms']??0;$g['connect']+=$r['connect_ms']??0;$g['queries']+=$r['sql_count']??0;unset($g);
 }fclose($stream);
}
foreach($groups as &$g){sort($g['values']);$g['p50']=$g['values'][(int)floor(($g['n']-1)*.5)];$g['p95']=$g['values'][(int)ceil(($g['n']-1)*.95)];unset($g['values']);}unset($g);
uasort($groups,fn($a,$b)=>$b['p95']<=>$a['p95']);
if(isset($_GET['download'])){header('Content-Type: application/json');header('Content-Disposition: attachment; filename="statistika-odezvy.json"');echo json_encode($groups,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);exit;}
$checks=['PHP 8.3+'=>PHP_VERSION_ID>=80300,'HTTPS'=>(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')];
foreach(['mysqli','mbstring','fileinfo','gd','zip','sqlite3','dom','openssl'] as $ext)$checks['Rozšíření '.$ext]=extension_loaded($ext);
$checks['mysqlnd / get_result']=function_exists('mysqli_stmt_get_result');
foreach(['private','private/storage/area_photos','map/public/photos','map/public/uploads'] as $path){$base=dirname(__DIR__).'/'.$path;$tmp=@tempnam($base,'svm-check-');$ok=$tmp&&dirname($tmp)===realpath($base)&&file_put_contents($tmp,'test')===4;if($tmp)unlink($tmp);$checks['Zápis: '.$path]=(bool)$ok;}
$t=microtime(true);$dbOk=false;try{$dbOk=(int)$mysqli->query('SELECT 1')->fetch_row()[0]===1;}catch(Throwable $e){}$dbMs=round((microtime(true)-$t)*1000,1);$checks['Databáze SELECT 1']=$dbOk;
function h($v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
?><!doctype html><html lang="cs"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Diagnostika hostingu a odezvy</title><link rel="stylesheet" href="/map/public/project_tools/tools.css"><main>
<a href="/dashboard.php">← Dashboard</a><h1>Diagnostika hostingu a odezvy</h1><p><?=h($message)?></p>
<p><?=$until>time()?'Měření aktivní do '.h(date('d. m. Y H:i',$until)):'Měření vypnuté'?>. Uloženo <?=round($bytes/1048576,2)?> MB.</p>
<form method="post"><input type="hidden" name="csrf" value="<?=h($_SESSION['diagnostics_csrf'])?>"><button name="action" value="start">Zapnout na 7 dní</button> <button name="action" value="stop">Vypnout měření</button></form>
<h2>Kompatibilita tohoto hostingu</h2><ul><?php foreach($checks as $name=>$ok):?><li><?=h($name)?>: <strong><?=$ok?'OK':'NEVYHOVUJE'?></strong></li><?php endforeach;?></ul>
<p>Kontrolní dotaz: <?=$dbMs?> ms. PHP <?=h(PHP_VERSION)?>; databáze <?=h($mysqli->server_info)?>. memory_limit <?=h(ini_get('memory_limit'))?>, upload_max_filesize <?=h(ini_get('upload_max_filesize'))?>, post_max_size <?=h(ini_get('post_max_size'))?>.</p>
<p>Tento test nepotvrzuje ochranu složky private přes HTTP, účinnost .htaccess, doručování pošty ani spojení s GitHubem. Tyto kontroly proveďte podle návodu. Na prázdném hostingu použijte kontrolu požadavků v /install/.</p>
<h2>Statistika posledních 7 dní</h2><p><a href="?download=1">Stáhnout statistiku JSON</a></p>
<p>server = PHP od začátku požadavku, včetně čekání na relaci. browser = přenos a čekání měřené prohlížečem správce na stránkách s měřicím skriptem. Malé počty nejsou reprezentativní. SQL je součet query/prepare/execute přes hlavní spojení; neobsahuje zpracování výsledků v PHP ani jiná spojení. Časy se nesčítají se sloupcem server.</p>
<table><thead><tr><th>Volání</th><th>Počet</th><th>Chyby</th><th>Medián ms</th><th>P95 ms</th><th>Průměr SQL ms</th><th>Průměr připojení ms</th><th>SQL operací / požadavek</th></tr></thead><tbody>
<?php foreach($groups as $name=>$g):?><tr><td><?=h($name)?></td><td><?=$g['n']?></td><td><?=$g['errors']?></td><td><?=round($g['p50'],1)?></td><td><?=round($g['p95'],1)?></td><td><?=round($g['sql']/$g['n'],1)?></td><td><?=round($g['connect']/$g['n'],1)?></td><td><?=round($g['queries']/$g['n'],1)?></td></tr><?php endforeach;?></tbody></table>
<p>Limit 5 MB za den; po jeho dosažení se další vzorky neukládají. Záznamy starší 7 dní se odstraňují při zapnutí. Po skončení lze soubory private/monitor/*.jsonl smazat. Neukládáme SQL text, parametry, IP, uživatele ani obsah formulářů.</p></main></html>
