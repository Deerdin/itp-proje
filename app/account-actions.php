<?php
// Included only after authentication and CSRF verification by index.php.
if($action==='account_update') { updateAccount($u,$_POST);flash('Hesap bilgileriniz güncellendi.');go('account'); }
if($action==='password_change') {
    confirmPassword($u,inputString($_POST,'current_password'));
    $password=inputString($_POST,'new_password');validatePassword($password);
    if($password!==inputString($_POST,'password_repeat')) throw new DomainException('Yeni parolalar eşleşmiyor.');
    db()->beginTransaction();
    try {
        query('UPDATE users SET password=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$u['id']]);
        query('DELETE FROM account_tokens WHERE user_id=?',[$u['id']]);invalidateSessions((int)$u['id'],true);
        audit((int)$u['id'],'password_changed',(int)$u['id']);db()->commit();
    } catch(Throwable $ex) {db()->rollBack();throw $ex;}
    flash('Parolanız güncellendi ve diğer oturumlarınız kapatıldı.');go('account');
}
if($action==='sessions_revoke') {
    confirmPassword($u,inputString($_POST,'current_password'));invalidateSessions((int)$u['id'],true);
    audit((int)$u['id'],'sessions_revoked',(int)$u['id']);flash('Diğer cihazlardaki oturumlarınız kapatıldı.');go('account');
}
if($action==='verify_send') {
    rateLimit('verify-mail',3,3600);
    if(!mailReady()) throw new DomainException('E-posta gönderimi henüz yapılandırılmamış. Site yöneticisine başvurun.');
    if(!sendAccountMail($u,'verify')) throw new DomainException('E-posta gönderimi kabul edilmedi. Lütfen site yöneticisine başvurun.');flash('Doğrulama bağlantısı e-posta adresinize gönderildi.');go('account');
}
if($action==='account_export') {
    $data=exportAccount($u);header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="verilex-hesabim.json"');
    echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);exit;
}
if($action==='account_delete') { deleteAccount($u,$_POST);flash('Hesabınız ve ilişkili verileriniz silindi.');go('auth'); }
