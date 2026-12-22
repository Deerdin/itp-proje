<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') {http_response_code(404);exit;}
require __DIR__.'/../app/Analyzer.php';require __DIR__.'/../app/ExpertEvaluation.php';
try {
    if(count($argv)!==3) throw new DomainException('Kullanım: php bin/prepare-expert-review.php etiketlenmemis-set.json hedef-klasor');
    $dataset=ExpertEvaluation::dataset($argv[1]);$out=rtrim($argv[2],'/');
    if(is_dir($out) && count(scandir($out))>2) throw new DomainException('Hedef klasör dolu. Mevcut uzman çalışmasının üzerine yazılmadı.');
    foreach(['uzman-A','uzman-B','yonetici'] as $dir) if(!is_dir($out.'/'.$dir) && !mkdir($out.'/'.$dir,0700,true)) throw new RuntimeException('Paket klasörü oluşturulamadı.');
    $plain=['metadata'=>array_merge($dataset['metadata'],['label_origin'=>'awaiting independent human reviewers','expert_verified'=>false,'criteria'=>array_map(fn($c)=>array_intersect_key($c,array_flip(['title','basis','weight','kind'])),Analyzer::criteria())]),'cases'=>array_map(fn($c)=>array_intersect_key($c,array_flip(['id','sector','title','text'])),$dataset['cases'])];
    $json=json_encode($plain,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;file_put_contents($out.'/yonetici/cases.json',$json);
    $titles=array_map(fn($c)=>$c['title'],Analyzer::criteria());
    foreach(['A','B'] as $reviewer) {
        $ordered=$plain['cases'];usort($ordered,fn($a,$b)=>strcmp(hash('sha256',$reviewer.$a['id']),hash('sha256',$reviewer.$b['id'])));$rows=[];
        foreach($ordered as $case) foreach($titles as $key=>$title) $rows[]=[$case['id'],$case['sector'],$key,$title,$case['text'],'','','',''];
        ExpertEvaluation::writeCsv($out.'/uzman-'.$reviewer.'/degerlendirme.csv',['vaka_id','sektor','kriter','kriter_basligi','metin','etiket','gerekce','kanit','uzman_kodu'],$rows);
        copy(__DIR__.'/../belgeler/uzman-degerlendirme-yonergesi.md',$out.'/uzman-'.$reviewer.'/YONERGE.md');
    }
    $predictions=[];foreach($plain['cases'] as $case)$predictions[$case['id']]=array_map(fn($c)=>$c['status'],Analyzer::run($case['text'])['criteria']);
    $snapshot=['analyzer_version'=>Analyzer::VERSION,'analyzer_sha256'=>hash_file('sha256',__DIR__.'/../app/Analyzer.php'),'dataset_sha256'=>hash('sha256',$json),'created_at'=>date('c'),'predictions'=>$predictions];
    file_put_contents($out.'/yonetici/model-tahminleri.json',json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL);
    file_put_contents($out.'/yonetici/durum.json',json_encode(['status'=>'awaiting_independent_human_labels','cases'=>count($plain['cases']),'criteria_per_case'=>count($titles),'human_annotations_received'=>0,'model_accuracy'=>null,'inter_reviewer_kappa'=>null],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT).PHP_EOL);
    file_put_contents($out.'/OKU.md',"# Kör uzman değerlendirmesi\n\nHer uzmana yalnızca kendi uzman-A veya uzman-B klasörünü verin.\n`yonetici` klasörü model tahminlerini içerir; uzmanlara gösterilmemelidir.\nFormlardaki etiket, gerekce, kanit ve uzman_kodu alanları gerçek uzmanlarca doldurulmalıdır.\nBoş alanlar otomatik doldurulmamıştır. Bu paket bir doğruluk sonucu değildir.\n\nTamamlanan iki form için:\n\n```sh\nphp bin/compare-expert-reviews.php PAKET A.csv B.csv SONUC_KLASORU\n```\n\nUyuşmazlık varsa araç hakem formu oluşturur ve model doğruluk ölçümünü bekletir.\nHakem doldurduğunda son argüman olarak bu form eklenir.\n");
    echo count($plain['cases']).' vaka; uzman başına '.count($rows)." boş etiket satırı hazır. İnsan değerlendirmesi bekleniyor.\n";
} catch(Throwable $ex){fwrite(STDERR,$ex->getMessage().PHP_EOL);exit(1);}
