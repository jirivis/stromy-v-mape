<?php
declare(strict_types=1);
// Match native mysqli signatures. Timing includes database execution and buffered result transfer.
class SvmMeasuredStatement extends mysqli_stmt {
 public function execute(?array $params=null): bool {
  $start=microtime(true);try{return parent::execute($params);}finally{svmMonitorAdd('sql_ms',(microtime(true)-$start)*1000);svmMonitorAdd('sql_count',1);}
 }
}
class SvmMeasuredDatabase extends mysqli {
 public function query(string $query,int $result_mode=MYSQLI_STORE_RESULT): mysqli_result|bool {
  $start=microtime(true);try{return parent::query($query,$result_mode);}finally{svmMonitorAdd('sql_ms',(microtime(true)-$start)*1000);svmMonitorAdd('sql_count',1);}
 }
 public function prepare(string $query): mysqli_stmt|false {
  $start=microtime(true);try{return new SvmMeasuredStatement($this,$query);}finally{svmMonitorAdd('sql_ms',(microtime(true)-$start)*1000);}
 }
}
