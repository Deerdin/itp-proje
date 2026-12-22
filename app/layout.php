<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> · VeriLex</title>
<meta name="description" content="<?= e($descriptions[$page]??'VeriLex çalışma alanı') ?>">
<meta name="theme-color" content="#0f3940">
<script src="assets/theme.js?v=<?= filemtime(PUBLIC_ROOT . '/assets/theme.js') ?>"></script>
<link rel="preload" href="assets/fonts/manrope-variable.ttf" as="font" type="font/ttf" crossorigin>
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg?v=<?= filemtime(PUBLIC_ROOT . '/assets/favicon.svg') ?>"><link rel="stylesheet" href="assets/app.css?v=<?= filemtime(PUBLIC_ROOT . '/assets/app.css') ?>">
<script src="assets/app.js?v=<?= filemtime(PUBLIC_ROOT . '/assets/app.js') ?>" defer></script>
<?php if($page==='analyze'): ?><script type="module" src="assets/document-import.mjs?v=<?= filemtime(PUBLIC_ROOT.'/assets/document-import.mjs') ?>"></script><?php endif ?>
<?php if($page==='report'): ?><script type="module" src="assets/report-pdf.mjs?v=<?= max(filemtime(PUBLIC_ROOT.'/assets/report-pdf.mjs'),filemtime(PUBLIC_ROOT.'/assets/pdf-renderer.mjs')) ?>"></script><?php endif ?>
<?php if(!production() && getenv('A11Y_TEST')==='1'): ?><script src="assets/vendor/audit/axe.min.js" defer></script><script src="assets/a11y-audit.js" defer></script><?php endif ?>
</head>
<body class="<?= $page==='auth'?'auth-body '.(($_GET['mode']??'')==='register'?'auth-register':''):'page-'.e($page) ?>">
<a class="skip" href="#main">İçeriğe geç</a>
<?php if($page==='auth'): require __DIR__.'/views/auth.php'; else: ?>
<button class="menu-backdrop" tabindex="-1" aria-hidden="true" type="button"></button>
<aside class="sidebar" id="sidebar" aria-label="Çalışma alanı menüsü">
<div class="sidebar-top">
<a class="brand" aria-label="VeriLex ana sayfa" href="<?= url('analyze') ?>"><?= brandLogo(true) ?></a>
<button class="sidebar-close icon-button" aria-label="Yan menüyü kapat" type="button"><?= icon('x') ?></button>
</div>
<nav aria-label="Ana menü">
<p class="nav-label">Çalışma alanı</p>
<a class="nav-item <?= $page==='analyze'?'active':'' ?>" href="<?= url('analyze') ?>" <?= $page==='analyze'?'aria-current="page"':'' ?>><?= icon('grid') ?><span><?= $u?'Genel bakış':'Metin analizi' ?></span></a>
<a class="nav-item <?= $page==='history'||$page==='report'?'active':'' ?>" href="<?= url('history') ?>" <?= in_array($page,['history','report'],true)?'aria-current="page"':'' ?>><?= icon('history') ?><span>Analiz geçmişi</span></a>
<?php if(expert($u)): ?><a class="nav-item <?= $page==='review'?'active':'' ?>" href="<?= url('review') ?>" <?= $page==='review'?'aria-current="page"':'' ?>><?= icon('seal') ?><span>Uzman incelemesi</span></a><?php endif ?>
<?php if($u && $u['role']==='admin'): ?>
<p class="nav-label">Yönetim</p>
<a class="nav-item <?= $page==='users'?'active':'' ?>" href="<?= url('users') ?>" <?= $page==='users'?'aria-current="page"':'' ?>><?= icon('users') ?><span>Kullanıcı yetkileri</span></a>
<a class="nav-item <?= $page==='logs'?'active':'' ?>" href="<?= url('logs') ?>" <?= $page==='logs'?'aria-current="page"':'' ?>><?= icon('list') ?><span>İşlem günlüğü</span></a>
<a class="nav-item <?= $page==='messages'?'active':'' ?>" href="<?= url('messages') ?>" <?= $page==='messages'?'aria-current="page"':'' ?>><?= icon('mail') ?><span>İletişim mesajları</span></a>
<a class="nav-item <?= $page==='research'?'active':'' ?>" href="<?= url('research') ?>" <?= $page==='research'?'aria-current="page"':'' ?>><?= icon('chart') ?><span>Araştırma ve veri seti</span></a>
<?php endif ?>
<?php if($u): ?><p class="nav-label">Hesap</p><a class="nav-item <?= $page==='account'?'active':'' ?>" href="<?= url('account') ?>" <?= $page==='account'?'aria-current="page"':'' ?>><?= icon('user') ?><span>Hesap ayarları</span></a><?php endif ?>
<a class="nav-item <?= $page==='privacy'?'active':'' ?>" href="<?= url('privacy') ?>" <?= $page==='privacy'?'aria-current="page"':'' ?>><?= icon('lock') ?><span>Veri kullanımı</span></a>
<a class="nav-item <?= $page==='about'?'active':'' ?>" href="<?= url('about') ?>" <?= $page==='about'?'aria-current="page"':'' ?>><?= icon('mail') ?><span>Hakkımızda</span></a>
</nav>
<div class="sidebar-bottom">
<button class="theme-toggle" type="button" aria-pressed="false" aria-label="Koyu temaya geç"><span class="theme-icon-dark"><?= icon('moon') ?></span><span class="theme-icon-light"><?= icon('sun') ?></span><span class="theme-text">Görünüm</span></button>
<?php if($u): ?><div class="profile"><span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($u['name'],0,1))) ?></span><div><strong><?= e($u['name']) ?></strong><small><?= e(roleName($u['role'])) ?></small></div><form method="post"><?= csrf() ?><input type="hidden" name="action" value="logout"><button class="icon-button" title="Çıkış yap" aria-label="Çıkış yap"><?= icon('logout') ?></button></form></div><?php else: ?>
<div class="guest-account"><p>Raporlarınızı saklamak ve uzman incelemesi istemek için hesap açın.</p><a class="button gold full" href="<?= url('auth') ?>">Giriş yap <?= icon('arrow') ?></a><a class="guest-register" href="<?= url('auth',['mode'=>'register']) ?>">Hesap oluştur</a></div>
<?php endif ?>
</div>
</aside>
<div class="app-shell">
<header class="topbar"><button class="icon-button mobile-toggle" aria-label="Menüyü aç" aria-expanded="false" aria-controls="sidebar"><?= icon('menu') ?></button><a class="mobile-brand" href="<?= url('analyze') ?>" aria-label="VeriLex ana sayfa"><?= brandLogo() ?></a><span class="topbar-title"><?= e($title) ?></span></header>
<main id="main" class="main" tabindex="-1">
<?php if($error): ?><div role="alert" class="alert error"><?= icon('alert') ?><span><?= e($error) ?></span></div><?php endif ?>
<?php if(isset($_SESSION['flash'])): ?><div role="status" class="alert success"><?= icon('check') ?><span><?= e($_SESSION['flash']) ?></span></div><?php unset($_SESSION['flash']);endif ?>
<?php
if(in_array($page,['analyze','history','report','review','privacy','account','users','logs','about','messages','research'],true)) require __DIR__.'/views/'.$page.'.php';
else echo '<section class="empty"><h1>'.e($title).'</h1><p>Çalışma alanından devam edebilirsiniz.</p><a class="button" href="'.url('analyze').'">Genel bakışa dön</a></section>';
?>
<footer class="footer"><span>© <?= date('Y') ?> VeriLex · Aydınlatma metni analizi</span><span>Otomatik sonuçlar hukuki görüş veya uyumluluk belgesi değildir. <a href="<?= url('privacy') ?>">Veri kullanımı</a> · <a href="<?= url('about') ?>">Hakkımızda ve iletişim</a></span></footer>
</main></div>
<?php endif ?>
</body></html>
