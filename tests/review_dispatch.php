<?php
declare(strict_types=1);
$path=tempnam(sys_get_temp_dir(),'verilex-dispatch-');$outbox=tempnam(sys_get_temp_dir(),'verilex-dispatch-mail-');
putenv('KVKK_TEST_DB='.$path);putenv('MAIL_TEST_OUTBOX='.$outbox);putenv('MAIL_ENABLED=1');putenv('MAIL_FROM=sender@example.test');
if(getenv('DB_DRIVER')==='mysql'&&!str_starts_with(getenv('DB_NAME')?:'','verilex_test_'))exit(1);
require __DIR__.'/../app/bootstrap.php';$checks=0;
function check(bool $v,string $label):void{global $checks;if(!$v)throw new RuntimeException($label);$checks++;echo 'PASS: '.$label.PHP_EOL;}
function addUser(string $role,int $n):array{query('INSERT INTO users(name,email,password,role,created_at) VALUES(?,?,?,?,?)',['Test '.$n,'test'.$n.'@example.test',password_hash('TestOnly!2026',PASSWORD_DEFAULT),$role,date('c')]);return query('SELECT * FROM users WHERE id=?',[(int)db()->lastInsertId()])->fetch();}
try{
Database::migrate();$owner=addUser('user',1);$sample=(require ROOT.'/app/samples.php')[0];
$id=createAnalysis($owner,$sample);requestReview($owner,$id,true);
check(query('SELECT expert_id FROM review_requests WHERE analysis_id=?',[$id])->fetchColumn()===null,'Uzman yoksa talep bekler');
$one=addUser('expert',2);check(dispatchReviews()===1,'Uzman eklenince bekleyen talep atanır');
check((int)query('SELECT expert_id FROM review_requests WHERE analysis_id=?',[$id])->fetchColumn()===(int)$one['id'],'Tek uzman tek talebi alır');
processReviewNotifications();check(count(file($outbox))===1,'Atama e-postası test posta kutusuna gider');
requestReview($owner,$id,true);processReviewNotifications();check(count(file($outbox))===1,'Tekrarlanan istek bildirim çoğaltmaz');
$two=addUser('expert',3);
for($i=0;$i<9;$i++){requestReview($owner,createAnalysis($owner,$sample),true);}
$counts=query('SELECT expert_id,COUNT(*) AS total FROM review_requests GROUP BY expert_id ORDER BY expert_id')->fetchAll();
check((int)$counts[0]['total']===5&&(int)$counts[1]['total']===5,'10 analiz iki uzmana 5 / 5 dağıtılır');
check(dispatchReviews()===0,'Tekrarlanan dağıtım atamaları değiştirmez');
for($i=0;$i<10;$i++){$batch=createAnalysis($owner,$sample);query('INSERT INTO review_requests(analysis_id,requested_at) VALUES(?,?)',[$batch,date('c')]);}
$workers=[];for($i=0;$i<4;$i++){$pipes=[];$process=proc_open([PHP_BINARY,'-r','require '.var_export(ROOT.'/app/bootstrap.php',true).';dispatchReviews();'],[1=>['pipe','w'],2=>['pipe','w']],$pipes);$workers[]=[$process,$pipes];}
foreach($workers as [$process,$pipes]){$output=stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);foreach($pipes as $pipe)fclose($pipe);check(proc_close($process)===0,'Eşzamanlı dağıtıcı güvenle tamamlanır');}
$loads=query('SELECT expert_id,COUNT(*) AS total FROM review_requests GROUP BY expert_id ORDER BY expert_id')->fetchAll();check((int)$loads[0]['total']===10&&(int)$loads[1]['total']===10,'Paralel dağıtımda 20 görev 10 / 10 kalır');
check((int)query('SELECT COUNT(*) FROM review_notifications')->fetchColumn()===20,'Paralel dağıtımda bildirimler çoğalmaz');processReviewNotifications(100);

check(findAnalysis($id,$two)===null,'Diğer uzman atanmadığı metne erişemez');
$mail=json_decode(file($outbox)[0],true);check(str_contains($mail['body'],'page=review')&&!str_contains($mail['body'],$sample['content']),'E-posta yalnız güvenli bağlantı içerir');
putenv('MAIL_ENABLED=0');$pending=createAnalysis($owner,$sample);requestReview($owner,$pending,true);
check(query('SELECT status FROM review_notifications WHERE analysis_id=?',[$pending])->fetchColumn()==='pending','Posta kapalıyken bildirim kuyrukta korunur');
requestReview($owner,$pending,false);check((int)query('SELECT COUNT(*) FROM review_notifications WHERE analysis_id=?',[$pending])->fetchColumn()===0,'İzin kaldırılınca bekleyen bildirim silinir');
check(findAnalysis($pending,$one)===null&&findAnalysis($pending,$two)===null,'İzin kaldırılınca uzman erişimleri kapanır');
$failed=createAnalysis($owner,$sample);requestReview($owner,$failed,true);putenv('MAIL_ENABLED=1');putenv('MAIL_TEST_OUTBOX=/dev/null/invalid');
processReviewNotifications();$retry=query('SELECT * FROM review_notifications WHERE analysis_id=?',[$failed])->fetch();check($retry['status']==='pending'&&(int)$retry['attempts']===1&&(int)$retry['next_attempt']>time(),'Başarısız e-posta geri çekilerek yeniden denenir');
putenv('MAIL_TEST_OUTBOX='.$outbox);query('UPDATE review_notifications SET next_attempt=0 WHERE analysis_id=?',[$failed]);processReviewNotifications();check(query('SELECT status FROM review_notifications WHERE analysis_id=?',[$failed])->fetchColumn()==='sent','Sonraki denemede e-posta gönderime kabul edilir');
query("UPDATE review_requests SET status='completed' WHERE expert_id=?",[$one['id']]);$next=createAnalysis($owner,$sample);requestReview($owner,$next,true);check((int)query('SELECT expert_id FROM review_requests WHERE analysis_id=?',[$next])->fetchColumn()===(int)$one['id'],'Tamamlanan işler açık yük hesabından çıkarılır');
$self=createAnalysis($one,$sample);requestReview($one,$self,true);check((int)query('SELECT expert_id FROM review_requests WHERE analysis_id=?',[$self])->fetchColumn()!==(int)$one['id'],'Uzman kendi belgesine otomatik atanmaz');
Database::migrate();check(schemaReady(),'Üçüncü şema güncellemesi tekrar çalışabilir');
echo "\n$checks dağıtım ve bildirim kontrolü başarılı. Gerçek e-posta gönderilmedi.\n";
}finally{@unlink($path);@unlink($outbox);}
