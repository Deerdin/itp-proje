<?php
if($u) {
$stats=query('SELECT COUNT(*) AS total,ROUND(AVG(a.score)) AS average FROM analyses a JOIN documents d ON d.id=a.document_id WHERE d.user_id=?',[$u['id']])->fetch();
$recent=query('SELECT a.id,a.score,a.created_at,d.title,d.sector FROM analyses a JOIN documents d ON d.id=a.document_id WHERE d.user_id=? ORDER BY a.id DESC LIMIT 3',[$u['id']])->fetchAll();
$reviewed=query('SELECT COUNT(DISTINCT a.id) FROM analyses a JOIN documents d ON d.id=a.document_id JOIN reviews r ON r.analysis_id=a.id WHERE d.user_id=?',[$u['id']])->fetchColumn();
} else { $stats=['total'=>0,'average'=>null];$recent=[];$reviewed=0; }
$samples=require __DIR__.'/../samples.php';
?>
<header class="hero">
<p class="hero-kicker"><?= icon('shield') ?> KVKK aydınlatma metni ön denetimi</p>
<h1><?= $u?'Merhaba, '.e(explode(' ',$u['name'])[0]).'.':'Aydınlatma metninizi analiz edin.' ?></h1>
<p class="hero-lead"><?= $u?'Yeni bir metin analiz edin veya son raporlarınıza dönün.':'Metninizi ekleyin; eksik veya zayıf başlıkları, dayanak cümleleri ve düzeltme önerileriyle birlikte görün.' ?></p>
<?php if($u): ?><p class="register-line" aria-label="Analiz istatistikleri"><span><strong><?= (int)$stats['total'] ?></strong> analiz</span><span>ortalama kapsam <strong><?= $stats['average']!==null?(int)$stats['average'].'/100':'—' ?></strong></span><span><strong><?= (int)$reviewed ?></strong> uzman görüşlü</span><a href="<?= url('history') ?>">Analiz geçmişi</a></p>
<?php else: ?><ul class="hero-facts"><li><?= icon('check') ?> 6 çekirdek + 2 tamamlayıcı kontrol</li><li><?= icon('check') ?> Her bulgu metindeki cümlesiyle</li><li><?= icon('check') ?> İlk analiz için hesap gerekmez</li></ul><?php endif ?>
</header>
<div class="analysis-grid"><section class="panel editor-panel" id="new-analysis">
<h2 class="editor-title">Yeni metin analizi</h2>
<?php if($revision): ?><div class="revision-note" role="status">Bu metin mevcut belgenizin yeni bir sürümü olarak kaydedilecek. Önceki rapor korunur. <a href="<?= url('report',['id'=>$revision['id']]) ?>">Önceki sürümü aç</a></div><?php endif ?>
<form method="post" class="analysis-form stack" data-draft-guard><?= csrf() ?><input type="hidden" name="action" value="analyze"><input type="hidden" name="parent_id" value="<?= (int)($old['parent_id']??0) ?>">
<div class="form-row"><label>Belge adı<input name="title" id="doc-title" required minlength="3" maxlength="150" placeholder="Örn. Web sitesi aydınlatma metni" value="<?= e($old['title']??'') ?>"></label><label>Sektör<select name="sector" id="doc-sector"><?php foreach(sectors() as $s): ?><option <?= ($old['sector']??'E-ticaret')===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach ?></select></label></div>
<div>
<div class="editor" id="dropzone">
<div class="editor-toolbar"><label for="doc-content">Aydınlatma metni</label><div class="editor-tools"><button class="tool-button" id="open-import-settings" type="button" aria-haspopup="dialog" aria-controls="import-settings"><?= icon('sliders') ?> <span>Yükleme ayarları</span></button><button class="upload-link" id="choose-document" type="button"><?= icon('upload') ?> Belge yükle</button><input hidden type="file" id="text-file" accept=".txt,.docx,.pdf,.png,.jpg,.jpeg,text/plain,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,image/png,image/jpeg"></div></div>
<div class="url-import-bar"><input type="url" id="url-import-input" placeholder="Web sitesi veya KVKK sayfası adresi (ör. https://ornek.com)" maxlength="2048" aria-label="Web sitesi adresi"><button class="upload-link" id="fetch-url-button" type="button"><?= icon('search') ?> Adresten çek</button></div>
<textarea name="content" id="doc-content" aria-describedby="import-help char-count" rows="11" required minlength="100" maxlength="100000" placeholder="Metninizi buraya yapıştırın veya bir dosyayı bu alana sürükleyin…"><?= e($old['content']??'') ?></textarea>
<div class="editor-status"><span id="import-help">PDF, Word, TXT, görsel (en fazla 5 MB) veya web adresi</span><span id="char-count" aria-live="polite">0 / 100.000</span></div>
<div class="editor-meter" aria-hidden="true"><div id="char-meter"></div></div>
</div>
<p class="form-help import-summary" id="import-summary" hidden></p>
<ol class="import-progress" aria-label="Belge yükleme adımları" hidden><li data-import-step="reading">Belge okunuyor</li><li data-import-step="preview">Metni kontrol edin</li><li data-import-step="ready">Analize hazır</li></ol><p id="file-feedback" class="form-help" role="status" aria-live="polite" aria-atomic="true"></p><button type="button" class="button secondary small" id="cancel-import" hidden>Belge okumayı iptal et</button></div>
<p class="form-help" id="draft-feedback" role="status"></p><div class="samples"><span>Bir örnekle deneyin</span><?php foreach($samples as $i=>$sample): ?><button class="sample-button" type="button" data-sample="<?= $i ?>"><?= ['E-ticaret','Eksik metin','Eğitim'][$i] ?></button><template id="sample-<?= $i ?>" data-title="<?= e($sample['title']) ?>" data-sector="<?= e($sample['sector']) ?>"><?= e($sample['content']) ?></template><?php endforeach ?></div>
<div class="form-bottom"><p><?= icon('lock') ?> <?= $u?'Metin yalnızca hesabınıza kaydedilir. Uzman incelemesini rapordan isteyebilirsiniz.':'Misafir raporu yalnızca oturumunuzda tutulur; uzmanlara açılmaz.' ?></p><button class="button" data-loading="Metin inceleniyor…"><?= !$u&&$guestUsed?'Giriş yaparak devam et':'Metni analiz et' ?> <?= icon('arrow') ?></button></div>
</form></section>
<aside class="analysis-aside">
<section class="panel how-panel"><h2>Neler kontrol edilir?</h2><ul class="check-list"><?php foreach(Analyzer::criteria() as $c): ?><li><?= icon('check') ?><span><?= e($c['title']) ?><?php if($c['kind']!=='Çekirdek'): ?> <small>tamamlayıcı</small><?php endif ?></span></li><?php endforeach ?></ul></section>
<section class="panel how-panel"><h2>Nasıl çalışır?</h2><ol class="steps"><li><span>1</span><div><h3>Metninizi ekleyin</h3><p>Yapıştırın veya dosya yükleyin.</p></div></li><li><span>2</span><div><h3>Bulguları inceleyin</h3><p>Eşleşen cümleler ve somut düzeltme önerileri.</p></div></li><li><span>3</span><div><h3>Düzeltin, doğrulatın</h3><p>Tekrar analiz edin, PDF indirin veya uzman isteyin.</p></div></li></ol><div class="info-note"><?= icon('book') ?><p>Skor, metindeki örüntülerin kapsamını gösterir. Hukuki uyumluluğu ölçmez.</p></div></section></aside></div>
<?php if($u): ?><section class="panel recent-panel"><div class="panel-heading"><div><h2>Son analizler</h2><p>En son kaldığınız yerden devam edin.</p></div><a class="text-link" href="<?= url('history') ?>">Tümünü görüntüle <?= icon('arrow') ?></a></div><?php if(!$recent): ?><div class="empty compact"><?= icon('file') ?><h3>İlk bulgunuz burada başlayacak.</h3><p>Yukarıdan bir metin analiz ederek geçmişinizi oluşturmaya başlayın.</p></div><?php else: require __DIR__.'/table.php';endif ?></section>

