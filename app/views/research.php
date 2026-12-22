<?php
$overview = ResearchDataset::overview();
$experts = $overview['experts'];
$expertA = (int)($_GET['expert_a'] ?? ($experts[0]['id'] ?? 0));
$expertB = (int)($_GET['expert_b'] ?? ($experts[1]['id'] ?? 0));
$comparison = ResearchDataset::compareExperts($expertA, $expertB);
$overall = $comparison['overall'];
$verdictLabels = [
    'sufficient' => 'Yeterli',
    'insufficient' => 'Yetersiz',
    'uncertain' => 'Belirsiz',
];
?>
<header class="page-head">
  <div>
    <p class="eyebrow">TÜBİTAK İP2 · Altın Standart ve Uyum</p>
    <h1>Araştırma ve veri seti</h1>
    <p class="muted">Değerlendiriciler arası Cohen's Kappa uyumunu ölçün ve etiketlenmiş veri setini anonim olarak dışa aktarın.</p>
  </div>
</header>

<section class="panel">
  <div class="panel-heading">
    <div>
      <h2>Veri seti özeti</h2>
      <p>Uzman inceleme kuyruğunda kaydedilen etiketleme istatistikleri.</p>
    </div>
  </div>
  <p class="register-line">
    <span><strong><?= (int)$overview['labeled_analyses'] ?></strong> etiketli metin</span>
    <span><strong><?= (int)$overview['total_labels'] ?></strong> kriter etiketi</span>
    <span><strong><?= count($experts) ?></strong> değerlendirici (uzman/yönetici)</span>
  </p>
  <div class="actions">
    <form method="post">
      <?= csrf() ?>
      <input type="hidden" name="action" value="export_dataset">
      <input type="hidden" name="format" value="jsonl">
      <button class="button" <?= $overview['total_labels'] === 0 ? 'disabled' : '' ?>><?= icon('download') ?> JSONL indir (BERTurk için)</button>
    </form>
    <form method="post">
      <?= csrf() ?>
      <input type="hidden" name="action" value="export_dataset">
      <input type="hidden" name="format" value="csv">
      <button class="button secondary" <?= $overview['total_labels'] === 0 ? 'disabled' : '' ?>><?= icon('download') ?> CSV indir (Excel / SPSS)</button>
    </form>
  </div>
  <p class="form-help">Dışa aktarmada kullanıcı adı, e-posta veya hesap bilgileri yer almaz; yalnızca anonim belge/analiz kimlikleri, sektör, metin ve uzman etiketleri indirilir.</p>
</section>

