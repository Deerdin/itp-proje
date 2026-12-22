<?php
declare(strict_types=1);
define('PUBLIC_ROOT',__DIR__);
require (is_file(__DIR__.'/app/bootstrap.php')?__DIR__.'/app/bootstrap.php':__DIR__.'/../kvkk-private/app/bootstrap.php');
header('Content-Type: application/json; charset=utf-8');header('X-Robots-Tag: noindex, nofollow');
if($_SERVER['REQUEST_METHOD']!=='POST') {header('Allow: POST');http_response_code(405);exit(json_encode(['error'=>'Dosyayı belge alanından seçin.'],JSON_UNESCAPED_UNICODE));}
try {
    if(!schemaReady()) {http_response_code(503);throw new DomainException('Uygulama kısa bir bakımda.');}
    verifyCsrf($_SERVER['HTTP_X_CSRF_TOKEN']??null);
    $u=user();if(!$u) rateLimit('import-network',120,600);rateLimit('document-import',20,600);
    if(isset($_POST['url'])) {
        echo json_encode(UrlImport::fetch(inputString($_POST,'url')),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        exit;
    }
    $file=$_FILES['document']??null;
    if(is_array($file) && in_array($file['error']??null,[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true)) throw new DomainException('Dosya sunucunun yükleme sınırını aşıyor. Daha küçük bir dosya seçin.');
    if(!is_array($file) || !isset($file['error']) || !is_int($file['error']) || $file['error']!==UPLOAD_ERR_OK || !is_string($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) throw new DomainException('Dosya yüklenemedi. En fazla 5 MB boyutunda bir belge seçin.');
    echo json_encode(DocumentImport::read($file['tmp_name'],inputString($file,'name')),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
} catch(DomainException $ex) {
    if(http_response_code()!==429 && http_response_code()!==503) http_response_code(str_contains($ex->getMessage(),'Güvenlik')?403:422);
    echo json_encode(['error'=>$ex->getMessage()],JSON_UNESCAPED_UNICODE);
}
