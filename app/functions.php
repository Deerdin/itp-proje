<?php
declare(strict_types=1);
function db(): PDO { return Database::connection(); }
function query(string $sql, array $params=[]): PDOStatement { $s=db()->prepare($sql);$s->execute($params);return $s; }
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $page, array $params=[]): string { return 'index.php?' . http_build_query(['page'=>$page]+$params); }
function go(string $page, array $params=[]): void { header('Location: '.url($page,$params),true,303);exit; }
function csrf(): string { return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">'; }
function verifyCsrf(?string $token): void {
    if (!$token || !hash_equals($_SESSION['csrf'] ?? '',$token)) throw new DomainException('Güvenlik doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.');
}
function user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $u=query('SELECT id,name,email,role FROM users WHERE id=?',[$_SESSION['user_id']])->fetch();
    if(!$u) return null;
    $state=securityState((int)$u['id']);
    if((int)($_SESSION['auth_version']??0)!==(int)$state['session_version']) { unset($_SESSION['user_id'],$_SESSION['auth_version']);return null; }
    return $u+['verified_at'=>$state['verified_at']];
}
function expert(?array $u): bool { return $u && in_array($u['role'],['expert','admin'],true); }
function roleName(string $role): string { return ['user'=>'Standart kullanıcı','expert'=>'Denetim uzmanı','admin'=>'Yönetici'][$role] ?? 'Kullanıcı'; }
function statusName(string $status): string { return ['found'=>'Bulgu var','partial'=>'Kısmi bulgu','missing'=>'Bulgu yok'][$status] ?? $status; }
function badge(string $status): string { return '<span class="badge '.e($status).'">'.e(statusName($status)).'</span>'; }
function flash(string $text): void { $_SESSION['flash']=$text; }
function findAnalysis(int $id, array $u): ?array {
    $row=query('SELECT a.*,d.title,d.content,d.sector,d.user_id,u.name AS owner FROM analyses a JOIN documents d ON d.id=a.document_id JOIN users u ON u.id=d.user_id WHERE a.id=?',[$id])->fetch();
    if (!$row) return null;
    if((int)$row['user_id'] !== (int)$u['id']) {
        if(!expert($u) || !query('SELECT analysis_id FROM review_requests WHERE analysis_id=? AND expert_id=?',[$id,$u['id']])->fetchColumn()) return null;
    }
    $row['result']=json_decode($row['result_json'],true,512,JSON_THROW_ON_ERROR);return $row;
}
function createAnalysis(array $u, array $input): int {
    ['title'=>$title,'content'=>$text,'sector'=>$sector,'parent_id'=>$parentId]=validateAnalysisInput($input);
    $result=Analyzer::run($text);$now=date('c');db()->beginTransaction();
    try {
        query('INSERT INTO documents(user_id,title,sector,content,created_at) VALUES(?,?,?,?,?)',[$u['id'],$title,$sector,$text,$now]);
        $doc=(int)db()->lastInsertId();
        attachVersion($doc,$u,$parentId,$title,$now);
        query('INSERT INTO analyses(document_id,score,model_version,result_json,created_at) VALUES(?,?,?,?,?)',[$doc,$result['score'],Analyzer::VERSION,json_encode($result,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$now]);
        $id=(int)db()->lastInsertId();db()->commit();return $id;
    } catch(Throwable $e) { db()->rollBack();throw $e; }
}
function sectors(): array { return ['E-ticaret','Finans','Eğitim','Teknoloji','Sağlık','Diğer']; }
function saveReview(array $u,int $id,array $input): void {
    if(!expert($u)) throw new DomainException('Bu işlem için uzman yetkisi gerekir.');
    if(!findAnalysis($id,$u)) throw new DomainException('Analiz bulunamadı.');
    $key=(string)($input['criterion']??'');$verdict=(string)($input['verdict']??'');$note=trim((string)($input['note']??''));
    if(!array_key_exists($key,Analyzer::criteria()) || !in_array($verdict,['sufficient','insufficient','uncertain'],true)) throw new DomainException('Geçerli bir kriter ve değerlendirme seçin.');
    if(mb_strlen($note)<10 || mb_strlen($note)>2000) throw new DomainException('Gerekçe 10–2.000 karakter olmalıdır.');
    // One annotation per expert and criterion; another expert's label remains independent.
    db()->beginTransaction();
    try {
        query('UPDATE documents SET title=title WHERE id=(SELECT document_id FROM analyses WHERE id=?)',[$id]);
        // Locking reads see the latest consent even under MySQL REPEATABLE READ.
        $request=query('SELECT * FROM review_requests WHERE analysis_id=? AND expert_id=?'.(db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''),[$id,$u['id']])->fetch();
        if(!$request) throw new DomainException('Bu inceleme size atanmamış veya paylaşım kaldırılmış.');
        $existing=query('SELECT id FROM reviews WHERE analysis_id=? AND expert_id=? AND criterion=?',[$id,$u['id'],$key])->fetchColumn();
        if($existing && !query('SELECT id FROM review_history WHERE analysis_id=? AND expert_id=? AND criterion=?',[$id,$u['id'],$key])->fetchColumn()) {
            // Preserve the previous decision when a pre-upgrade review is edited for the first time.
            $previous=query('SELECT * FROM reviews WHERE id=?',[$existing])->fetch();
            query('INSERT INTO review_history(analysis_id,expert_id,criterion,verdict,note,created_at) VALUES(?,?,?,?,?,?)',[$id,$u['id'],$key,$previous['verdict'],$previous['note'],$previous['updated_at']]);
        }
        if($existing) query('UPDATE reviews SET verdict=?,note=?,updated_at=? WHERE id=?',[$verdict,$note,date('c'),$existing]);
        else query('INSERT INTO reviews(analysis_id,expert_id,criterion,verdict,note,updated_at) VALUES(?,?,?,?,?,?)',[$id,$u['id'],$key,$verdict,$note,date('c')]);
        query('INSERT INTO review_history(analysis_id,expert_id,criterion,verdict,note,created_at) VALUES(?,?,?,?,?,?)',[$id,$u['id'],$key,$verdict,$note,date('c')]);
        query("UPDATE review_requests SET status='in_progress',completed_at=NULL WHERE analysis_id=?",[$id]);
        audit((int)$u['id'],'review_saved',$id,$key.':'.$verdict);
        db()->commit();
    } catch(Throwable $e) { db()->rollBack();throw $e; }
}
function icon(string $name): string {
    $paths=[
        'shield'=>'<path d="M12 3 4 6v6c0 5 8 9 8 9s8-4 8-9V6l-8-3Z"/><path d="m8 12 3 3 5-6"/>',
        'grid'=>'<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
        'file'=>'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
        'history'=>'<path d="M3 11a9 9 0 1 1 3 8M3 4v7h7m2-4v6l4 2"/>',
        'check'=>'<path d="m5 12 4 4L19 6"/>',
        'arrow'=>'<path d="M5 12h14m-5-5 5 5-5 5"/>',
        'arrow-left'=>'<path d="M19 12H5m5-5-5 5 5 5"/>',
        'plus'=>'<path d="M12 5v14M5 12h14"/>',
        'logout'=>'<path d="M9 21H4V3h5m5 5 4 4-4 4m-6-4h12"/>',
        'download'=>'<path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/>',
        'search'=>'<circle cx="10" cy="10" r="7"/><path d="m16 16 5 5"/>',
        'book'=>'<path d="M12 5c-3-3-7-3-10-2v16c4-1 7-1 10 2 3-3 6-3 10-2V3c-3-1-7-1-10 2Zm0 0v16"/>',
        'chart'=>'<path d="M4 3v18h17M9 16v-5m5 5V6m5 10v-7"/>',
        'lock'=>'<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/>',
        'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>',
        'copy'=>'<rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/>',
        'upload'=>'<path d="M12 16V4m-5 5 5-5 5 5M4 16v4h16v-4"/>',
        'bolt'=>'<path d="M13 2 4 14h7l-1 8 9-12h-7Z"/>',
        'alert'=>'<path d="M12 3 2 20h20Z"/><path d="M12 10v4m0 3v.01"/>',
        'eye'=>'<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'user'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
        'users'=>'<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c1-3.5 3.5-5 6.5-5s5.5 1.5 6.5 5M16 4.5a3.5 3.5 0 0 1 0 7M18 15c2 .6 3 2.2 3.5 5"/>',
        'list'=>'<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>',
        'sun'=>'<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'moon'=>'<path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5Z"/>',
        'x'=>'<path d="M6 6l12 12M18 6 6 18"/>',
        'minus'=>'<path d="M6 12h12"/>',
        'print'=>'<path d="M7 9V3h10v6M7 18H4v-8h16v8h-3M7 14h10v7H7Z"/>',
        'sliders'=>'<path d="M4 7h10m4 0h2M4 17h4m4 0h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/>',
        'mail'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 7 9-7"/>',
        'phone'=>'<path d="M5 3h4l2 5-3 2a14 14 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2Z"/>',
        'pin'=>'<path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/>',
        'instagram'=>'<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5v.01"/>',
        'seal'=>'<circle cx="12" cy="10" r="6"/><path d="m9 15-2 7 5-3 5 3-2-7"/>',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name]??$paths['file']).'</svg>';
}

