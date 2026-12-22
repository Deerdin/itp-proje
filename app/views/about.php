<?php $mail=contactEmail();$instagram=contactInstagram(); ?>
<header class="hero">
<p class="hero-kicker"><?= icon('book') ?> Hakkımızda</p>
<h1>Aydınlatma metinlerini anlaşılır hale getiriyoruz.</h1>
<p class="hero-lead">VeriLex, KVKK aydınlatma metninizdeki eksik veya zayıf başlıkları kanıtıyla gösterir; hukukçu olmayan ekiplerin de neyi düzelteceğini bilmesini sağlar.</p>
</header>

<section class="about-grid" aria-label="Yaptığımız iş">
<article class="panel about-card"><?= icon('search') ?><h2>Ne yapıyoruz?</h2><p>Metninizi KVKK’nın 10. ve 11. maddeleri çerçevesinde 6 çekirdek ve 2 tamamlayıcı kontrolde tarıyor, her bulguyu metninizdeki cümleyle eşleştiriyoruz.</p></article>
<article class="panel about-card"><?= icon('users') ?><h2>Kimin için?</h2><p>KOBİ’lerde KVKK uyumundan sorumlu çalışanlar ve raporunu bir uzmana doğrulatmak isteyen herkes için.</p></article>
<article class="panel about-card"><?= icon('seal') ?><h2>İlkemiz</h2><p>Kara kutu puan yerine kanıt. Skor yalnızca metin kapsamını gösterir; hukuki görüş veya uyumluluk belgesi değildir.</p></article>
</section>

<div class="contact-grid" id="contact">
<section class="panel contact-form-panel">
<h2>Bize yazın</h2><p>Sorunuzu veya önerinizi iletin; verdiğiniz e-posta adresinden size dönüş yapalım.</p>
<form method="post" action="<?= url('about') ?>" class="stack" data-draft-guard><?= csrf() ?><input type="hidden" name="action" value="contact">
<div class="form-pair"><label>Ad soyad<input name="name" required minlength="2" maxlength="100" autocomplete="name" value="<?= e($old['name']??$u['name']??'') ?>"></label><label>E-posta<input type="email" name="email" required maxlength="190" autocomplete="email" value="<?= e($old['email']??$u['email']??'') ?>"></label></div>
<label>Konu<select name="topic"><?php foreach(contactTopics() as $topic): ?><option <?= ($old['topic']??'')===$topic?'selected':'' ?>><?= e($topic) ?></option><?php endforeach ?></select></label>
<label>Mesajınız<textarea name="message" rows="6" required minlength="10" maxlength="3000"><?= e($old['message']??'') ?></textarea></label>
<div class="visually-hidden" aria-hidden="true"><label>Web siteniz<input name="website" tabindex="-1" autocomplete="off"></label></div>
<div class="form-bottom"><p><?= icon('lock') ?> <span>Bilgileriniz yalnızca mesajınızı yanıtlamak için kullanılır. <a class="text-link" href="<?= url('privacy') ?>">Veri kullanımı</a></span></p><button class="button" data-loading="Gönderiliyor…">Mesajı gönder <?= icon('arrow') ?></button></div>
</form>
</section>
<aside class="panel contact-info">
<h2>İletişim bilgileri</h2>
<ul>
<li><?= icon('mail') ?><div><small>E-posta</small><a href="mailto:<?= e($mail) ?>"><?= e($mail) ?></a></div></li>
<li><?= icon('instagram') ?><div><small>Instagram</small><a href="https://www.instagram.com/<?= e($instagram) ?>/" target="_blank" rel="noopener noreferrer">@<?= e($instagram) ?></a></div></li>
</ul>
<div class="info-note"><?= icon('shield') ?><p>Mesajınıza incelenecek metindeki kişisel verileri veya parolanızı eklemeyin.</p></div>
</aside>
</div>
