"""Exercise bounded opt-in logging and real mysqli timing against isolated MariaDB."""
import pathlib,tempfile,shutil,subprocess,sys,time,urllib.request,json
repo=pathlib.Path(__file__).resolve().parent.parent
with tempfile.TemporaryDirectory() as td:
 root=pathlib.Path(td);app=root/'site';shutil.copytree(repo,app);private=app/'private/monitor';private.mkdir(parents=True,exist_ok=True)
 (app/'probe.php').write_text("<?php require __DIR__.'/app/bootstrap.php';require __DIR__.'/app/monitor_db.php';$d=new SvmMeasuredDatabase('127.0.0.1','root','','mysql',"+sys.argv[1]+");$d->query('SELECT 1');$s=$d->prepare('SELECT ?');$v='private-secret';$s->bind_param('s',$v);$s->execute();echo $s->get_result()->fetch_row()[0];")
 with (root/'server.log').open('w') as log:
  server=subprocess.Popen(['php','-S','127.0.0.1:33081','-t',str(app)],stdout=log,stderr=log)
  def get():
   with urllib.request.urlopen('http://127.0.0.1:33081/probe.php?password=private-secret') as r:return r.read()
  try:
   for _ in range(50):
    try:get();break
    except OSError:time.sleep(.1)
   assert not list(private.glob('*.jsonl')),'off by default'
   (private/'until').write_text(str(int(time.time())+3600));assert get()==b'private-secret'
   files=list(private.glob('*.jsonl'));assert len(files)==1
   raw=files[0].read_text();assert 'private-secret' not in raw and 'SELECT' not in raw and 'password' not in raw
   row=json.loads(raw);assert row['route']=='/probe.php' and row['sql_count']==2 and row['sql_ms']>=0
   size=files[0].stat().st_size;(private/'until').write_text('0');get();assert files[0].stat().st_size==size
   (private/'until').write_text(str(int(time.time())-1));get();assert files[0].stat().st_size==size
   (private/'until').write_text(str(int(time.time())+3600));files[0].write_bytes(b' '*(5*1024*1024));get();assert files[0].stat().st_size==5*1024*1024
   print('PASS monitoring: opt-in, expiry, SQL/statement execution, redaction and storage cap')
  finally:server.terminate();server.wait()