function validateAnalysisInput(array $input): array {
    $title=trim(inputString($input,'title'));$text=trim(str_replace(["\r\n","\r"],"\n",inputString($input,'content')));$sector=inputString($input,'sector','Diğer');
    if(mb_strlen($title)<3 || mb_strlen($title)>150) throw new DomainException('Belge adı 3–150 karakter olmalıdır.');
    if(mb_strlen($text)<100 || mb_strlen($text)>100000) throw new DomainException('Analiz metni 100–100.000 karakter olmalıdır.');
    $parent=is_int($input['parent_id']??null)?(string)$input['parent_id']:trim(inputString($input,'parent_id','0'));
    if(!preg_match('/^\d{1,10}$/D',$parent)) throw new DomainException('Geçerli bir önceki sürüm seçin.');
    $parent=(int)$parent;
    if(!in_array($sector,sectors(),true)) throw new DomainException('Geçerli bir sektör seçin.');
    return ['title'=>$title,'content'=>$text,'sector'=>$sector,'parent_id'=>$parent];
}
function guestToken(): string {
    $token=$_COOKIE['kvkk_trial']??'';
    if(!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D',$token)) {
        $token=bin2hex(random_bytes(32));
        setcookie('kvkk_trial',$token,['expires'=>time()+31536000,'path'=>'/','httponly'=>true,
            'secure'=>secureRequest(),'samesite'=>'Lax']);
        $_COOKIE['kvkk_trial']=$token;
    }
    return $token;
}
function guestUsed(): bool {
    return (bool)query('SELECT token_hash FROM guest_trials WHERE token_hash=?',[hash('sha256',guestToken())])->fetchColumn();
}
function createGuestAnalysis(array $input): void {
    $data=validateAnalysisInput($input);
    if($data['parent_id']) throw new DomainException('Belge sürümü oluşturmak için giriş yapın.');
    $result=Analyzer::run($data['content']);
    try {
        query('INSERT INTO guest_trials(token_hash,used_at) VALUES(?,?)',[hash('sha256',guestToken()),date('c')]);
    } catch(PDOException $e) {
        if(substr((string)$e->getCode(),0,2)==='23') throw new DomainException('Misafir analiz hakkınızı kullandınız. Devam etmek için giriş yapın.');
        throw $e;
    }
    $_SESSION['guest_report']=$data+['id'=>0,'user_id'=>null,'created_at'=>date('c'),'model_version'=>Analyzer::VERSION,
        'score'=>$result['score'],'result'=>$result];
}
function guestReport(): ?array {
    return $_SESSION['guest_report']??null;
}

