<?php
declare(strict_types=1);
final class DocumentImport
{
    public const MAX_FILE = 5242880;
    public const MAX_TEXT = 100000;
    public static function read(string $path,string $filename): array {
        if(!is_file($path) || filesize($path)>self::MAX_FILE) throw new DomainException('Dosya en fazla 5 MB olabilir.');
        $extension=strtolower(pathinfo($filename,PATHINFO_EXTENSION));
        if($extension==='txt') {
            $text=file_get_contents($path);
            if(str_starts_with($text,"\xFF\xFE") && (strlen($text)%2!==0 || !mb_check_encoding(substr($text,2),'UTF-16LE'))) throw new DomainException('Metin dosyasının UTF-16 kodlaması geçersiz.');
            if(str_starts_with($text,"\xFE\xFF") && (strlen($text)%2!==0 || !mb_check_encoding(substr($text,2),'UTF-16BE'))) throw new DomainException('Metin dosyasının UTF-16 kodlaması geçersiz.');
            if(str_starts_with($text,"\xFF\xFE")) $text=mb_convert_encoding(substr($text,2),'UTF-8','UTF-16LE');
            elseif(str_starts_with($text,"\xFE\xFF")) $text=mb_convert_encoding(substr($text,2),'UTF-8','UTF-16BE');
            else $text=preg_replace('/^\xEF\xBB\xBF/','',$text);
            if(!mb_check_encoding($text,'UTF-8') || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/',$text)) throw new DomainException('Metin dosyası UTF-8 veya UTF-16 kodlamasında olmalıdır.');
            return self::result($text,$filename,[]);
        }
        if($extension!=='docx') throw new DomainException('Bir .txt veya .docx dosyası seçin. PDF dosyalarını belge alanından açabilirsiniz.');
        if(!class_exists('ZipArchive') || !class_exists('DOMDocument')) throw new DomainException('Word okuma bu sunucuda etkin değil. Metni kopyalayıp yapıştırabilirsiniz.');
        $zip=new ZipArchive();
        if($zip->open($path,ZipArchive::RDONLY)!==true) throw new DomainException('Word dosyası okunamadı. Geçerli bir .docx dosyası seçin.');
        try {
            if($zip->numFiles>2000 || $zip->locateName('[Content_Types].xml')===false) throw new DomainException('Word dosyasının yapısı desteklenmiyor.');
            $total=0;
            for($i=0;$i<$zip->numFiles;$i++) {
                $stat=$zip->statIndex($i);$total+=(int)($stat['size']??0);
                if($total>31457280 || !empty($stat['encryption_method']) || preg_match('~(?:^|/)vbaProject\.bin$~i',$stat['name'])) throw new DomainException('Şifreli, makrolu veya açıldığında çok büyüyen Word dosyaları desteklenmiyor.');
            }
            $stat=$zip->statName('word/document.xml');
            if(!$stat || (int)$stat['size']>2097152) throw new DomainException('Word belgesinin metin yapısı çok büyük veya eksik.');
            $stream=$zip->getStream('word/document.xml');
            if(!$stream) throw new DomainException('Word belgesinin metni okunamadı.');
            try {$xml=stream_get_contents($stream,2097153);} finally {fclose($stream);}
            if(strlen($xml)>2097152 || str_contains($xml,"\0") || !mb_check_encoding($xml,'UTF-8') || preg_match('/<!DOCTYPE|<!ENTITY/i',$xml)) throw new DomainException('Bu Word belgesinin XML yapısı güvenli biçimde okunamıyor.');
            $previous=libxml_use_internal_errors(true);
            try {
                $doc=new DOMDocument();$doc->resolveExternals=false;$doc->substituteEntities=false;
                if(!$doc->loadXML($xml,LIBXML_NONET|LIBXML_COMPACT)) throw new DomainException('Word dosyasının metin yapısı bozuk.');
            } finally {libxml_clear_errors();libxml_use_internal_errors($previous);}
            $namespace=$doc->documentElement->namespaceURI;
            if(!in_array($namespace,['http://schemas.openxmlformats.org/wordprocessingml/2006/main','http://purl.oclc.org/ooxml/wordprocessingml/main'],true)) throw new DomainException('Desteklenmeyen Word belge yapısı.');
            $xpath=new DOMXPath($doc);$xpath->registerNamespace('w',$namespace);$text='';
            foreach($xpath->query('//w:body//w:p[not(ancestor::w:txbxContent)]') as $paragraph) {
                foreach($xpath->query('.//w:t[not(ancestor::w:txbxContent)]|.//w:tab[not(ancestor::w:txbxContent)]|.//w:br[not(ancestor::w:txbxContent)]|.//w:cr[not(ancestor::w:txbxContent)]',$paragraph) as $node) {
                    $text.=$node->localName==='t'?$node->textContent:($node->localName==='tab'?"\t":"\n");
                    if(mb_strlen($text)>self::MAX_TEXT) throw new DomainException('Çıkarılan metin 100.000 karakteri aşıyor. Belgeyi bölerek yükleyin.');
                }
                $text.="\n";
            }
            $warnings=['Word belgesinin ana metni alındı. Üstbilgi, altbilgi, yorumlar, resimler ve metin kutularının içeriği aktarılmayabilir; analizden önce metni kontrol edin.'];
            if($xpath->query('//w:ins|//w:del')->length) $warnings[]='Belgede değişiklik izleri var. Eklenen metin dahil edildi; silinen metin dahil edilmedi.';
            return self::result($text,$filename,$warnings);
        } finally {$zip->close();}
    }
    private static function result(string $text,string $name,array $warnings): array {
        $text=trim(str_replace(["\r\n","\r"],"\n",$text));
        if($text==='') throw new DomainException('Belgede okunabilir metin bulunamadı.');
        if(mb_strlen($text)>self::MAX_TEXT) throw new DomainException('Çıkarılan metin 100.000 karakteri aşıyor. Belgeyi bölerek yükleyin.');
        return ['title'=>mb_substr(pathinfo(basename($name),PATHINFO_FILENAME),0,150),'content'=>$text,'characters'=>mb_strlen($text),'warnings'=>$warnings];
    }
}
