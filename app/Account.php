<?php
declare(strict_types=1);
function securityState(int $id): array {
    $driver=db()->getAttribute(PDO::ATTR_DRIVER_NAME);
    $sql=$driver==='mysql'?'INSERT IGNORE INTO account_security(user_id) VALUES(?)':'INSERT OR IGNORE INTO account_security(user_id) VALUES(?)';
    query($sql,[$id]);
    return query('SELECT * FROM account_security WHERE user_id=?',[$id])->fetch();
}
function validatePassword(string $password): void {
    if(mb_strlen($password)<12 || strlen($password)>72) throw new DomainException('Parola en az 12 karakter olmalı ve 72 baytı aşmamalıdır.');
}
function confirmPassword(array $u, string $password): void {
    rateLimit('account-password',10,900);
    $hash=query('SELECT password FROM users WHERE id=?',[$u['id']])->fetchColumn();
    if(!$hash || !password_verify($password,$hash)) throw new DomainException('Mevcut parolanız hatalı.');
}
function invalidateSessions(int $id, bool $keepCurrent=false): void {
    securityState($id);
    query('UPDATE account_security SET session_version=session_version+1 WHERE user_id=?',[$id]);
    if($keepCurrent) {
        $_SESSION['auth_version']=(int)securityState($id)['session_version'];
        if(PHP_SAPI!=='cli') session_regenerate_id(true);
        $_SESSION['csrf']=bin2hex(random_bytes(32));
    }
}
function mailReady(): bool {
    return getenv('MAIL_ENABLED')==='1' && filter_var(getenv('MAIL_FROM')?:'',FILTER_VALIDATE_EMAIL)!==false;
}
function sendAccountMail(array $account,string $purpose): bool {
    if(!mailReady()) return false;
    $raw=bin2hex(random_bytes(32));
    $hash=hash('sha256',$raw);
    db()->beginTransaction();
    try {
        // Serialize token issuance for the same account on MySQL.
        query('UPDATE users SET name=name WHERE id=?',[$account['id']]);
        query('DELETE FROM account_tokens WHERE user_id=? AND purpose=?',[$account['id'],$purpose]);
        query('INSERT INTO account_tokens(token_hash,user_id,purpose,expires_at,created_at) VALUES(?,?,?,?,?)',[$hash,$account['id'],$purpose,time()+($purpose==='reset'?1800:3600),date('c')]);
        db()->commit();
    } catch(Throwable $ex) { db()->rollBack();throw $ex; }
    $link=rtrim(getenv('APP_URL')?:'http://localhost:8080','/').'/index.php?'.http_build_query(['page'=>'auth','mode'=>$purpose,'token'=>$raw]);
    $subject=$purpose==='reset'?'VeriLex parola yenileme':'VeriLex e-posta doğrulama';
    $message="Merhaba,\n\n".($purpose==='reset'?'Parolanızı yenilemek':'E-posta adresinizi doğrulamak')." için aşağıdaki bağlantıyı açın:\n\n".$link."\n\nBağlantı ".($purpose==='reset'?'30':'60')." dakika geçerlidir ve yalnızca bir kez kullanılabilir.\nBu isteği siz yapmadıysanız işlem yapmayın.\n\nVeriLex";
    $sent=deliverMail($account['email'],$subject,$message);
    if(!$sent) {
        query('DELETE FROM account_tokens WHERE token_hash=?',[$hash]);
        error_log('[VeriLex] ACCOUNT_MAIL_NOT_ACCEPTED purpose='.$purpose);
    }
    return $sent;
}
function deliverMail(string $email,string $subject,string $message): bool {
    if(!mailReady() || !filter_var($email,FILTER_VALIDATE_EMAIL)) return false;
    $from=getenv('MAIL_FROM')?:'';
    if(preg_match('/[\r\n]/',$from.$email.$subject)) return false;
    $testPath=getenv('MAIL_TEST_OUTBOX')?:'';
    if(!production() && getenv('KVKK_TEST_DB') && $testPath) {
        return @file_put_contents($testPath,json_encode(['to'=>$email,'subject'=>$subject,'body'=>$message],JSON_UNESCAPED_UNICODE)."\n",FILE_APPEND|LOCK_EX)!==false;
    }
    return function_exists('mail') && @mail($email,'=?UTF-8?B?'.base64_encode($subject).'?=',$message,
        ['From'=>'VeriLex <'.$from.'>','MIME-Version'=>'1.0','Content-Type'=>'text/plain; charset=UTF-8']);
}
function accountToken(string $raw,string $purpose): ?array {
    if(!preg_match('/^[a-f0-9]{64}$/D',$raw) || !in_array($purpose,['reset','verify'],true)) return null;
    $row=query('SELECT t.*,u.email FROM account_tokens t JOIN users u ON u.id=t.user_id WHERE token_hash=? AND purpose=? AND expires_at>?',[hash('sha256',$raw),$purpose,time()])->fetch();
    return $row?:null;
}
function consumeAccountToken(string $raw,string $purpose, string $password=''): void {
    if($purpose==='reset') validatePassword($password);
    db()->beginTransaction();
    try {
        $token=accountToken($raw,$purpose);
        if(!$token) throw new DomainException('Bağlantı geçersiz veya süresi dolmuş. Yeni bağlantı isteyin.');
        query('UPDATE users SET name=name WHERE id=?',[$token['user_id']]);
        $deleted=query('DELETE FROM account_tokens WHERE token_hash=? AND expires_at>?',[$token['token_hash'],time()]);
        if($deleted->rowCount()!==1) throw new DomainException('Bu bağlantı daha önce kullanılmış. Yeni bağlantı isteyin.');
        if($purpose==='reset') {
            query('UPDATE users SET password=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$token['user_id']]);
            invalidateSessions((int)$token['user_id']);
            query('DELETE FROM login_attempts WHERE email=?',[$token['email']]);
            query('DELETE FROM account_tokens WHERE user_id=?',[$token['user_id']]);
        } else {
            securityState((int)$token['user_id']);
            query('UPDATE account_security SET verified_at=? WHERE user_id=?',[date('c'),$token['user_id']]);
        }
        audit((int)$token['user_id'],$purpose==='reset'?'password_reset':'email_verified',(int)$token['user_id']);
        db()->commit();
    } catch(Throwable $ex) { db()->rollBack();throw $ex; }
}
function updateAccount(array $u,array $input): void {
    confirmPassword($u,inputString($input,'current_password'));
    $name=trim(inputString($input,'name'));$email=mb_strtolower(trim(inputString($input,'email')));
    if(mb_strlen($name)<2 || mb_strlen($name)>100) throw new DomainException('Ad soyad 2–100 karakter olmalıdır.');
    if(!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190) throw new DomainException('Geçerli bir e-posta adresi girin.');
    if(query('SELECT id FROM users WHERE email=? AND id<>?',[$email,$u['id']])->fetchColumn()) throw new DomainException('Bu e-posta adresi kullanılamıyor.');
    db()->beginTransaction();
    try {
        query('UPDATE users SET name=?,email=? WHERE id=?',[$name,$email,$u['id']]);
        if($email!==$u['email']) {
            securityState((int)$u['id']);query('UPDATE account_security SET verified_at=NULL WHERE user_id=?',[$u['id']]);
            query('DELETE FROM account_tokens WHERE user_id=?',[$u['id']]);
            invalidateSessions((int)$u['id'],true);
        }
        audit((int)$u['id'],'account_updated',(int)$u['id']);db()->commit();
    } catch(Throwable $ex) {db()->rollBack();if($ex instanceof PDOException && substr((string)$ex->getCode(),0,2)==='23') throw new DomainException('Bu e-posta adresi kullanılamıyor.');throw $ex;}
    if($email!==$u['email']) sendAccountMail(['id'=>$u['id'],'email'=>$email],'verify');
}
function deleteAccount(array $u, array $input): void {
    confirmPassword($u,inputString($input,'current_password'));
    if(inputString($input,'confirmation')!=='HESABIMI SİL') throw new DomainException('Onay alanına HESABIMI SİL yazın.');
    db()->beginTransaction();
    try {
        if($u['role']==='admin') {
            $admins=query("SELECT id FROM users WHERE role='admin'".(db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''))->fetchAll();
            if(count($admins)<2) throw new DomainException('Son yönetici hesabı silinemez. Önce başka bir yönetici atayın.');
        }
        query('DELETE FROM login_attempts WHERE email=?',[$u['email']]);
        query("UPDATE review_requests SET expert_id=NULL,status='pending',completed_at=NULL WHERE expert_id=?",[$u['id']]);
        query('DELETE FROM users WHERE id=?',[$u['id']]);db()->commit();
    } catch(Throwable $ex) { db()->rollBack();throw $ex; }
    $_SESSION=[];if(PHP_SAPI!=='cli') session_regenerate_id(true);
}
function exportAccount(array $u): array {
    confirmPassword($u,inputString($_POST,'current_password'));
    $reports=[];
    $rows=query('SELECT a.id FROM analyses a JOIN documents d ON d.id=a.document_id WHERE d.user_id=? ORDER BY a.id',[$u['id']])->fetchAll();
    foreach($rows as $row) {
        $a=findAnalysis((int)$row['id'],$u);unset($a['result_json']);
        $a['version']=analysisVersion((int)$a['id']);
        $a['review_history']=query('SELECT criterion,verdict,note,created_at FROM review_history WHERE analysis_id=? ORDER BY id',[$a['id']])->fetchAll();
        $a['reviews']=query('SELECT criterion,verdict,note,updated_at FROM reviews WHERE analysis_id=?',[$a['id']])->fetchAll();$reports[]=$a;
    }
    return ['exported_at'=>date('c'),'account'=>array_intersect_key($u,array_flip(['id','name','email','role'])),'analyses'=>$reports];
}
