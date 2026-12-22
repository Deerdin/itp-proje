<?php
declare(strict_types=1);
$temp=tempnam(sys_get_temp_dir(),'verilex-sec-');$outbox=tempnam(sys_get_temp_dir(),'verilex-mail-');
putenv('KVKK_TEST_DB='.$temp);putenv('MAIL_TEST_OUTBOX='.$outbox);putenv('MAIL_ENABLED=1');putenv('MAIL_FROM=sender@example.test');
if(getenv('DB_DRIVER')==='mysql' && !str_starts_with(getenv('DB_NAME')?:'','verilex_test_')) {fwrite(STDERR,"MySQL tests require a disposable verilex_test_* database.\n");exit(1);}
require __DIR__.'/../app/bootstrap.php';
$checks=0;
function check(bool $value,string $label): void {global $checks;if(!$value) throw new RuntimeException($label);$checks++;echo 'PASS: '.$label.PHP_EOL;}
function rejected(callable $fn,string $label): void {try {$fn();}catch(DomainException $e){check(true,$label);return;}check(false,$label);}
function latestToken(string $outbox): string {$rows=file($outbox,FILE_IGNORE_NEW_LINES);$row=json_decode(end($rows),true);preg_match('/token=([a-f0-9]{64})/',$row['body'],$match);return $match[1];}
try {
    // Simulate an older database containing real rows before the additive migration.
    Database::migrate();query('DELETE FROM schema_migrations');
    foreach(['review_notifications','review_dispatch_lock','account_security','account_tokens','review_requests','review_history','audit_events'] as $table) db()->exec('DROP TABLE '.$table);
    foreach([['Owner','owner@test.invalid','user'],['Expert','expert@test.invalid','expert'],['Other expert','other@test.invalid','expert'],['Admin','admin@test.invalid','admin']] as [$name,$email,$role])
        query('INSERT INTO users(name,email,password,role,created_at) VALUES(?,?,?,?,?)',[$name,$email,password_hash('TestOnly!2026',PASSWORD_DEFAULT),$role,date('c')]);
    Database::migrate();Database::migrate();
    check((int)query('SELECT COUNT(*) FROM users')->fetchColumn()===4,'Yükseltme mevcut hesapları korur ve tekrar çalışabilir');
    $owner=query('SELECT * FROM users WHERE id=1')->fetch();$expert=query('SELECT * FROM users WHERE id=2')->fetch();$other=query('SELECT * FROM users WHERE id=3')->fetch();$admin=query('SELECT * FROM users WHERE id=4')->fetch();
    $_SESSION=['user_id'=>1,'auth_version'=>0];
    check(user()['email']===$owner['email'],'Eski hesap güvenlik durumu güvenle oluşturulur');
    sendAccountMail($owner,'reset');$first=latestToken($outbox);
    check(accountToken($first,'reset')!==null && !accountToken($first,'verify'),'Bağlantılar amaçlarına bağlıdır');
    check(query('SELECT token_hash FROM account_tokens')->fetchColumn()!==$first,'Bağlantı yalnızca hash olarak saklanır');
    sendAccountMail($owner,'reset');$second=latestToken($outbox);
    check(!accountToken($first,'reset') && accountToken($second,'reset')!==null,'Yeni bağlantı eskisini geçersizleştirir');
    rejected(fn()=>consumeAccountToken($second,'reset','short'),'Kısa parola tokeni tüketmeden reddedilir');
    check(accountToken($second,'reset')!==null,'Geçersiz parola sonrası bağlantı hâlâ geçerli');
    consumeAccountToken($second,'reset','ChangedOnly!2026');
    check(password_verify('ChangedOnly!2026',query('SELECT password FROM users WHERE id=1')->fetchColumn()),'Parola sıfırlama yeni hash kaydeder');
    check(user()===null,'Parola sıfırlama mevcut oturumları düşürür');
    rejected(fn()=>consumeAccountToken($second,'reset','ChangedOnly!2026'),'Kullanılmış token tekrar çalışmaz');
    sendAccountMail($owner,'verify');$verify=latestToken($outbox);
    query('UPDATE account_tokens SET expires_at=?',[time()-1]);
    rejected(fn()=>consumeAccountToken($verify,'verify'),'Süresi dolan token reddedilir');
    sendAccountMail($owner,'verify');$verify=latestToken($outbox);consumeAccountToken($verify,'verify');
    check((bool)securityState(1)['verified_at'],'Adres doğrulama kaydedilir');
    $_SESSION=['user_id'=>1,'auth_version'=>(int)securityState(1)['session_version']];
    invalidateSessions(1,true);check(user()!==null,'Diğer oturumlar kapatılırken mevcut oturum korunur');
    $previous=(int)$_SESSION['auth_version'];invalidateSessions(1);$_SESSION['auth_version']=$previous;
    check(user()===null,'Eski oturum sürümüyle erişim reddedilir');
    rejected(fn()=>updateAccount($owner,['name'=>'Owner','email'=>'new@test.invalid','current_password'=>'wrong']),'E-posta değiştirmek mevcut parola gerektirir');
    updateAccount($owner,['name'=>'Updated Owner','email'=>'new@test.invalid','current_password'=>'ChangedOnly!2026']);
    check(!securityState(1)['verified_at'],'E-posta değişince doğrulama kaldırılır');
    check(query('SELECT email FROM users WHERE id=1')->fetchColumn()==='new@test.invalid','E-posta güncellenir');
    check(!accountToken($verify,'verify'),'Eski e-posta doğrulama bağlantısı çalışmaz');
    $owner=query('SELECT * FROM users WHERE id=1')->fetch();$sample=(require ROOT.'/app/samples.php')[0];$id=createAnalysis($owner,$sample);
    rejected(fn()=>requestReview($other,$id,true),'Sahibi olmayan uzman inceleme izni açamaz');
    check(findAnalysis($id,$admin)===null,'Yönetici rolü tek başına özel metni açamaz');
    requestReview($owner,$id,true);requestReview($owner,$id,true);claimReview($expert,$id);
    rejected(fn()=>claimReview($other,$id),'İkinci uzman atanmış görevi alamaz');
    check(findAnalysis($id,$other)===null,'Atanmamış uzman metni okuyamaz');
    rejected(fn()=>completeReview($expert,$id),'Eksik kriterlerle inceleme tamamlanamaz');
    foreach(array_keys(Analyzer::criteria()) as $key) saveReview($expert,$id,['criterion'=>$key,'verdict'=>'uncertain','note'=>'Metindeki dayanak bağımsız inceleme gerektiriyor.']);
    completeReview($expert,$id);check(query('SELECT status FROM review_requests WHERE analysis_id=?',[$id])->fetchColumn()==='completed','Sekiz kriter tamamlanınca iş akışı tamamlanır');
    requestReview($owner,$id,false);check(findAnalysis($id,$expert)===null,'Tamamlanan incelemede de izin geri alınabilir');
    check((int)query('SELECT COUNT(*) FROM review_history')->fetchColumn()===8,'Tüm uzman kararları tarihçeye eklenir');
    $_POST=['current_password'=>'ChangedOnly!2026'];$export=exportAccount($owner);
    check(count($export['analyses'])===1 && count($export['analyses'][0]['reviews'])===8,'Veri dışa aktarma sahibinin metin ve incelemelerini içerir');
    check(!isset($export['account']['password']) && !isset($export['account']['session_version']),'Dışa aktarma parola ve güvenlik sırlarını içermez');
    rejected(fn()=>deleteAccount($admin,['current_password'=>'TestOnly!2026','confirmation'=>'HESABIMI SİL']),'Son yönetici hesabı silinemez');
    rejected(fn()=>deleteAccount($owner,['current_password'=>'ChangedOnly!2026','confirmation'=>'delete']),'Hesap silme açık onay gerektirir');
    deleteAccount($owner,['current_password'=>'ChangedOnly!2026','confirmation'=>'HESABIMI SİL']);
    foreach(['documents','analyses','reviews','review_requests','review_history','account_tokens','account_security','document_versions','document_series'] as $table) check((int)query('SELECT COUNT(*) FROM '.$table)->fetchColumn()===0,'Hesap silme ilişkili verileri temizler: '.$table);
    $assigned=createAnalysis($other,$sample);requestReview($other,$assigned,true);claimReview($expert,$assigned);
    deleteAccount($expert,['current_password'=>'TestOnly!2026','confirmation'=>'HESABIMI SİL']);
    $request=query('SELECT * FROM review_requests WHERE analysis_id=?',[$assigned])->fetch();
    check($request['expert_id']===null && $request['status']==='pending' && findAnalysis($assigned,$other)!==null,'Uzman hesabı silinince başkasının belgesi korunur ve görev kuyruğa döner');
    check(!str_contains(safeErrorReason(new PDOException('password=secret')),'secret'),'Hata nedeni parola veya DSN sızdırmaz');
    $diff=paragraphDiff("aynı\naynı\neski","aynı\nyeni");check($diff===['removed'=>['aynı','eski'],'added'=>['yeni']],'Paragraf karşılaştırması tekrar sayısını korur');
    echo "\n$checks güvenlik kontrolü başarılı.\n";
} finally {@unlink($temp);@unlink($outbox);}