<section class="panel">
  <div class="panel-heading">
    <div>
      <h2>Değerlendiriciler arası uyum (Cohen's Kappa)</h2>
      <p>Aynı analiz ve kriter üzerinde karar vermiş iki değerlendiriciyi karşılaştırın.</p>
    </div>
  </div>

  <?php if (count($experts) < 2): ?>
    <div class="empty compact">
      <?= icon('users') ?>
      <h3>En az iki değerlendirici gerekli</h3>
      <p>Cohen's Kappa hesaplayabilmek için sistemde en az iki uzman veya yönetici hesabı bulunmalıdır.</p>
    </div>
  <?php else: ?>
    <form method="get" class="stack">
      <input type="hidden" name="page" value="research">
      <div class="form-row">
        <label>1. Değerlendirici
          <select name="expert_a">
            <?php foreach ($experts as $ex): ?>
              <option value="<?= (int)$ex['id'] ?>" <?= (int)$ex['id'] === $expertA ? 'selected' : '' ?>>
                <?= e($ex['name']) ?> (<?= (int)$ex['label_count'] ?> etiket)
              </option>
            <?php endforeach ?>
          </select>
        </label>
        <label>2. Değerlendirici
          <select name="expert_b">
            <?php foreach ($experts as $ex): ?>
              <option value="<?= (int)$ex['id'] ?>" <?= (int)$ex['id'] === $expertB ? 'selected' : '' ?>>
                <?= e($ex['name']) ?> (<?= (int)$ex['label_count'] ?> etiket)
              </option>
            <?php endforeach ?>
          </select>
        </label>
      </div>
      <div><button class="button secondary">Uyumu hesapla</button></div>
    </form>

    <?php if ($expertA === $expertB): ?>
      <p class="form-help">Karşılaştırma için iki farklı değerlendirici seçin.</p>
    <?php elseif ($overall['n'] === 0): ?>
      <div class="empty compact">
        <?= icon('chart') ?>
        <h3>Ortak etiketlenmiş kriter bulunamadı</h3>
        <p>Seçilen iki değerlendiricinin ortak karar verdiği bir analiz-kriter çifti henüz yok.</p>
      </div>
    <?php else: ?>
      <?php
        $kappa = $overall['kappa'];
        $badgeClass = $kappa >= 0.75 ? 'found' : ($kappa >= 0.40 ? 'partial' : 'missing');
        $badgeText = $kappa >= 0.75 ? 'Yüksek uyum (κ ≥ 0,75 hedefi sağlandı)' : ($kappa >= 0.40 ? 'Orta düzey uyum (kalibrasyon önerilir)' : 'Düşük uyum (uzlaştırma gerekli)');
      ?>
      <div class="stack">
        <p>
          <strong>Genel Cohen's Kappa (κ):</strong>
          <strong><?= number_format($kappa, 4, ',', '.') ?></strong>
          <span class="badge <?= $badgeClass ?>"><?= e($badgeText) ?></span>
        </p>
        <p class="form-help">
          Ortak değerlendirme (n): <strong><?= (int)$overall['n'] ?></strong> ·
          Uzlaşma: <strong><?= (int)$overall['agreed'] ?></strong> ·
          Gözlenen uyum (P₀): <strong><?= number_format($overall['po'], 4, ',', '.') ?></strong> ·
          Şans uyumu (Pₑ): <strong><?= number_format($overall['pe'], 4, ',', '.') ?></strong>
        </p>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Kriter</th>
                <th>Ortak (n)</th>
                <th>Uzlaşma</th>
                <th>P₀</th>
                <th>Kappa (κ)</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($comparison['by_criterion'] as $row): $s = $row['stats']; ?>
                <tr>
                  <td><?= e($row['title']) ?></td>
                  <td><?= (int)$s['n'] ?></td>
                  <td><?= (int)$s['agreed'] ?></td>
                  <td><?= $s['n'] > 0 ? number_format($s['po'], 4, ',', '.') : '—' ?></td>
                  <td><?= $s['n'] > 0 ? number_format($s['kappa'], 4, ',', '.') : '—' ?></td>
                </tr>
              <?php endforeach ?>
            </tbody>
          </table>
        </div>

        <?php if ($comparison['disagreements']): ?>
          <h3>Uzlaştırma bekleyen görüş ayrılıkları (<?= count($comparison['disagreements']) ?>)</h3>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Belge</th>
                  <th>Kriter</th>
                  <th>1. Değerlendirici</th>
                  <th>2. Değerlendirici</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($comparison['disagreements'] as $d): ?>
                  <tr>
                    <td><strong><?= e($d['title']) ?></strong><br><small class="muted"><?= e($d['sector']) ?></small></td>
                    <td><?= e($d['criterion_title']) ?></td>
                    <td><span class="badge partial"><?= e($verdictLabels[$d['verdict_a']] ?? $d['verdict_a']) ?></span><br><small><?= e($d['note_a']) ?></small></td>
                    <td><span class="badge partial"><?= e($verdictLabels[$d['verdict_b']] ?? $d['verdict_b']) ?></span><br><small><?= e($d['note_b']) ?></small></td>
                    <td><a class="text-link" href="<?= url('report', ['id' => $d['analysis_id']]) ?>">Rapor <?= icon('arrow') ?></a></td>
                  </tr>
                <?php endforeach ?>
              </tbody>
            </table>
          </div>
        <?php endif ?>
      </div>
    <?php endif ?>
  <?php endif ?>
</section>
