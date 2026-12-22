<?php
declare(strict_types=1);
function audit(int $actor,string $action,int $object,string $detail=''): void {
    query('INSERT INTO audit_events(actor_id,action,object_id,detail,created_at) VALUES(?,?,?,?,?)',[$actor,$action,$object,$detail,date('c')]);
}
function requestReview(array $u,int $id,bool $enable): void {
    $a=findAnalysis($id,$u);
    if(!$a || (int)$a['user_id']!==(int)$u['id']) throw new DomainException('Bu belge için yetkiniz yok.');
    db()->beginTransaction();
    try {
        // The document row serializes consent changes and expert writes.
        query('UPDATE documents SET title=title WHERE id=?',[$a['document_id']]);
        if($enable) {
            if(!query('SELECT analysis_id FROM review_requests WHERE analysis_id=?',[$id])->fetchColumn())
                query('INSERT INTO review_requests(analysis_id,requested_at) VALUES(?,?)',[$id,date('c')]);
        } else query('DELETE FROM review_requests WHERE analysis_id=?',[$id]);
        audit((int)$u['id'],$enable?'review_requested':'review_revoked',$id);db()->commit();
    } catch(Throwable $ex) {db()->rollBack();throw $ex;}
    if($enable)runReviewDispatch();
}
function claimReview(array $u,int $id): void {
    if(!expert($u)) throw new DomainException('Uzman yetkisi gerekir.');
    // Atomic claim; parallel requests cannot overwrite another expert's assignment.
    $changed=query("UPDATE review_requests SET expert_id=?,status='in_progress' WHERE analysis_id=? AND expert_id IS NULL AND status='pending'",[$u['id'],$id]);
    if($changed->rowCount()!==1 && query("SELECT analysis_id FROM review_requests WHERE analysis_id=? AND expert_id=? AND status='in_progress'",[$id,$u['id']])->fetchColumn())return;
    if($changed->rowCount()!==1) throw new DomainException('Bu inceleme başka bir uzmana atanmış veya paylaşım kaldırılmış.');
    audit((int)$u['id'],'review_claimed',$id);
}
function completeReview(array $u,int $id): void {
    if(!expert($u) || !findAnalysis($id,$u)) throw new DomainException('İncelemeye erişiminiz yok.');
    $count=(int)query('SELECT COUNT(DISTINCT criterion) FROM reviews WHERE analysis_id=? AND expert_id=?',[$id,$u['id']])->fetchColumn();
    if($count!==count(Analyzer::criteria())) throw new DomainException('Tamamlamak için sekiz kriteri gerekçeleriyle değerlendirin.');
    $updated=query("UPDATE review_requests SET status='completed',completed_at=? WHERE analysis_id=? AND expert_id=?",[date('c'),$id,$u['id']]);
    if(!$updated->rowCount()) throw new DomainException('İnceleme paylaşımı kaldırılmış.');
    audit((int)$u['id'],'review_completed',$id);
}
function auditLabel(string $action): string {
    return ['report_read'=>'Rapor okundu','expert_document_read'=>'Uzman metni okudu','review_claimed'=>'İnceleme üstlenildi',
        'review_auto_assigned'=>'İnceleme otomatik atandı','review_mail_accepted'=>'Atama e-postası gönderime kabul edildi','review_requested'=>'İnceleme istendi','review_revoked'=>'Uzman erişimi kaldırıldı','review_completed'=>'İnceleme tamamlandı',
        'review_saved'=>'Değerlendirme kaydedildi','role_changed'=>'Rol değiştirildi','account_updated'=>'Hesap güncellendi',
        'password_reset'=>'Parola yenilendi','password_changed'=>'Parola değiştirildi','email_verified'=>'E-posta doğrulandı',
        'sessions_revoked'=>'Diğer oturumlar kapatıldı'][$action]??'Hesap işlemi';
}

