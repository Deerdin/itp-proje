<?php
declare(strict_types=1);
define('PUBLIC_ROOT',__DIR__);
require (is_file(__DIR__.'/app/bootstrap.php')?__DIR__.'/app/bootstrap.php':__DIR__.'/../kvkk-private/app/bootstrap.php');
header('X-Robots-Tag: noindex, nofollow');
if(schemaReady()) { http_response_code(404);exit('Sayfa bulunamadı.'); }
$error=null;$success=false;
if($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        verifyCsrf(inputString($_POST,'csrf'));rateLimit('upgrade-network',10,900);
        $email=mb_strtolower(trim(inputString($_POST,'email')));
        $admin=query("SELECT id,password FROM users WHERE email=? AND role='admin'",[$email])->fetch();
        $valid=password_verify(inputString($_POST,'password'),$admin['password']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi');
        if(!$admin || !$valid) throw new DomainException('Yönetici e-postası veya parolası hatalı.');
        $mutex=fopen(ROOT.'/storage/upgrade.mutex','c');
        if(!$mutex || !flock($mutex,LOCK_EX)) throw new RuntimeException('Güncelleme kilidi alınamadı.');
        try { Database::migrate();$success=true; } finally {flock($mutex,LOCK_UN);fclose($mutex);}
    } catch(DomainException $ex) { $error=$ex->getMessage(); }
}
?>
<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Veritabanı güncellemesi · VeriLex</title><link rel="stylesheet" href="assets/app.css"></head><body><main class="install-main"><section class="panel install-panel"><a class="brand install-brand" href="index.php"><?= brandLogo() ?></a><h1>Veritabanı güncellemesi</h1>
<?php if($success): ?><p>Güncelleme tamamlandı. Mevcut hesaplar ve belgeler korundu. Eski belgeler uzmanlara kapalıdır; sahipleri inceleme talebi oluşturabilir.</p><p>Sunucudaki upgrade.php dosyasını kaldırabilirsiniz.</p><a class="button" href="index.php">Siteye dön</a>
<?php else: ?><p>Devam etmeden önce veritabanı yedeğinizi alın. Güncelleme yeni güvenlik ve inceleme tablolarını ekler. Mevcut yönetici hesabınızla onaylayın.</p><?php if($error): ?><p class="alert error" role="alert"><?= e($error) ?></p><?php endif ?><form method="post" class="stack"><?= csrf() ?><label>Yönetici e-postası<input type="email" name="email" required autocomplete="username" maxlength="190"></label><label>Parola<input type="password" name="password" required autocomplete="current-password"></label><button class="button">Güncellemeyi uygula</button></form><?php endif ?></section></main></body></html>
