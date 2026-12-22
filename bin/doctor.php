<?php
/** Read-only environment checks. Does not create tables or print credentials. */
declare(strict_types=1);
if(PHP_SAPI!=='cli') {http_response_code(404);exit;}
define('ROOT',__DIR__.'/..');
if(is_file(ROOT.'/.env')) foreach(file(ROOT.'/.env',FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $line) {
    $line=trim($line);if($line==='' || $line[0]==='#' || !str_contains($line,'=')) continue;
    [$key,$value]=explode('=',$line,2);$key=trim($key);$value=trim($value);
    if(!preg_match('/^[A-Z][A-Z0-9_]*$/D',$key)) continue;
    if(strlen($value)>=2 && (($value[0]==='"' && substr($value,-1)==='"') || ($value[0]==="'" && substr($value,-1)==="'"))) $value=substr($value,1,-1);
    if(getenv($key)===false) putenv($key.'='.$value);
}
require ROOT.'/app/Config.php';require ROOT.'/app/Database.php';
$failed=0;
function result(bool $ok,string $label): void {global $failed;echo ($ok?'OK: ':'FAIL: ').$label.PHP_EOL;if(!$ok)$failed++;}
result(PHP_VERSION_ID>=(production()?80200:80000),'PHP sürümü: '.PHP_VERSION);
foreach(['mbstring','PDO',getenv('DB_DRIVER')==='mysql'?'pdo_mysql':'pdo_sqlite'] as $extension) result(extension_loaded($extension),'Eklenti: '.$extension);
result(is_dir(ROOT.'/storage') && is_writable(ROOT.'/storage'),'storage yazılabilir');
result(!is_dir(ROOT.'/storage/sessions') || is_writable(ROOT.'/storage/sessions'),'Özel oturum dizini yazılabilir');
try {enforceProductionConfig();result(true,'Ortam yapılandırması');}catch(Throwable $error){result(false,safeErrorReason($error));}
try {$db=Database::connection();result(true,'Veritabanı bağlantısı');$ready=(bool)$db->query('SELECT version FROM schema_migrations WHERE version='.Database::SCHEMA_VERSION)->fetchColumn();result($ready,'Güncel veritabanı şeması');}catch(Throwable $error){result(false,safeErrorReason($error));}
foreach(['zip','dom'] as $extension) result(extension_loaded($extension),'Belge okuma eklentisi: '.$extension);
foreach(['document-import.mjs','report-pdf.mjs','vendor/pdfjs/pdf.worker.mjs','vendor/ocr/worker.min.js','vendor/ocr/lang/tur.traineddata.gz','fonts/manrope-pdf-regular.ttf'] as $file) result(is_file(ROOT.'/assets/'.$file),'Yerel belge bileşeni: '.$file);
echo 'INFO: E-posta gönderimi '.(getenv('MAIL_ENABLED')==='1'?'etkin; gerçek teslim ayrıca sınanmalı.':'kapalı.').PHP_EOL;
if(production() && getenv('INSTALL_TOKEN')) echo 'WARN: İlk kurulum bittiyse INSTALL_TOKEN değerini kaldırın.'.PHP_EOL;
echo 'INFO: Yedek geri yükleme ve web sunucusu dosya erişim kuralları ayrıca doğrulanmalıdır.'.PHP_EOL;
exit($failed?1:0);
