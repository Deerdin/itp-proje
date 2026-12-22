<?php
declare(strict_types=1);
$path=tempnam(sys_get_temp_dir(),'verilex-version-');putenv('KVKK_TEST_DB='.$path);
if(getenv('DB_DRIVER')==='mysql' && !str_starts_with(getenv('DB_NAME')?:'','verilex_test_')) exit('Disposable database required.');
require __DIR__.'/../app/bootstrap.php';$checks=0;
function check(bool $ok,string $label): void {global $checks;if(!$ok)throw new RuntimeException($label);$checks++;echo 'PASS: '.$label.PHP_EOL;}
function denied(callable $fn,string $label): void {try{$fn();}catch(DomainException $e){check(true,$label);return;}check(false,$label);}
try {
 Database::migrate();Database::migrate();check(schemaReady(),'Güncel sürüm şeması idempotent');
 foreach(['owner','other'] as $name) query('INSERT INTO users(name,email,password,role,created_at) VALUES(?,?,?,?,?)',[$name,$name.'@test.invalid',password_hash('TestOnly!2026',PASSWORD_DEFAULT),'user',date('c')]);
 $owner=query('SELECT * FROM users WHERE id=1')->fetch();$other=query('SELECT * FROM users WHERE id=2')->fetch();$sample=(require ROOT.'/app/samples.php')[0];
 $first=createAnalysis($owner,$sample);check((int)analysisVersion($first)['version_no']===1,'Yeni belge ilk sürümü oluşturur');
 $second=createAnalysis($owner,$sample+['parent_id'=>'1']);
 check((int)analysisVersion($second)['version_no']===2,'Formdan gelen sürüm numarası doğrulanarak bağlanır');
 check(analysisVersion($first)['series_id']===analysisVersion($second)['series_id'],'Yeni sürüm aynı belge grubundadır');
 check(count(versionHistory($first,$owner))===2,'Önceki rapor ve sürüm korunur');
 denied(fn()=>createAnalysis($other,$sample+['parent_id'=>(string)$first]),'Başka hesabın belgesine sürüm eklenemez');
 check((int)query('SELECT COUNT(*) FROM documents')->fetchColumn()===2,'Yetkisiz sürüm denemesi belgeyi geri alır');
 check(versionHistory($first,$other)===[],'Sürüm geçmişi sahibine özeldir');
 denied(fn()=>deleteAnalysis($other,$second),'Başka hesap sürüm silemez');
 deleteAnalysis($owner,$second);check(findAnalysis($first,$owner)!==null,'Yeni sürümü silmek eski raporu silmez');
 $third=createAnalysis($owner,$sample+['parent_id'=>(string)$first]);check((int)analysisVersion($third)['version_no']===3,'Silinen sürümün numarası yeniden kullanılmaz');
 check(!query('SELECT analysis_id FROM review_requests WHERE analysis_id=?',[$third])->fetchColumn(),'Yeni sürüm uzman paylaşımını otomatik devralmaz');
 deleteAnalysis($owner,$first);check(findAnalysis($third,$owner)!==null,'İlk sürüm silinse de sonraki sürüm korunur');
 $fourth=createAnalysis($owner,$sample+['parent_id'=>(string)$third]);check((int)analysisVersion($fourth)['version_no']===4,'Devam eden sürümden revizyon oluşturulur');
 $different=createAnalysis($owner,$sample);check(analysisVersion($different)['series_id']!==analysisVersion($fourth)['series_id'],'Aynı başlıklı yeni belge kendiliğinden birleştirilmez');
 deleteAnalysis($owner,$third);deleteAnalysis($owner,$fourth);check((int)query('SELECT COUNT(*) FROM document_series')->fetchColumn()===1,'Son sürüm silinince boş grup temizlenir');
 denied(fn()=>createAnalysis($owner,$sample+['parent_id'=>(string)$first]),'Silinen rapordan yeni sürüm oluşturulamaz');
 query('DELETE FROM users WHERE id=?',[$owner['id']]);check((int)query('SELECT COUNT(*) FROM document_versions')->fetchColumn()===0 && (int)query('SELECT COUNT(*) FROM document_series')->fetchColumn()===0,'Hesap silme tüm sürüm verilerini temizler');
 echo "\n$checks sürüm kontrolü başarılı.\n";
} finally {@unlink($path);}