<?php endif ?>

<dialog id="import-preview" aria-labelledby="import-preview-title" aria-describedby="import-preview-description">
<div class="import-preview-layout">
<header class="import-preview-header"><h2 id="import-preview-title">Çıkarılan metni kontrol edin</h2><p id="import-preview-description">Metni aşağıda inceleyebilir, gerekli düzeltmeleri yaptıktan sonra analiz alanına aktarabilirsiniz.</p><p id="import-preview-note" class="form-help"></p></header>
<div class="import-preview-body"><label for="import-preview-text">Belgeden çıkarılan metin</label><textarea id="import-preview-text" rows="12" maxlength="100000" spellcheck="false"></textarea></div>
<footer class="import-preview-footer"><p id="import-replace-note" class="form-help" hidden>Aktardığınızda analiz alanındaki mevcut metin değiştirilecek.</p><div class="actions"><button class="button secondary" id="discard-import" type="button">Vazgeç</button><button class="button" id="apply-import" type="button">Metne aktar</button></div></footer>
</div></dialog>

<dialog id="import-settings" class="settings-dialog" aria-labelledby="import-settings-title">
<form method="dialog">
<header class="settings-head"><div><h2 id="import-settings-title">Yükleme ayarları</h2><p>Çoğu belge için değiştirmeniz gerekmez.</p></div><button class="icon-button" type="button" data-close-dialog aria-label="Kapat"><?= icon('x') ?></button></header>
<div class="settings-content">
<fieldset><legend>PDF’den hangi sayfalar alınsın?</legend>
<div class="option-group"><label class="option-card"><input type="radio" name="pdf-range" value="all" checked><span><strong>Tüm sayfalar</strong><small>En fazla 10 sayfalık belgeler</small></span></label>
<label class="option-card"><input type="radio" name="pdf-range" value="custom" id="pdf-range-custom"><span><strong>Sayfa aralığı</strong><small>Uzun belgeler için</small></span></label></div>
<div class="range-fields" id="pdf-range-fields" hidden><label for="pdf-start">İlk sayfa<input type="number" id="pdf-start" value="1" min="1" max="9999"></label><label for="pdf-end">Son sayfa<input type="number" id="pdf-end" min="1" max="9999" placeholder="Son"></label></div>
</fieldset>
<fieldset><legend>PDF nasıl okunsun?</legend>
<div class="option-group"><label class="option-card"><input type="radio" name="read-mode" value="auto" checked><span><strong>Otomatik <em>önerilen</em></strong><small>Yazılar doğrudan alınır, taranmış sayfalar OCR ile okunur.</small></span></label>
<label class="option-card"><input type="radio" name="read-mode" value="ocr" id="force-ocr"><span><strong>Hep OCR kullan</strong><small>Metin bozuk veya eksik çıkıyorsa. Daha yavaştır.</small></span></label></div>
</fieldset>
<p class="form-help">OCR, görseldeki yazıyı düzenlenebilir metne çevirir. Ayarlar bir sonraki yüklemede geçerli olur.</p>
</div>
<footer class="settings-foot"><button class="button ghost" type="button" id="reset-import-settings">Varsayılana dön</button><button class="button">Tamam</button></footer>
</form></dialog>