function rateLimit(string $scope, int $limit, int $seconds): void {
    // Independent of the session cookie, so repeated new sessions do not bypass request limits.
    // Production uses a keyed hash of REMOTE_ADDR; forwarding headers are never trusted.
    if (PHP_SAPI==='cli') return;
    $address=$_SERVER['REMOTE_ADDR']??'unknown';
    // Per-account limits avoid penalising everyone behind a library or office NAT.
    // Anonymous auth/register endpoints retain an independent, broader network ceiling.
    if(isset($_SESSION['user_id'])) $address='account:'.(int)$_SESSION['user_id'];
    elseif(!str_ends_with($scope,'-network')) $address.='|'.guestToken();
    $bucket=(int)floor(time()/$seconds);
    $key=hash_hmac('sha256',$scope.'|'.$address.'|'.$bucket,getenv('APP_KEY')?:'local-development');
    $driver=db()->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver==='mysql') query('INSERT INTO rate_limits(rate_key,hits,expires_at) VALUES(?,1,?) ON DUPLICATE KEY UPDATE hits=hits+1',[$key,($bucket+1)*$seconds]);
    else query('INSERT INTO rate_limits(rate_key,hits,expires_at) VALUES(?,1,?) ON CONFLICT(rate_key) DO UPDATE SET hits=hits+1',[$key,($bucket+1)*$seconds]);
    if ((int)query('SELECT hits FROM rate_limits WHERE rate_key=?',[$key])->fetchColumn()>$limit) {
        http_response_code(429);header('Retry-After: '.max(1,($bucket+1)*$seconds-time()));
        throw new DomainException('Çok fazla istek gönderdiniz. Lütfen biraz bekleyip tekrar deneyin.');
    }
    if (random_int(1,100)===1) query('DELETE FROM rate_limits WHERE expires_at<?',[time()]);
}

