<?php
declare(strict_types=1);
function analysisVersion(int $analysisId): ?array {
    $row=query('SELECT v.series_id,v.version_no,s.title AS series_title FROM document_versions v JOIN document_series s ON s.id=v.series_id JOIN analyses a ON a.document_id=v.document_id WHERE a.id=?',[$analysisId])->fetch();
    return $row?:null;
}
function attachVersion(int $documentId,array $u,int $parentId,string $title,string $now): void {
    if($parentId) {
        $parent=findAnalysis($parentId,$u);
        if(!$parent || (int)$parent['user_id']!==(int)$u['id']) throw new DomainException('Yeni sürümü oluşturulacak belge bulunamadı veya size ait değil.');
        $version=analysisVersion($parentId);
        if(!$version) throw new DomainException('Belgenin sürüm bilgisi bulunamadı.');
        $series=(int)$version['series_id'];
        $state=query('SELECT id,next_version FROM document_series WHERE id=? AND user_id=?'.(db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''),[$series,$u['id']])->fetch();
        // A locking read also prevents a concurrently deleted parent from being reused.
        $alive=query('SELECT d.id FROM documents d JOIN analyses a ON a.document_id=d.id WHERE a.id=? AND d.user_id=?'.(db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''),[$parentId,$u['id']])->fetchColumn();
        if(!$alive) throw new DomainException('Önceki sürüm silinmiş. Yeni belge olarak analiz edin.');
        $number=(int)$state['next_version'];
        query('UPDATE document_series SET next_version=next_version+1 WHERE id=?',[$series]);
    } else {
        query('INSERT INTO document_series(user_id,title,created_at) VALUES(?,?,?)',[$u['id'],$title,$now]);
        $series=(int)db()->lastInsertId();$number=1;
    }
    query('INSERT INTO document_versions(document_id,series_id,version_no) VALUES(?,?,?)',[$documentId,$series,$number]);
}
function versionHistory(int $analysisId,array $u): array {
    $a=findAnalysis($analysisId,$u);
    if(!$a || (int)$a['user_id']!==(int)$u['id']) return [];
    $v=analysisVersion($analysisId);if(!$v) return [];
    return query('SELECT a.id,a.score,a.model_version,a.created_at,d.title,v.version_no FROM document_versions v JOIN documents d ON d.id=v.document_id JOIN analyses a ON a.document_id=d.id WHERE v.series_id=? AND d.user_id=? ORDER BY v.version_no DESC LIMIT 100',[$v['series_id'],$u['id']])->fetchAll();
}
function deleteAnalysis(array $u,int $id): void {
    $a=findAnalysis($id,$u);
    if(!$a || (int)$a['user_id']!==(int)$u['id']) throw new DomainException('Bu belge üzerinde işlem yapma yetkiniz yok.');
    $v=analysisVersion($id);db()->beginTransaction();
    try {
        query('DELETE FROM documents WHERE id=? AND user_id=?',[$a['document_id'],$u['id']]);
        if($v) query('DELETE FROM document_series WHERE id=? AND user_id=? AND NOT EXISTS(SELECT 1 FROM document_versions WHERE series_id=?)',[$v['series_id'],$u['id'],$v['series_id']]);
        db()->commit();
    } catch(Throwable $ex){db()->rollBack();throw $ex;}
}
