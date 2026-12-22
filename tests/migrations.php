<?php
declare(strict_types=1);
$path=tempnam(sys_get_temp_dir(),'verilex-migrate-');putenv('KVKK_TEST_DB='.$path);
if(getenv('DB_DRIVER')==='mysql' && !str_starts_with(getenv('DB_NAME')?:'','verilex_test_')) exit('Disposable database required.');
require __DIR__.'/../app/bootstrap.php';$checks=0;
function check(bool $value,string $label): void {global $checks;if(!$value)throw new RuntimeException($label);$checks++;echo 'PASS: '.$label.PHP_EOL;}
try {
 Database::migrate();query('INSERT INTO users(name,email,password,role,created_at) VALUES(?,?,?,?,?)',['Legacy','legacy@test.invalid',password_hash('TestOnly!2026',PASSWORD_DEFAULT),'user',date('c')]);
 $u=query('SELECT * FROM users WHERE id=1')->fetch();$sample=(require ROOT.'/app/samples.php')[0];$a=createAnalysis($u,$sample);$b=createAnalysis($u,$sample);
 $original=query('SELECT result_json FROM analyses WHERE id=?',[$a])->fetchColumn();
 db()->exec('DROP TABLE document_versions');db()->exec('DROP TABLE document_series');query('DELETE FROM schema_migrations WHERE version=2');
 check(!schemaReady(),'Önceki şema güncelleme gerektirir');Database::migrate();
 check(schemaReady(),'Yeni şema işaretçisi yazılır');check(query('SELECT result_json FROM analyses WHERE id=?',[$a])->fetchColumn()===$original,'Yükseltme eski rapor JSON verisini değiştirmez');
 check(analysisVersion($a)['series_id']!==analysisVersion($b)['series_id'],'Aynı isimli eski belgeler yanlışlıkla birleştirilmez');
 check((int)analysisVersion($a)['version_no']===1,'Eski belge ilk sürüm olarak taşınır');
 $next=createAnalysis($u,$sample+['parent_id'=>$a]);check((int)analysisVersion($next)['version_no']===2,'Taşınmış belgeden yeni sürüm oluşturulur');
 Database::migrate();check(count(versionHistory($a,$u))===2 && (int)query('SELECT COUNT(*) FROM document_series')->fetchColumn()===2,'Tekrarlanan güncelleme sürüm ilişkilerini bozmaz');
 echo "\n$checks şema yükseltme kontrolü başarılı.\n";
} finally {@unlink($path);}