/** Display the supplied brand asset, preserving its pixels and transparency. */
function brandMark(): string {
    return '<svg class="brand-mark" viewBox="0 0 40 40" aria-hidden="true" focusable="false"><path d="M9 2h16l11 11v22a3 3 0 0 1-3 3H9a3 3 0 0 1-3-3V5a3 3 0 0 1 3-3Z" fill="#0f3940"/><path d="M25 2l11 11h-8a3 3 0 0 1-3-3V2Z" fill="#2e7f8a"/><path d="M11.5 16.5h5.2l3.3 8.4 3.3-8.4h5.2L22.6 31h-5.2Z" fill="#fff"/></svg>';
}
function brandLogo(bool $onDark=false): string {
    return '<span class="brand-logo" role="img" aria-label="VeriLex">'.brandMark().'<span class="brand-word" aria-hidden="true">Veri<b>Lex</b></span></span>';
}
function brandMonogram(): string { return brandMark(); }
/** Çekirdek+tamamlayıcı kriterlerin, kullanıcının son analizlerindeki durum dağılımı. */
function criteriaCoverage(int $userId,int $limit=40): array {
    $rows=query('SELECT a.result_json FROM analyses a JOIN documents d ON d.id=a.document_id WHERE d.user_id=? ORDER BY a.id DESC LIMIT '.(int)$limit,[$userId])->fetchAll(PDO::FETCH_COLUMN);
    $out=[];foreach(Analyzer::criteria() as $key=>$c) $out[$key]=['title'=>$c['title'],'kind'=>$c['kind'],'found'=>0,'partial'=>0,'missing'=>0,'total'=>0];
    foreach($rows as $json) {
        $r=json_decode((string)$json,true);if(!is_array($r)||empty($r['criteria'])) continue;
        foreach($out as $key=>&$bucket) { $st=$r['criteria'][$key]['status']??null;if(in_array($st,['found','partial','missing'],true)) {$bucket[$st]++;$bucket['total']++;} }
        unset($bucket);
    }
    return $out;
}
function scoreTone(int $score): string { return $score>=75?'good':($score>=40?'medium':'low'); }
function scoreLabel(int $score): string { return $score>=75?'Güçlü kapsam':($score>=40?'Geliştirilebilir':'Belirgin eksikler'); }
/** Durum ikonu: renk yalnız değil, biçim de durumu taşır (dolu onay, ünlem, çarpı). */
function statusIcon(string $status): string {
    $map=['found'=>'check','partial'=>'minus','missing'=>'x'];
    return '<span class="status-icon '.e($status).'" aria-hidden="true">'.icon($map[$status]??'minus').'</span>';
}
/** Güvenlik baskısı gilyoş deseni: sunucuda bir kez üretilen dalgalı halkalar. */
function guillochePaths(): string {
    static $out=null; if($out!==null) return $out; $out='';
    foreach([[94,4.2,30,0.0],[94,4.2,30,0.55],[90,3.6,30,1.1],[86,3.0,42,0.0],[86,3.0,42,0.4]] as [$base,$amp,$freq,$phase]) {
        $pts=[];for($i=0;$i<=720;$i++){ $t=$i/720*2*M_PI;$rad=$base+$amp*sin($freq*$t+$phase);$pts[]=round(100+$rad*cos($t),2).','.round(100+$rad*sin($t),2); }
        $out.='<polyline class="seal-guilloche" points="'.implode(' ',$pts).'"/>';
    }
    return $out;
}
/** Skor mührü: gilyoş rozet + 100 çentikli halka; skor kadar çentik mühür mürekkebiyle basılır. */
function scoreRing(int $score,int $size=168,string $caption='/100'): string {
    $score=max(0,min(100,$score));$class=$size<=72?'ring-sm':($size<=140?'ring-md':'ring-lg');
    if($class==='ring-sm') $svg='<svg viewBox="0 0 100 100" aria-hidden="true"><circle class="ring-track" cx="50" cy="50" r="44"/><circle class="ring-value" cx="50" cy="50" r="44" pathLength="100" stroke-dasharray="100 100" stroke-dashoffset="'.(100-$score).'" transform="rotate(-90 50 50)"/></svg>';
    else {
        $ticks='';
        for($i=0;$i<100;$i++){ $a=($i/100)*2*M_PI-M_PI/2;$c=cos($a);$n=sin($a);$long=$i%10===0;$r1=$long?64:66.5;$r2=75;
            $ticks.='<line class="tick'.($i<$score?' on':'').'" x1="'.round(100+$r1*$c,2).'" y1="'.round(100+$r1*$n,2).'" x2="'.round(100+$r2*$c,2).'" y2="'.round(100+$r2*$n,2).'"/>'; }
        $svg='<svg viewBox="0 0 200 200" aria-hidden="true">'.guillochePaths().'<circle class="seal-face" cx="100" cy="100" r="79"/>'.$ticks.'<circle class="seal-inner" cx="100" cy="100" r="59"/></svg>';
    }
    return '<div class="score-ring '.$class.' '.scoreTone($score).'" role="img" aria-label="Kapsam skoru '.$score.' / 100">'.$svg.'<div class="ring-label" aria-hidden="true"><strong>'.$score.'</strong>'.($caption!==''?'<small>'.e($caption).'</small>':'').'</div></div>';
}
/** Rapor seri numarası: VLX-YYYY-000123. */
function reportSerial(array $a,bool $guest=false): string { return $guest?'VLX-MİSAFİR':'VLX-'.date('Y',strtotime((string)$a['created_at'])).'-'.str_pad((string)(int)$a['id'],6,'0',STR_PAD_LEFT); }
/** Yatay ilerleme çubuğu: SVG ile (satır içi stil yok). $parts = [[yüzde,sınıf],...] */
function barSvg(array $parts,string $class=''): string {
    $x=0.0;$out='<svg class="bar '.e($class).'" viewBox="0 0 100 6" preserveAspectRatio="none" aria-hidden="true" focusable="false"><rect class="bar-track" x="0" y="0" width="100" height="6"/>';
    foreach($parts as [$pct,$cls]) { $w=max(0,min(100-$x,(float)$pct));if($w>0) $out.='<rect class="bar-fill '.e($cls).'" x="'.round($x,2).'" y="0" width="'.round($w,2).'" height="6"/>';$x+=$w; }
    return $out.'</svg>';
}

function paragraphDiff(string $before,string $after): array {
    // Multiset comparison preserves duplicate counts without quadratic text-diff cost.
    $split=fn($s)=>array_values(array_filter(array_map('trim',preg_split('/\R+/u',$s)?:[]),fn($s)=>$s!==''));
    $old=$split($before);$new=$split($after);
    $subtract=function($left,$right) { $counts=array_count_values($right);$out=[];foreach($left as $line) {if(($counts[$line]??0)>0) $counts[$line]--;else $out[]=$line;}return $out; };
    return ['removed'=>$subtract($old,$new),'added'=>$subtract($new,$old)];
}
