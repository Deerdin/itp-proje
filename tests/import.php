<?php
declare(strict_types=1);
require __DIR__.'/../app/DocumentImport.php';
require __DIR__.'/../app/UrlImport.php';
$checks=0;$paths=[];
function check(bool $ok,string $label): void {global $checks;if(!$ok)throw new RuntimeException($label);$checks++;echo 'PASS: '.$label.PHP_EOL;}
function fileFixture(string $data): string {global $paths;$path=tempnam(sys_get_temp_dir(),'verilex-import-');file_put_contents($path,$data);$paths[]=$path;return $path;}
function docx(string $xml,array $extra=[]): string {$path=fileFixture('');$z=new ZipArchive();$z->open($path,ZipArchive::OVERWRITE);$z->addFromString('[Content_Types].xml','<Types/>');$z->addFromString('word/document.xml',$xml);foreach($extra as $name=>$data)$z->addFromString($name,$data);$z->close();return $path;}
function denied(callable $fn,string $label): void {try{$fn();}catch(DomainException $e){check(true,$label);return;}check(false,$label);}
try {
 $text='İşlenen kişisel veriler, sipariş ve teslimat amacıyla kullanılır. Şeffaflık önemlidir.';
 check(DocumentImport::read(fileFixture($text),'örnek.txt')['content']===$text,'UTF-8 Türkçe metin korunur');
 check(DocumentImport::read(fileFixture("\xEF\xBB\xBF".$text),'örnek.txt')['content']===$text,'UTF-8 BOM temizlenir');
 check(DocumentImport::read(fileFixture("\xFF\xFE".mb_convert_encoding($text,'UTF-16LE','UTF-8')),'örnek.txt')['content']===$text,'UTF-16 metin okunur');
 denied(fn()=>DocumentImport::read(fileFixture("hello\0world"),'binary.txt'),'İkili metin reddedilir');
 denied(fn()=>DocumentImport::read(fileFixture("\xff\xfe\xff"),'binary.txt'),'Geçersiz kodlama reddedilir');
 denied(fn()=>DocumentImport::read(fileFixture(str_repeat('a',100001)),'uzun.txt'),'100.000 karakter sınırı uygulanır');
 denied(fn()=>DocumentImport::read(fileFixture(str_repeat('a',DocumentImport::MAX_FILE+1)),'buyuk.txt'),'5 MB sınırı uygulanır');
 denied(fn()=>DocumentImport::read(fileFixture('<script>alert(1)</script>'),'bad.html'),'Desteklenmeyen uzantı reddedilir');
 $xml='<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>'.htmlspecialchars($text,ENT_XML1).'</w:t><w:tab/><w:t>İletişim</w:t><w:br/><w:t>Yeni satır</w:t></w:r></w:p><w:p><w:r><w:t>İkinci paragraf</w:t></w:r></w:p></w:body></w:document>';
 $result=DocumentImport::read(docx($xml),'ornek.docx');check(str_contains($result['content'],"İletişim\nYeni satır\nİkinci paragraf"),'Word paragraf, sekme ve satır sonları okunur');
 $withBox=str_replace('</w:body>','<w:p><w:r><w:t>Gövde metni</w:t></w:r><w:r><w:drawing><w:txbxContent><w:p><w:r><w:t>Metin kutusu</w:t></w:r></w:p></w:txbxContent></w:drawing></w:r></w:p></w:body>',$xml);
 check(!str_contains(DocumentImport::read(docx($withBox),'kutulu.docx')['content'],'Metin kutusu'),'Metin kutuları ana metinde yinelenmez');
 check($result['warnings']!==[],'Word kapsam sınırlaması önizlemede açıklanır');
 $strict=str_replace('http://schemas.openxmlformats.org/wordprocessingml/2006/main','http://purl.oclc.org/ooxml/wordprocessingml/main',$xml);
 check(str_contains(DocumentImport::read(docx($strict),'strict.docx')['content'],'Şeffaflık'),'Strict Word belge biçimi okunur');
 denied(fn()=>DocumentImport::read(docx('<!DOCTYPE w:document [<!ENTITY x SYSTEM "file:///etc/passwd">]>'.$xml),'xxe.docx'),'DTD ve dış varlıklar reddedilir');
 denied(fn()=>DocumentImport::read(docx($xml,['word/vbaProject.bin'=>'macro']),'macro.docx'),'Makro içeren Word reddedilir');
 denied(fn()=>DocumentImport::read(docx(str_repeat('x',2097153)),'bomb.docx'),'Aşırı büyük XML açılmadan reddedilir');
 denied(fn()=>DocumentImport::read(docx('<broken>'),'broken.docx'),'Bozuk XML kullanıcı hatası olarak döner');
 denied(fn()=>DocumentImport::read(fileFixture('not a zip'),'fake.docx'),'Sahte Word dosyası reddedilir');
 denied(fn()=>UrlImport::validateUrl('http://127.0.0.1/admin',false),'Loopback IP adresi engellenir');
 denied(fn()=>UrlImport::validateUrl('http://localhost:8080',false),'Localhost adresi engellenir');
 denied(fn()=>UrlImport::validateUrl('http://192.168.1.1/test',false),'Özel ağ IP adresi engellenir');
 denied(fn()=>UrlImport::validateUrl('file:///etc/passwd',false),'HTTP dışı protokol reddedilir');
 check(UrlImport::validateUrl('ornek.com/kvkk',false)==='https://ornek.com/kvkk','Şemasız web adresine https eklenir');
 $kvkkHtml='<html><head><title>Örnek Aydınlatma Metni</title></head><body><nav>Ana Sayfa | İletişim</nav><main><h1>KVKK Aydınlatma Metni</h1><p>6698 sayılı Kişisel Verilerin Korunması Kanunu kapsamında veri sorumlusu sıfatıyla kişisel verilerinizi işliyoruz. İlgili kişi olarak haklarınızı kullanabilirsiniz.</p></main><footer>Telif Hakkı</footer></body></html>';
 $parsed=UrlImport::fromHtml($kvkkHtml,'https://ornek.com/kvkk',false);
 check($parsed['title']==='Örnek Aydınlatma Metni' && str_contains($parsed['content'],'6698 sayılı') && !str_contains($parsed['content'],'Telif Hakkı'),'HTML sayfadan menü ve altbilgi temizlenerek KVKK metni çıkarılır');
 $homeHtml='<html><body><p>Şirketimize hoş geldiniz. Ürünlerimizi inceleyebilirsiniz.</p><footer><a href="/kurumsal/kvkk-aydinlatma-metni">KVKK Aydınlatma Metni</a></footer></body></html>';
 $homeParsed=UrlImport::fromHtml($homeHtml,'https://ornek.com/',false);
 check(($homeParsed['discovered_url']??'')==='https://ornek.com/kurumsal/kvkk-aydinlatma-metni','Ana sayfadan KVKK aydınlatma bağlantısı otomatik bulunur');
 echo "\n$checks belge okuma kontrolü başarılı.\n";
} finally {foreach($paths as $path)@unlink($path);}
