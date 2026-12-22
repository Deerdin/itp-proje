<?php
declare(strict_types=1);
require __DIR__.'/../app/Analyzer.php';require __DIR__.'/../app/ExpertEvaluation.php';
$checks=0;$base=sys_get_temp_dir().'/verilex-review-test-'.bin2hex(random_bytes(6));mkdir($base,0700);$root=dirname(__DIR__);
function check(bool $ok,string $label): void {global $checks;if(!$ok)throw new RuntimeException($label);$checks++;echo 'PASS: '.$label.PHP_EOL;}
function run(array $args): array {global $root;$pipes=[];$p=proc_open(array_merge([PHP_BINARY],$args),[1=>['pipe','w'],2=>['pipe','w']],$pipes,$root);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return [proc_close($p),$out,$err];}
function denied(callable $fn,string $label): void {try{$fn();}catch(DomainException $e){check(true,$label);return;}check(false,$label);}
try {
 [$code]=run(['bin/prepare-expert-review.php','tests/fixtures/expert-review-cases.json',$base.'/kit']);check($code===0,'Kör etiketleme paketi oluşturulur');
 $dataset=ExpertEvaluation::dataset($base.'/kit/yonetici/cases.json');$a=ExpertEvaluation::readCsv($base.'/kit/uzman-A/degerlendirme.csv');$b=ExpertEvaluation::readCsv($base.'/kit/uzman-B/degerlendirme.csv');
 check(count($dataset['cases'])===24 && count($a)===192 && count($b)===192,'İki uzmana 24 metin ve sekiz kriter verilir');
 check(array_column($a,'vaka_id')!==array_column($b,'vaka_id'),'Vaka sıraları uzmanlara göre farklıdır');
 check(count(array_filter($a,fn($r)=>$r['etiket']!==''||$r['uzman_kodu']!==''))===0,'Uzman etiketleri ve kimlikleri uydurulmaz');
 denied(fn()=>ExpertEvaluation::review($base.'/kit/uzman-A/degerlendirme.csv',$dataset),'Boş formla doğruluk ölçümü yapılamaz');
 $status=json_decode(file_get_contents($base.'/kit/yonetici/durum.json'),true);check($status['model_accuracy']===null && $status['human_annotations_received']===0,'Henüz yapılmamış uzman ölçümü sonuç gibi gösterilmez');
 $map=[];foreach($a as $i=>&$row){$row['etiket']=ExpertEvaluation::LABELS[$i%3];$row['gerekce']='Yalnızca yazılım testinde kullanılan sahte etiket gerekçesidir.';$row['kanit']=$row['etiket']==='missing'?'':mb_substr($row['metin'],0,40);$row['uzman_kodu']='TEST_ONLY_A';$map[ExpertEvaluation::key($row['vaka_id'],$row['kriter'])]=$row['etiket'];}unset($row);
 foreach($b as &$row){$row['etiket']=$map[ExpertEvaluation::key($row['vaka_id'],$row['kriter'])];$row['gerekce']='Yalnızca yazılım testinde kullanılan ikinci sahte etikettir.';$row['kanit']=$row['etiket']==='missing'?'':mb_substr($row['metin'],0,40);$row['uzman_kodu']='TEST_ONLY_B';}unset($row);
 $headers=array_keys($a[0]);ExpertEvaluation::writeCsv($base.'/A.csv',$headers,array_map('array_values',$a));ExpertEvaluation::writeCsv($base.'/B.csv',$headers,array_map('array_values',$b));
 [$code]=run(['bin/compare-expert-reviews.php',$base.'/kit',$base.'/A.csv',$base.'/B.csv',$base.'/agreed']);check($code===0,'Tam formlar teknik karşılaştırmaya alınır');
 $report=json_decode(file_get_contents($base.'/agreed/degerlendirme-sonucu.json'),true);check($report['reviewer_agreement']['labels']===192 && $report['reviewer_agreement']['cohens_kappa']===1,'Uzmanlar arası tam uyum doğru sayılır');
 check($report['model_metrics']['all']['labels']===192,'Model karşılaştırması tüm etiketleri kapsar');
 check($report['model_metrics']['core']['labels']===144 && $report['model_metrics']['supporting']['labels']===48,'Çekirdek ve tamamlayıcı kriterler ayrı ölçülür');
 $broken=$a;$broken[0]['metin'].=' Değiştirildi.';ExpertEvaluation::writeCsv($base.'/broken.csv',$headers,array_map('array_values',$broken));denied(fn()=>ExpertEvaluation::review($base.'/broken.csv',$dataset),'Değiştirilmiş vaka metni reddedilir');
 $broken=$a;$broken[0]['kanit']='Metinde olmayan uydurma kanıt.';ExpertEvaluation::writeCsv($base.'/broken.csv',$headers,array_map('array_values',$broken));denied(fn()=>ExpertEvaluation::review($base.'/broken.csv',$dataset),'Uydurma alıntı reddedilir');
 $broken=$a;$broken[]=$a[0];ExpertEvaluation::writeCsv($base.'/broken.csv',$headers,array_map('array_values',$broken));denied(fn()=>ExpertEvaluation::review($base.'/broken.csv',$dataset),'Yinelenen etiket satırı reddedilir');
 [$code]=run(['bin/compare-expert-reviews.php',$base.'/kit',$base.'/A.csv',$base.'/A.csv',$base.'/same']);check($code===1,'Aynı uzman iki bağımsız değerlendirici sayılmaz');
 $b[0]['etiket']=$b[0]['etiket']==='found'?'partial':'found';$b[0]['kanit']=mb_substr($b[0]['metin'],0,40);ExpertEvaluation::writeCsv($base.'/B.csv',$headers,array_map('array_values',$b));
 [$code]=run(['bin/compare-expert-reviews.php',$base.'/kit',$base.'/A.csv',$base.'/B.csv',$base.'/disputed']);check($code===2,'Uyuşmazlıkta hakem değerlendirmesi gerekir');
 $report=json_decode(file_get_contents($base.'/disputed/degerlendirme-sonucu.json'),true);check($report['model_metrics']===null && $report['conflicts']===1,'Uyuşmazlık varken eksik model başarı puanı üretilmez');
 $rows=ExpertEvaluation::readCsv($base.'/disputed/hakem-formu.csv');$judgeHeaders=array_keys($rows[0]);$rows[0]['etiket']='partial';$rows[0]['gerekce']='Bu hakem etiketi yalnızca teknik yazılım testi için oluşturuldu.';$rows[0]['kanit']=mb_substr($rows[0]['metin'],0,40);$rows[0]['uzman_kodu']='TEST_ONLY_C';ExpertEvaluation::writeCsv($base.'/judge.csv',$judgeHeaders,array_map('array_values',$rows));
 [$code]=run(['bin/compare-expert-reviews.php',$base.'/kit',$base.'/A.csv',$base.'/B.csv',$base.'/resolved',$base.'/judge.csv']);check($code===0,'Tam hakem formuyla uzlaşılmış ölçüm yapılır');
 $metric=ExpertEvaluation::agreement([['found','found'],['partial','partial'],['missing','found'],['missing','missing']]);check($metric['cohens_kappa']===0.6364,'Kappa bilinen elle hesaplanmış örnekle tutarlıdır');
 check(ExpertEvaluation::agreement([['found','found']])['cohens_kappa']===null,'Tek sınıfta tanımsız kappa başarı sayılmaz');
 $source=$base.'/kit/yonetici/cases.json';file_put_contents($source,file_get_contents($source).' ');[$code]=run(['bin/compare-expert-reviews.php',$base.'/kit',$base.'/A.csv',$base.'/B.csv',$base.'/tampered']);check($code===1,'Dondurma sonrası değiştirilmiş set reddedilir');
 echo "\n$checks uzman değerlendirme altyapısı kontrolü başarılı. Gerçek uzman etiketleri kullanılmadı.\n";
} finally {
 $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
 foreach($it as $item){if($item->isDir())rmdir($item->getPathname());else unlink($item->getPathname());}rmdir($base);
}
