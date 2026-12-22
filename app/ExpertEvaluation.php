<?php
declare(strict_types=1);
/** Offline review-kit utilities. Labels are supplied by humans, never inferred here. */
final class ExpertEvaluation
{
    public const LABELS=['found','partial','missing'];
    public static function dataset(string $path): array {
        $data=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);$seen=[];
        if(!is_array($data['cases']??null) || !$data['cases']) throw new DomainException('Boş veya geçersiz değerlendirme seti.');
        foreach($data['cases'] as $case) {
            if(!is_string($case['id']??null) || !preg_match('/^[A-Za-z0-9_-]{3,50}$/D',$case['id']) || isset($seen[$case['id']]) || !is_string($case['text']??null) || trim($case['text'])==='' || mb_strlen($case['text'])>50000) throw new DomainException('Geçersiz veya yinelenen vaka.');
            $seen[$case['id']]=true;
        }
        return $data;
    }
    public static function writeCsv(string $path,array $headers,array $rows): void {
        $f=fopen($path,'wb');if(!$f) throw new RuntimeException('Form yazılamadı.');fwrite($f,"\xEF\xBB\xBF");
        try {fputcsv($f,$headers,';','"','');foreach($rows as $row) fputcsv($f,array_map(fn($x)=>preg_match('/^[=+@\-\t\r]/u',(string)$x)?"'".$x:(string)$x,$row),';','"','');} finally {fclose($f);}
    }
    public static function readCsv(string $path): array {
        $f=fopen($path,'rb');if(!$f) throw new DomainException('Uzman formu okunamadı.');
        try {
            $header=fgetcsv($f,0,';','"','');if(!$header) throw new DomainException('Form başlığı eksik.');$header[0]=preg_replace('/^\xEF\xBB\xBF/','',$header[0]);
            if(count(array_unique($header))!==count($header)) throw new DomainException('Yinelenen sütun başlığı.');$rows=[];
            while(($row=fgetcsv($f,0,';','"',''))!==false) {if($row===[null])continue;if(count($row)!==count($header)) throw new DomainException('CSV sütun sayısı değişmiş.');$rows[]=array_combine($header,$row);}
            return $rows;
        } finally {fclose($f);}
    }
    public static function key(string $id,string $criterion): string {return $id.'|'.$criterion;}
    private static function normalize(string $text): string {return trim(preg_replace('/\s+/u',' ',$text));}
    public static function label(array $row,array $case): void {
        if(!in_array($row['etiket']??'',self::LABELS,true)) throw new DomainException('Eksik/geçersiz etiket: '.$case['id']);
        if(mb_strlen(trim($row['gerekce']??''))<10 || mb_strlen($row['gerekce'])>2000) throw new DomainException('Her etikette 10–2.000 karakter gerekçe gerekir: '.$case['id']);
        $evidence=trim($row['kanit']??'');
        if($row['etiket']!=='missing' && $evidence==='') throw new DomainException('Bulgu/kısmi bulgu için metinden kanıt gerekir: '.$case['id']);
        if($evidence!=='' && mb_strpos(self::normalize($case['text']),self::normalize($evidence))===false) throw new DomainException('Kanıt vaka metninde aynen bulunmuyor: '.$case['id']);
        if(!preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{1,39}$/D',trim($row['uzman_kodu']??''))) throw new DomainException('Uzman kodu eksik/geçersiz: '.$case['id']);
    }
    public static function review(string $path,array $dataset): array {
        $cases=array_column($dataset['cases'],null,'id');$labels=[];$codes=[];$criteria=$dataset['metadata']['criteria']??Analyzer::criteria();
        foreach(self::readCsv($path) as $row) {
            $id=$row['vaka_id']??'';$criterion=$row['kriter']??'';
            if(!isset($cases[$id]) || !isset($criteria[$criterion])) throw new DomainException('Bilinmeyen vaka/kriter.');
            $key=self::key($id,$criterion);if(isset($labels[$key])) throw new DomainException('Yinelenen vaka-kriter satırı: '.$key);
            if(self::normalize($row['metin']??'')!==self::normalize($cases[$id]['text'])) throw new DomainException('Formdaki vaka metni değiştirilmiş: '.$id);
            self::label($row,$cases[$id]);$labels[$key]=$row;$codes[trim($row['uzman_kodu'])]=true;
        }
        if(count($labels)!==count($cases)*count($criteria)) throw new DomainException('Formda eksik kriter satırları var.');
        if(count($codes)!==1) throw new DomainException('Bir form tek bir uzman kodu içermelidir.');
        return ['expert_code'=>array_key_first($codes),'labels'=>$labels];
    }
    public static function agreement(array $pairs): array {
        $n=count($pairs);$a=$b=[];$same=0;
        foreach($pairs as [$x,$y]) {$same+=(int)($x===$y);$a[$x]=($a[$x]??0)+1;$b[$y]=($b[$y]??0)+1;}
        $expected=0.0;foreach(self::LABELS as $label)$expected+=(($a[$label]??0)/max(1,$n))*(($b[$label]??0)/max(1,$n));$observed=$n?$same/$n:0;
        return ['labels'=>$n,'agreed'=>$same,'agreement'=>$n?round($observed,4):null,'cohens_kappa'=>$n&&abs(1-$expected)>1e-12?round(($observed-$expected)/(1-$expected),4):null];
    }
    public static function metrics(array $pairs): array {
        $matrix=[];$classes=[];$correct=0;$macro=0;$supported=0;
        foreach($pairs as [$expected,$actual]) {$matrix[$expected][$actual]=($matrix[$expected][$actual]??0)+1;$correct+=(int)($expected===$actual);}
        foreach(self::LABELS as $label) {
            $tp=$matrix[$label][$label]??0;$fp=$fn=0;$support=array_sum($matrix[$label]??[]);
            foreach(self::LABELS as $other)if($other!==$label){$fp+=$matrix[$other][$label]??0;$fn+=$matrix[$label][$other]??0;}
            $p=$tp+$fp?$tp/($tp+$fp):0;$r=$tp+$fn?$tp/($tp+$fn):0;$f=$p+$r?2*$p*$r/($p+$r):0;
            $classes[$label]=['precision'=>round($p,4),'recall'=>round($r,4),'f1'=>round($f,4),'support'=>$support];if($support){$macro+=$f;$supported++;}
        }
        return ['labels'=>count($pairs),'correct'=>$correct,'agreement'=>$pairs?round($correct/count($pairs),4):null,'macro_f1_supported_classes'=>$supported?round($macro/$supported,4):null,'classes'=>$classes,'confusion'=>$matrix];
    }
}
