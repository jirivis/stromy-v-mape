<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/auth.php';
header('Cache-Control: no-store');
if((int)($_SESSION['is_super_admin']??0)!==1||!svmMonitorEnabled()||$_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(403);exit;}
$raw=file_get_contents('php://input',false,null,0,16385);if(strlen($raw)>16384){http_response_code(413);exit;}$data=json_decode($raw,true);
if(!is_array($data)||!is_string($data['token']??null)||!hash_equals($_SESSION['diagnostics_csrf']??'', $data['token'])||empty($_SESSION['diagnostics_csrf'])){http_response_code(403);exit;}
$minute=(int)floor(time()/60);$rate=$_SESSION['diagnostics_rate']??[0,0];if($rate[0]!==$minute)$rate=[$minute,0];if(++$rate[1]>30){http_response_code(429);exit;}$_SESSION['diagnostics_rate']=$rate;
session_write_close();
foreach(array_slice(is_array($data['rows']??null)?$data['rows']:[],0,30) as $r){
 if(!is_array($r)||!is_string($r['route']??null)||!is_numeric($r['ms']??null))continue;
 $route=$r['route'];if(!preg_match('~^/[a-zA-Z0-9_./-]{1,180}$~D',$route)||str_contains($route,'..')||str_starts_with($route,'/diagnostics/'))continue;
 $root=realpath(dirname(__DIR__));$file=realpath($root.$route);if(!$file||!str_starts_with($file,$root.'/')||!is_file($file)||!in_array(pathinfo($file,PATHINFO_EXTENSION),['php','js','css'],true))continue;
 $ms=(float)$r['ms'];if(!is_finite($ms)||$ms<0||$ms>600000)continue;
 svmMonitorWrite(['kind'=>'browser','time'=>time(),'route'=>$route,'ms'=>$ms]);
}
http_response_code(204);
