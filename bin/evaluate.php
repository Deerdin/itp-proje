<?php
/** Offline criterion benchmark. Does not connect to the application database. */
declare(strict_types=1);
if(PHP_SAPI!=='cli') {http_response_code(404);exit;}
require __DIR__.'/../app/Analyzer.php';
if(empty($argv[1])) {fwrite(STDERR,"Kullanım: php bin/evaluate.php veri-seti.json [sonuc.json]\n");exit(1);}
try {
 $source=file_get_contents($argv[1]);if($source===false) throw new RuntimeException('Veri seti okunamadı.');
 $dataset=json_decode($source,true,512,JSON_THROW_ON_ERROR);
 if(!isset($dataset['metadata'],$dataset['cases']) || !is_array($dataset['cases']) || !$dataset['cases']) throw new RuntimeException('metadata ve cases içeren dolu bir veri seti gerekir.');
 $allowed=['found','partial','missing'];$matrix=[];$sectors=[];$ids=[];$failures=[];$comparisons=0;$correct=0;
 foreach($dataset['cases'] as $case) {
    if(!is_string($case['id']??null) || isset($ids[$case['id']]) || !is_string($case['text']??null) || mb_strlen($case['text'])>50000 || !is_array($case['expected']??null) || !$case['expected']) throw new RuntimeException('Yinelenen kimlik, geçersiz metin veya eksik etiket.');
    $ids[$case['id']]=true;$sector=is_string($case['sector']??null)?$case['sector']:'Diğer';$result=Analyzer::run($case['text']);
    foreach($case['expected'] as $key=>$expected) {
        if(!array_key_exists($key,Analyzer::criteria()) || !in_array($expected,$allowed,true)) throw new RuntimeException('Geçersiz kriter etiketi.');
        $actual=$result['criteria'][$key]['status'];$matrix[$key][$expected][$actual]=($matrix[$key][$expected][$actual]??0)+1;
        $comparisons++;$sectors[$sector]['labels']=($sectors[$sector]['labels']??0)+1;
        if($actual===$expected){$correct++;$sectors[$sector]['correct']=($sectors[$sector]['correct']??0)+1;}
        else $failures[]=['id'=>$case['id'],'criterion'=>$key,'expected'=>$expected,'actual'=>$actual];
    }
 }
 $metrics=[];
 foreach($matrix as $key=>$counts) {
    $classes=[];$sumF1=0;$supported=0;
    foreach($allowed as $class) {
        $tp=$counts[$class][$class]??0;$fp=0;$fn=0;$support=array_sum($counts[$class]??[]);
        foreach($allowed as $other) if($other!==$class){$fp+=$counts[$other][$class]??0;$fn+=$counts[$class][$other]??0;}
        $p=$tp+$fp?$tp/($tp+$fp):0;$r=$tp+$fn?$tp/($tp+$fn):0;$f=$p+$r?2*$p*$r/($p+$r):0;
        $classes[$class]=['precision'=>round($p,4),'recall'=>round($r,4),'f1'=>round($f,4),'support'=>$support];
        if($support){$sumF1+=$f;$supported++;}
    }
    $metrics[$key]=['classes'=>$classes,'macro_f1_supported_classes'=>round($sumF1/max(1,$supported),4),'confusion'=>$counts];
 }
 foreach($sectors as &$sector){$sector['correct']=$sector['correct']??0;$sector['agreement']=round($sector['correct']/$sector['labels'],4);}unset($sector);
 $report=['analyzer_version'=>Analyzer::VERSION,'dataset_kind'=>$dataset['metadata']['kind']??'unspecified','label_origin'=>$dataset['metadata']['label_origin']??'unspecified',
    'notice'=>'Bu ölçüm verilen etiketlerle uyuşmayı gösterir. Etiketlerin bağımsızlığı ve hukuki doğruluğu araç tarafından doğrulanmaz.',
    'cases'=>count($ids),'comparisons'=>$comparisons,'correct'=>$correct,'agreement'=>round($correct/$comparisons,4),'criteria'=>$metrics,'sectors'=>$sectors,'failures'=>$failures];
 $json=json_encode($report,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
 if(!empty($argv[2])) {if(file_put_contents($argv[2],$json)===false) throw new RuntimeException('Sonuç dosyası yazılamadı.');echo "Değerlendirme tamamlandı: ".count($ids)." metin, $comparisons etiket.\n";}
 else echo $json;
} catch(Throwable $ex){fwrite(STDERR,$ex->getMessage().PHP_EOL);exit(1);}
