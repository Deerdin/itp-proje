<?php
declare(strict_types=1);
// İletişim mesajları web kökünden erişilemeyen storage/ altında satır başına bir JSON olarak tutulur.
function contactTopics(): array { return ['Genel soru','Uzman incelemesi','Teknik sorun','Kişisel verilerim','Öneri ve geri bildirim']; }
function contactFile(): string { return getenv('CONTACT_STORE') ?: ROOT.'/storage/contact-messages.jsonl'; }
function contactEmail(): string {
    $value=getenv('CONTACT_EMAIL')?:'';
    return filter_var($value,FILTER_VALIDATE_EMAIL)?$value:'info@tabsoft.com.tr';
}
function contactInstagram(): string {
    $value=ltrim(trim(getenv('CONTACT_INSTAGRAM')?:''),'@');
    return preg_match('/^[A-Za-z0-9._]{1,30}$/D',$value)?$value:'tabsoftresmi';
}
function saveContactMessage(array $input): void {
    // Botlar gizli alanı doldurur; onlara hata göstermeden mesajı yok say.
    if(trim(inputString($input,'website'))!=='') return;
    $name=trim(inputString($input,'name'));$email=mb_strtolower(trim(inputString($input,'email')));
    $topic=inputString($input,'topic');$message=trim(inputString($input,'message'));
    if(mb_strlen($name)<2 || mb_strlen($name)>100) throw new DomainException('Adınız 2–100 karakter olmalıdır.');
    if(!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190) throw new DomainException('Geçerli bir e-posta adresi girin.');
    if(!in_array($topic,contactTopics(),true)) throw new DomainException('Geçerli bir konu seçin.');
    if(mb_strlen($message)<10 || mb_strlen($message)>3000) throw new DomainException('Mesajınız 10–3.000 karakter olmalıdır.');
    rateLimit('contact-network',30,3600);rateLimit('contact',5,3600);
    $line=json_encode(['created_at'=>date('c'),'name'=>$name,'email'=>$email,'topic'=>$topic,'message'=>$message],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)."\n";
    if(file_put_contents(contactFile(),$line,FILE_APPEND|LOCK_EX)===false) throw new DomainException('Mesajınız şu anda kaydedilemedi. Lütfen daha sonra tekrar deneyin.');
    // E-posta etkinse işletmeciye de haber ver; gönderilemese de mesaj kayıtlıdır.
    deliverMail(contactEmail(),'VeriLex iletişim: '.$topic,"Gönderen: ".$name." <".$email.">\n\n".$message);
}
function contactMessages(int $limit=100): array {
    if(!is_file(contactFile())) return [];
    $rows=array_map(fn($line)=>json_decode($line,true),file(contactFile(),FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES)?:[]);
    return array_slice(array_reverse(array_values(array_filter($rows,'is_array'))),0,$limit);
}
function pruneContactMessages(int $days=365): void {
    $handle=is_file(contactFile())?fopen(contactFile(),'r+'):false;
    if(!$handle) return;
    if(flock($handle,LOCK_EX)) {
        $keep='';
        while(($line=fgets($handle))!==false) { $row=json_decode($line,true);if(is_array($row) && strtotime((string)($row['created_at']??''))>=time()-$days*86400) $keep.=$line; }
        ftruncate($handle,0);rewind($handle);fwrite($handle,$keep);fflush($handle);flock($handle,LOCK_UN);
    }
    fclose($handle);
}
