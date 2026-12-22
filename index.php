<?php
declare(strict_types=1);
define('PUBLIC_ROOT', __DIR__);
$bootstrap = is_file(__DIR__.'/app/bootstrap.php') ? __DIR__.'/app/bootstrap.php' : __DIR__.'/../kvkk-private/app/bootstrap.php';
require $bootstrap;
if(!schemaReady()) { http_response_code(503);header('Retry-After: 300');exit('<!doctype html><html lang="tr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Bakım · VeriLex</title><h1>Kısa bir bakım yapılıyor.</h1><p>Lütfen daha sonra tekrar deneyin.</p><p>Site yöneticisi: <a href="upgrade.php">veritabanı güncellemesi</a></p></html>'); }
$page=(string)($_GET['page']??'analyze');
if(!in_array($page,['auth','analyze','report','history','review','privacy','account','users','logs','about','messages','research'],true)) { http_response_code(404);$page='missing'; }
$u=user();$error=null;$old=$_POST;
if($_SERVER['REQUEST_METHOD']==='POST') {
 try {
    verifyCsrf(inputString($_POST,'csrf'));
    $action=(string)($_POST['action']??'');
    if($action==='contact') {
        saveContactMessage($_POST);
        flash('Mesajınız bize ulaştı. Teşekkür ederiz.');go('about');
    }
    if(in_array($action,['forgot','reset','verify'],true)) {
        rateLimit('recovery-network',100,3600);rateLimit('recovery',6,900);
        if($action==='forgot') {
            $email=mb_strtolower(trim(inputString($_POST,'email')));
            if(!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Geçerli bir e-posta adresi girin.');
            $account=query('SELECT id,email FROM users WHERE email=?',[$email])->fetch();
            if($account) sendAccountMail($account,'reset');
            flash('Adres kayıtlıysa ve e-posta hizmeti etkinse parola yenileme bağlantısı gönderildi. Gelen kutunuzu ve spam klasörünü kontrol edin.');go('auth',['mode'=>'forgot']);
        }
        consumeAccountToken(inputString($_POST,'token'),$action,inputString($_POST,'password'));
        flash($action==='reset'?'Parolanız yenilendi. Yeni parolanızla giriş yapın.':'E-posta adresiniz doğrulandı.');go($u?'account':'auth');
    }
    if(in_array($action,['login','register'],true)) {
        $email=mb_strtolower(trim(inputString($_POST,'email')));
        $password=inputString($_POST,'password');
        rateLimit('auth-network',300,900);rateLimit('auth',30,900);
        if(!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190) throw new DomainException('Geçerli bir e-posta adresi girin.');
        if($action==='register') {
            $name=trim(inputString($_POST,'name'));
            rateLimit('register-network',100,3600);rateLimit('register',5,3600);
            if(mb_strlen($name)<2 || mb_strlen($name)>100) throw new DomainException('Görünen ad 2–100 karakter olmalıdır.');
            if(mb_strlen($password)<12 || strlen($password)>72) throw new DomainException('Parola en az 12 karakter olmalı ve 72 baytı aşmamalıdır.');
            if(query('SELECT id FROM users WHERE email=?',[$email])->fetchColumn()) throw new DomainException('Bu e-posta ile kayıt oluşturulamıyor. Giriş yapmayı deneyin.');
            try { query('INSERT INTO users(name,email,password,role,created_at) VALUES(?,?,?,?,?)',[$name,$email,password_hash($password,PASSWORD_DEFAULT),'user',date('c')]); }
            catch(PDOException $ex) { if(substr((string)$ex->getCode(),0,2)==='23') throw new DomainException('Bu e-posta ile kayıt oluşturulamıyor. Giriş yapmayı deneyin.');throw $ex; }
            $uid=(int)db()->lastInsertId();
            securityState($uid);sendAccountMail(['id'=>$uid,'email'=>$email],'verify');
        } else {
            $attempt=query('SELECT * FROM login_attempts WHERE email=?',[$email])->fetch();
            if($attempt && (int)$attempt['attempts']>=5 && time()-(int)$attempt['last_attempt']<900) throw new DomainException('Çok fazla giriş denemesi. 15 dakika sonra tekrar deneyin.');
            $account=query('SELECT * FROM users WHERE email=?',[$email])->fetch();
            $dummy='$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi';
            $valid=password_verify($password,$account['password']??$dummy);
            if(!$account || !$valid) {
                if($attempt) query('UPDATE login_attempts SET attempts=?,last_attempt=? WHERE email=?',[(time()-(int)$attempt['last_attempt']>=900?1:(int)$attempt['attempts']+1),time(),$email]);
                else query('INSERT INTO login_attempts(email,attempts,last_attempt) VALUES(?,?,?)',[$email,1,time()]);
                throw new DomainException('E-posta veya parola hatalı.');
            }
            query('DELETE FROM login_attempts WHERE email=?',[$email]);$uid=(int)$account['id'];
        }
        session_regenerate_id(true);$_SESSION['user_id']=$uid;$_SESSION['auth_version']=(int)securityState($uid)['session_version'];$_SESSION['csrf']=bin2hex(random_bytes(32));
        if(guestReport() && ($_GET['next']??'')==='guest') go('report',['guest'=>1]);
        go('analyze');
    }
    if($action==='analyze') { if(!$u) rateLimit('analysis-network',600,600);rateLimit('analysis',30,600); }
    if($action==='analyze' && !$u) {
        $input=validateAnalysisInput($_POST);
        if(guestUsed()) { $_SESSION['pending_analysis']=$input;go('auth',['reason'=>'quota']); }
        createGuestAnalysis($input);go('report',['guest'=>1]);
    }
    if(!$u) go('auth');
    require ROOT.'/app/account-actions.php';
    if($action==='request_review' || $action==='revoke_review') { requestReview($u,(int)($_POST['id']??0),$action==='request_review');flash($action==='request_review'?'Uzman inceleme talebiniz oluşturuldu.':'Uzman erişimi kaldırıldı. Mevcut değerlendirmeler raporunuzda korunur.');go('report',['id'=>(int)$_POST['id']]); }
    if($action==='claim_review') { claimReview($u,(int)($_POST['id']??0));go('review',['id'=>(int)$_POST['id']]); }
    if($action==='complete_review') { completeReview($u,(int)($_POST['id']??0));flash('İnceleme tamamlandı.');go('review'); }
    if($action==='save_guest') {
        $report=guestReport();
        if(!$report) throw new DomainException('Kaydedilecek misafir analizi bulunamadı.');
        $id=createAnalysis($u,$report);unset($_SESSION['guest_report']);
        flash('Misafir analiziniz hesabınıza kaydedildi.');go('report',['id'=>$id]);
    }
    if($action==='logout') { $_SESSION=[];session_regenerate_id(true);go('auth'); }
    if($action==='analyze') { $id=createAnalysis($u,$_POST);flash('Analiz tamamlandı ve geçmişinize kaydedildi.');go('report',['id'=>$id]); }
    if($action==='review') { saveReview($u,(int)($_POST['id']??0),$_POST);flash('Uzman değerlendirmeniz kaydedildi.');go('review',['id'=>(int)$_POST['id']]); }
    if($action==='rename' || $action==='delete') {
        $a=findAnalysis((int)($_POST['id']??0),$u);
        if(!$a || (int)$a['user_id']!==(int)$u['id']) throw new DomainException('Bu belge üzerinde işlem yapma yetkiniz yok.');
        if($action==='delete') { deleteAnalysis($u,(int)$a['id']);flash('Belge ve ilişkili analiz verileri silindi.');go('history'); }
        $title=trim((string)($_POST['title']??''));
        if(mb_strlen($title)<3 || mb_strlen($title)>150) throw new DomainException('Belge adı 3–150 karakter olmalıdır.');
        query('UPDATE documents SET title=? WHERE id=?',[$title,$a['document_id']]);flash('Belge adı güncellendi.');go('report',['id'=>$a['id']]);
    }
    if($action==='role') {
        if($u['role']!=='admin') throw new DomainException('Yönetici yetkisi gerekir.');
        $id=(int)($_POST['user_id']??0);$role=(string)($_POST['role']??'');
        if($id===(int)$u['id']) throw new DomainException('Kendi rolünüzü bu ekrandan değiştiremezsiniz.');
        if(!in_array($role,['user','expert','admin'],true)) throw new DomainException('Geçersiz rol.');
        db()->beginTransaction();
        try {
            query("SELECT id FROM users WHERE role='admin' ORDER BY id".(db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''))->fetchAll();
            if(query('SELECT role FROM users WHERE id=?',[$u['id']])->fetchColumn()!=='admin') throw new DomainException('Yönetici yetkiniz kaldırılmış. Yeniden giriş yapın.');
            $target=query('SELECT role FROM users WHERE id=?',[$id])->fetchColumn();
            if(!$target) throw new DomainException('Kullanıcı bulunamadı.');
            query('UPDATE users SET role=? WHERE id=?',[$role,$id]);
            if($role==='user') query("UPDATE review_requests SET expert_id=NULL,status='pending',completed_at=NULL WHERE expert_id=?",[$id]);
            invalidateSessions($id);audit((int)$u['id'],'role_changed',$id,$role);db()->commit();
        } catch(Throwable $ex) {db()->rollBack();throw $ex;}
        runReviewDispatch();flash('Kullanıcı rolü güncellendi.');go('users');
    }
    if($action==='export_dataset') {
        if(!$u || $u['role']!=='admin') throw new DomainException('Yönetici yetkisi gerekir.');
        $format=inputString($_POST,'format','jsonl');
        $stamp=date('Y-m-d');
        header('X-Content-Type-Options: nosniff');
        header('X-Robots-Tag: noindex, nofollow');
        if($format==='csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="verilex-dataset-'.$stamp.'.csv"');
            echo ResearchDataset::exportCsv();
        } else {
            header('Content-Type: application/x-ndjson; charset=utf-8');
            header('Content-Disposition: attachment; filename="verilex-dataset-'.$stamp.'.jsonl"');
            echo ResearchDataset::exportJsonl();
        }
        exit;
    }
 } catch(DomainException $ex) { $error=$ex->getMessage(); }
}
$u=user();
if(!$u && !in_array($page,['auth','analyze','report','privacy','about','missing'],true)) go('auth');
$guestUsed=(!$u && !in_array($page,['privacy','about'],true)) ? guestUsed() : false;
if($u && $page==='analyze' && !$_POST && isset($_SESSION['pending_analysis'])) { $old=$_SESSION['pending_analysis'];unset($_SESSION['pending_analysis']); }
if($u && $page==='auth' && !in_array($_GET['mode']??'',['reset','verify'],true)) go('analyze');
if(in_array($page,['users','logs','messages','research'],true) && (!$u || $u['role']!=='admin')) {http_response_code(403);$page='forbidden';}
if($page==='review' && !expert($u)) { http_response_code(403);$page='forbidden'; }
$revision=null;
if($page==='analyze' && !empty($_GET['revise'])) {
    $revision=$u?findAnalysis((int)$_GET['revise'],$u):null;
    if(!$revision || (int)$revision['user_id']!==(int)$u['id']) { http_response_code(404);$page='missing';$revision=null; }
    elseif(!$_POST) $old=['title'=>$revision['title'],'sector'=>$revision['sector'],'content'=>$revision['content'],'parent_id'=>$revision['id']];
}
$titles=['about'=>'Hakkımızda ve iletişim','messages'=>'İletişim mesajları','users'=>'Kullanıcı yetkileri','logs'=>'İşlem günlüğü','research'=>'Araştırma ve veri seti','account'=>'Hesap ayarları','privacy'=>'Veri kullanımı','auth'=>'Giriş yap','analyze'=>'Genel bakış','report'=>'Analiz raporu','history'=>'Analiz geçmişi','review'=>'Uzman çalışma alanı','missing'=>'Sayfa bulunamadı','forbidden'=>'Erişim yetkisi gerekli'];
$descriptions=['about'=>'VeriLex ne yapar ve bize nasıl ulaşırsınız.','privacy'=>'Metin, hesap ve oturum verilerinin nasıl kullanıldığını öğrenin.','auth'=>'Türkçe aydınlatma metinlerini incelemek için güvenli çalışma alanınıza giriş yapın.','analyze'=>'Yeni aydınlatma metni analizi başlatın ve son çalışmalarınızı takip edin.','report'=>'Kriter bazlı bulguları, metin kanıtlarını ve uzman değerlendirmelerini inceleyin.','history'=>'Kaydedilmiş analizlerinizi arayın, filtreleyin ve karşılaştırın.','review'=>'Analiz bulgularını gerekçeli uzman etiketleriyle değerlendirin.','research'=>'Değerlendiriciler arası Cohen\'s Kappa uyumunu ve anonim veri seti dışa aktarımını yönetin.'];
$titles['analyze']=$u?'Genel bakış':'Metin analizi';
if(in_array($page,['auth','report','history','review','account','users','logs','messages','research','forbidden','missing'],true)) header('X-Robots-Tag: noindex, nofollow');
$title=$titles[$page]??'VeriLex';
if($page==='auth' && in_array($_GET['mode']??'',['reset','verify'],true)) header('Referrer-Policy: no-referrer');
ob_start();
require ROOT.'/app/layout.php';
ob_end_flush();
