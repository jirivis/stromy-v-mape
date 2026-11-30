<?php
declare(strict_types=1);
// Bounded local diagnostics; never store query text, parameters, identity or URLs.
function svmMonitorDir(): string { return dirname(__DIR__).'/private/monitor'; }
function svmMonitorEnabled(): bool {
 static $enabled=null;
 if($enabled!==null)return $enabled;
 $until=(int)@file_get_contents(svmMonitorDir().'/until');
 return $enabled=PHP_SAPI!=='cli' && $until>time() && $until<=time()+8*86400;
}
function svmMonitorRoute(): string {
 $file=realpath($_SERVER['SCRIPT_FILENAME']??'');$root=realpath(dirname(__DIR__));
 return $file&&$root&&str_starts_with($file,$root.'/')?substr($file,strlen($root)):'unknown';
}
function svmMonitorWrite(array $row): void {
 $dir=svmMonitorDir();if(!is_dir($dir))return;
 $f=@fopen($dir.'/'.gmdate('Y-m-d').'.jsonl','ab');if(!$f)return;
 if(flock($f,LOCK_EX|LOCK_NB)){
  if((fstat($f)['size']??PHP_INT_MAX)<5*1024*1024)fwrite($f,json_encode($row,JSON_INVALID_UTF8_SUBSTITUTE)."\n");
  flock($f,LOCK_UN);
 }
 fclose($f);
}
function svmMonitorAdd(string $kind,float $ms): void {
 $GLOBALS['svm_monitor'][$kind]=($GLOBALS['svm_monitor'][$kind]??0)+$ms;
}
if(svmMonitorEnabled()){
 $GLOBALS['svm_monitor']=['sql_ms'=>0.0,'sql_count'=>0,'connect_ms'=>0.0];
 register_shutdown_function(static function():void{
  $last=error_get_last();$fatal=$last&&in_array($last['type'],[E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR],true);
  svmMonitorWrite(['kind'=>'server','time'=>time(),'route'=>svmMonitorRoute(),
   'method'=>in_array($_SERVER['REQUEST_METHOD']??'',['GET','POST'],true)?$_SERVER['REQUEST_METHOD']:'OTHER',
   'status'=>$fatal?500:(http_response_code()?:200),
   'ms'=>round((microtime(true)-($_SERVER['REQUEST_TIME_FLOAT']??microtime(true)))*1000,2),
   'sql_ms'=>round($GLOBALS['svm_monitor']['sql_ms'],2),'sql_count'=>$GLOBALS['svm_monitor']['sql_count'],
   'connect_ms'=>round($GLOBALS['svm_monitor']['connect_ms'],2),'peak_mb'=>round(memory_get_peak_usage(true)/1048576,2)]);
 });
}
function svmMonitorBrowserTag(): string {
 if(!svmMonitorEnabled()||(int)($_SESSION['is_super_admin']??0)!==1)return '';
 $_SESSION['diagnostics_csrf']??=bin2hex(random_bytes(24));
 return '<script src="/diagnostics/browser.js?v=1" data-token="'.htmlspecialchars($_SESSION['diagnostics_csrf'],ENT_QUOTES).'" defer></script>';
}
