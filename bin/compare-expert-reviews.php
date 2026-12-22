<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') {http_response_code(404);exit;}
require __DIR__.'/../app/Analyzer.php';require __DIR__.'/../app/ExpertEvaluation.php';
try {
    if(count($argv)<5 || count($argv)>6) throw new DomainException('Kullanım: php bin/compare-expert-reviews.php paket-klasoru A.csv B.csv sonuc-klasoru [hakem.csv]');
    $kit=rtrim($argv[1],'/');$dataset=ExpertEvaluation::dataset($kit.'/yonetici/cases.json');
    $snapshot=json_decode(file_get_contents($kit.'/yonetici/model-tahminleri.json'),true,512,JSON_THROW_ON_ERROR);
    if(!hash_equals($snapshot['dataset_sha256']??'',hash_file('sha256',$kit.'/yonetici/cases.json'))) throw new DomainException('Vaka seti, model tahminleri dondurulduktan sonra değiştirilmiş.');
    $a=ExpertEvaluation::review($argv[2],$dataset);$b=ExpertEvaluation::review($argv[3],$dataset);
    if($a['expert_code']===$b['expert_code']) throw new DomainException('İki bağımsız form farklı uzman kodları içermelidir.');
    $criteria=$dataset['metadata']['criteria']??Analyzer::criteria();
    $cases=array_column($dataset['cases'],null,'id');$conflicts=[];$resolved=[];$pairs=[];$byCriterion=[];
    foreach($a['labels'] as $key=>$left) {
        $right=$b['labels'][$key];$pair=[$left['etiket'],$right['etiket']];$pairs[]=$pair;$byCriterion[$left['kriter']][]=$pair;
        if($pair[0]===$pair[1])$resolved[$key]=$left;
        else $conflicts[$key]=[$left,$right];
    }
    if(isset($argv[5])) {
        $seen=[];
        foreach(ExpertEvaluation::readCsv($argv[5]) as $row) {
            $key=ExpertEvaluation::key($row['vaka_id']??'',$row['kriter']??'');
            if(!isset($conflicts[$key]) || isset($seen[$key])) throw new DomainException('Hakem formunda bilinmeyen veya yinelenen uyuşmazlık.');
            ExpertEvaluation::label($row,$cases[$row['vaka_id']]);
            if(in_array(trim($row['uzman_kodu']),[$a['expert_code'],$b['expert_code']],true)) throw new DomainException('Hakem için üçüncü bir uzman kodu kullanın.');
            $seen[$key]=true;$resolved[$key]=$row;
        }
        if(count($seen)!==count($conflicts)) throw new DomainException('Hakem formu tüm uyuşmazlıkları çözmelidir.');
    }
    $out=rtrim($argv[4],'/');if(!is_dir($out)&&!mkdir($out,0700,true))throw new RuntimeException('Sonuç klasörü oluşturulamadı.');
    $report=['status'=>count($resolved)===count($a['labels'])?'complete':'awaiting_adjudication','dataset_kind'=>$dataset['metadata']['kind']??'unspecified','reviewer_codes'=>[$a['expert_code'],$b['expert_code']],
        'notice'=>'Araç form biçimini doğrular; kişilerin uzmanlığını veya etiketlerin gerçekten bağımsız üretildiğini doğrulayamaz.','reviewer_agreement'=>ExpertEvaluation::agreement($pairs),'conflicts'=>count($conflicts),'criteria_agreement'=>array_map(fn($p)=>ExpertEvaluation::agreement($p),$byCriterion),'model_metrics'=>null];
    if($report['status']==='awaiting_adjudication') {
        $rows=[];foreach($conflicts as [$left,$right])$rows[]=[$left['vaka_id'],$left['kriter'],$left['metin'],$left['etiket'],$left['gerekce'],$right['etiket'],$right['gerekce'],'','','',''];
        if(!is_file($out.'/hakem-formu.csv')) ExpertEvaluation::writeCsv($out.'/hakem-formu.csv',['vaka_id','kriter','metin','uzman_A_etiket','uzman_A_gerekce','uzman_B_etiket','uzman_B_gerekce','etiket','gerekce','kanit','uzman_kodu'],$rows);
    } else {
        $all=[];$core=[];$support=[];$bySector=[];$byMetricCriterion=[];$consensus=$dataset;
        foreach($resolved as $key=>$row) {
            $actual=$snapshot['predictions'][$row['vaka_id']][$row['kriter']]??null;
            if(!in_array($actual,ExpertEvaluation::LABELS,true))throw new DomainException('Dondurulmuş tahmin eksik/geçersiz.');
            $p=[$row['etiket'],$actual];$all[]=$p;$byMetricCriterion[$row['kriter']][]=$p;$bySector[$cases[$row['vaka_id']]['sector']][]=$p;
            if($criteria[$row['kriter']]['weight'])$core[]=$p;else$support[]=$p;
        }
        $report['model_metrics']=['frozen_analyzer_version'=>$snapshot['analyzer_version'],'frozen_analyzer_sha256'=>$snapshot['analyzer_sha256'],'all'=>ExpertEvaluation::metrics($all),'core'=>ExpertEvaluation::metrics($core),'supporting'=>ExpertEvaluation::metrics($support),'criteria'=>array_map(fn($p)=>ExpertEvaluation::metrics($p),$byMetricCriterion),'sectors'=>array_map(fn($p)=>ExpertEvaluation::metrics($p),$bySector)];
        foreach($consensus['cases'] as &$case) {foreach(array_keys($criteria) as $criterion)$case['expected'][$criterion]=$resolved[ExpertEvaluation::key($case['id'],$criterion)]['etiket'];}unset($case);
        $consensus['metadata']['label_origin']='operator-supplied reviewer agreement with adjudication where needed';$consensus['metadata']['expert_verified']=false;
        file_put_contents($out.'/uzlasilmis-etiketler.json',json_encode($consensus,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL);
    }
    file_put_contents($out.'/degerlendirme-sonucu.json',json_encode($report,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL);
    echo $report['status']==='complete'?"Formlar tamamlandı; dondurulmuş model tahminleriyle ölçüm hazır.\n":"Uyuşmazlık var; hakem formu hazırlanıp model başarı ölçümü bekletildi.\n";
    if($report['status']!=='complete')exit(2);
} catch(Throwable $ex){fwrite(STDERR,$ex->getMessage().PHP_EOL);exit(1);}
