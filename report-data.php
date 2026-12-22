<?php
declare(strict_types=1);
define('PUBLIC_ROOT',__DIR__);
require (is_file(__DIR__.'/app/bootstrap.php')?__DIR__.'/app/bootstrap.php':__DIR__.'/../kvkk-private/app/bootstrap.php');
header('Content-Type: application/json; charset=utf-8');header('X-Robots-Tag: noindex, nofollow');
if($_SERVER['REQUEST_METHOD']!=='GET') {http_response_code(405);header('Allow: GET');exit(json_encode(['error'=>'Desteklenmeyen metot.'],JSON_UNESCAPED_UNICODE));}
if(!schemaReady()) {http_response_code(503);exit(json_encode(['error'=>'Uygulama bakımda.'],JSON_UNESCAPED_UNICODE));}
$u=user();$guest=isset($_GET['guest']);$a=$guest?guestReport():($u?findAnalysis((int)($_GET['id']??0),$u):null);
if(!$a) {http_response_code($u||$guest?404:401);exit(json_encode(['error'=>'Rapor bulunamadı veya erişim yetkiniz yok.'],JSON_UNESCAPED_UNICODE));}
try {
    rateLimit('pdf-data',20,600);
    $reviews=$guest?[]:query('SELECT r.criterion,r.verdict,r.note,r.updated_at,u.name AS expert FROM reviews r JOIN users u ON u.id=r.expert_id WHERE analysis_id=? ORDER BY r.updated_at DESC LIMIT 100',[$a['id']])->fetchAll();
    if(!$guest && (int)$a['user_id']!==(int)$u['id']) audit((int)$u['id'],'report_read',(int)$a['id']);
    $version=$guest?null:analysisVersion((int)$a['id']);
    if($version && (int)$a['user_id']!==(int)($u['id']??0)) $version=['version_no'=>$version['version_no']];
    echo json_encode(['id'=>(int)$a['id'],'title'=>$a['title'],'sector'=>$a['sector'],'content'=>$a['content'],'created_at'=>$a['created_at'],
        'analysis'=>$a['result'],'reviews'=>$reviews,'version'=>$version,'guest'=>$guest],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
} catch(DomainException $ex) {http_response_code(429);echo json_encode(['error'=>$ex->getMessage()],JSON_UNESCAPED_UNICODE);}
