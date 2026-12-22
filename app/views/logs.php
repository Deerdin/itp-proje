<?php
if(!$u || $u['role']!=='admin'){http_response_code(403);echo '<div class="alert error">Yönetici yetkisi gerekir.</div>';return;}
$total=(int)query('SELECT COUNT(*) FROM audit_events')->fetchColumn();
$number=max(1,min(max(1,(int)ceil($total/50)),(int)($_GET['p']??1)));$offset=($number-1)*50;
$events=query('SELECT a.*,u.name FROM audit_events a LEFT JOIN users u ON u.id=a.actor_id ORDER BY a.id DESC LIMIT 50 OFFSET '.$offset)->fetchAll();
?>
<div class="page-heading"><div><h1>İşlem günlüğü</h1><p>Yetki değişikliklerini ve kayıt altına alınan uygulama işlemlerini izleyin.</p></div></div>
<section class="panel"><div class="panel-heading"><div><h2>İşlem kayıtları</h2><p>Belge metni ve parola kaydedilmez. Her sayfada en fazla 50 işlem gösterilir.</p></div><span class="count-label"><?= $total ?> işlem</span></div>
<?php if(!$events): ?><div class="empty compact"><p>Henüz işlem kaydı bulunmuyor.</p></div><?php else: ?>
<div class="table-wrap"><table><caption class="visually-hidden">Uygulama işlem kayıtları</caption><thead><tr><th scope="col">Zaman</th><th scope="col">Kullanıcı</th><th scope="col">İşlem</th><th scope="col">Kayıt</th></tr></thead><tbody><?php foreach($events as $event): ?><tr><td class="nowrap"><?= e(date('d.m.Y H:i',strtotime($event['created_at']))) ?></td><td><?= e($event['name']??'Silinmiş kullanıcı') ?></td><td><?= e(auditLabel($event['action'])) ?></td><td>#<?= (int)$event['object_id'] ?></td></tr><?php endforeach ?></tbody></table></div>
<?php endif ?><div class="pagination"><span><?= $total ?> işlem · Sayfa <?= $number ?></span><div><?php if($number>1): ?><a class="button secondary small" href="<?= url('logs',['p'=>$number-1]) ?>">Önceki</a><?php endif ?><?php if($offset+50<$total): ?><a class="button secondary small" href="<?= url('logs',['p'=>$number+1]) ?>">Sonraki</a><?php endif ?></div></div></section>
