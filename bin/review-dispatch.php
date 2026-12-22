<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
if(!schemaReady()){fwrite(STDERR,"Önce veritabanı güncellemesini uygulayın.\n");exit(1);}
try{
    $assigned=dispatchReviews();$mail=processReviewNotifications(50);
    echo json_encode(['assigned'=>$assigned,'mail_enabled'=>mailReady(),'notifications'=>$mail],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL;
}catch(Throwable $ex){fwrite(STDERR,"İnceleme dağıtımı tamamlanamadı.\n");exit(1);}