/** Allocate only explicitly shared, unassigned requests; existing assignments stay intact. */
function dispatchReviews(): int {
    $assigned=0;db()->beginTransaction();
    try {
        // One database lock serializes allocation across simultaneous web/cron workers.
        query('UPDATE review_dispatch_lock SET touched=touched+1 WHERE id=1');
        $lock=db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':'';
        $experts=query("SELECT id FROM users WHERE role='expert' ORDER BY id".$lock)->fetchAll();
        $loads=[];
        foreach($experts as $expert){$id=(int)$expert['id'];$loads[$id]=['open'=>(int)query("SELECT COUNT(*) FROM review_requests WHERE expert_id=? AND status<>'completed'",[$id])->fetchColumn(),'total'=>(int)query('SELECT COUNT(*) FROM review_requests WHERE expert_id=?',[$id])->fetchColumn()];}
        $pending=query("SELECT q.analysis_id,d.user_id FROM review_requests q JOIN analyses a ON a.id=q.analysis_id JOIN documents d ON d.id=a.document_id WHERE q.expert_id IS NULL AND q.status='pending' ORDER BY q.requested_at,q.analysis_id")->fetchAll();
        foreach($pending as $request){
            $eligible=array_filter(array_keys($loads),fn($id)=>$id!==(int)$request['user_id']);
            if(!$eligible)continue;
            usort($eligible,fn($a,$b)=>($loads[$a]['open']<=>$loads[$b]['open'])?:($loads[$a]['total']<=>$loads[$b]['total'])?:($a<=>$b));
            $id=$eligible[0];$analysis=(int)$request['analysis_id'];
            $updated=query("UPDATE review_requests SET expert_id=?,status='in_progress' WHERE analysis_id=? AND expert_id IS NULL AND status='pending'",[$id,$analysis]);
            if(!$updated->rowCount())continue;
            $insert=db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?'INSERT IGNORE':'INSERT OR IGNORE';
            query($insert.' INTO review_notifications(analysis_id,expert_id,created_at) VALUES(?,?,?)',[$analysis,$id,date('c')]);
            audit($id,'review_auto_assigned',$analysis);$loads[$id]['open']++;$loads[$id]['total']++;$assigned++;
        }
        db()->commit();
    }catch(Throwable $ex){db()->rollBack();throw $ex;}
    return $assigned;
}
function processReviewNotifications(int $limit=10): array {
    $result=['accepted'=>0,'failed'=>0,'cancelled'=>0];
    if(!mailReady())return $result; // Keep pending until the mail service is configured.
    $now=time();$limit=max(1,min(100,$limit));
    $rows=query("SELECT id FROM review_notifications WHERE attempts<5 AND next_attempt<=? AND (status='pending' OR (status='sending' AND lease_until<?)) ORDER BY id LIMIT ".$limit,[$now,$now])->fetchAll();
    foreach($rows as $row){
        $id=(int)$row['id'];
        $claim=query("UPDATE review_notifications SET status='sending',attempts=attempts+1,lease_until=? WHERE id=? AND attempts<5 AND next_attempt<=? AND (status='pending' OR (status='sending' AND lease_until<?))",[$now+300,$id,$now,$now]);
        if(!$claim->rowCount())continue;
        $item=query('SELECT n.*,u.email,u.role,q.expert_id AS current_expert,q.status AS review_status FROM review_notifications n JOIN users u ON u.id=n.expert_id JOIN review_requests q ON q.analysis_id=n.analysis_id WHERE n.id=?',[$id])->fetch();
        if(!$item || !in_array($item['role'],['expert','admin'],true) || (int)$item['current_expert']!==(int)$item['expert_id'] || $item['review_status']==='completed'){
            query("UPDATE review_notifications SET status='cancelled',lease_until=0 WHERE id=?",[$id]);$result['cancelled']++;continue;
        }
        $link=rtrim(getenv('APP_URL')?:'http://localhost:8080','/').'/index.php?'.http_build_query(['page'=>'review','id'=>(int)$item['analysis_id']]);
        $message="Merhaba,\n\nVeriLex üzerinde size yeni bir analiz incelemesi atandı.\n\nİncelemeyi açmak için hesabınızla giriş yapın:\n".$link."\n\nİnceleme #".(int)$item['analysis_id']."\nBelge metni güvenlik nedeniyle bu e-postaya eklenmemiştir. Paylaşım izni kaldırılırsa incelemeye erişim kapanır.\n\nVeriLex";
        try{$sent=deliverMail($item['email'],'VeriLex · Yeni analiz incelemesi atandı',$message);}catch(Throwable $ex){$sent=false;}
        if($sent){query("UPDATE review_notifications SET status='sent',sent_at=?,lease_until=0 WHERE id=?",[date('c'),$id]);audit((int)$item['expert_id'],'review_mail_accepted',(int)$item['analysis_id']);$result['accepted']++;}
        else{query("UPDATE review_notifications SET status=?,next_attempt=?,lease_until=0 WHERE id=?",[(int)$item['attempts']>=5?'failed':'pending',$now+min(3600,60*(2**(int)$item['attempts'])),$id]);error_log('[VeriLex] REVIEW_MAIL_NOT_ACCEPTED');$result['failed']++;}
    }
    return $result;
}
function runReviewDispatch(): void {
    // A notification outage must not undo consent or make a completed request look failed.
    try{dispatchReviews();processReviewNotifications(3);}catch(Throwable $ex){error_log('[VeriLex] REVIEW_DISPATCH_FAILED type='.get_class($ex));}
}
