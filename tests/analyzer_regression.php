<?php
declare(strict_types=1);
require __DIR__.'/../app/Analyzer.php';
$cases=json_decode(file_get_contents(__DIR__.'/fixtures/analyzer-cases.json'),true,512,JSON_THROW_ON_ERROR);
$failures=[];$checks=0;
foreach($cases as $case) {
    $result=Analyzer::run($case['text']);$c=$result['criteria'][$case['criterion']];
    if($c['status']!==$case['expected']) $failures[]=$case['id'].': expected '.$case['expected'].', got '.$c['status'];$checks++;
    if(isset($case['sentences'])) {if($result['metrics']['sentences']!==$case['sentences']) $failures[]=$case['id'].': sentence boundary';$checks++;}
    if(isset($case['issues'])) {if(!$c['issues']) $failures[]=$case['id'].': missing contradiction warning';$checks++;}
}
$upper=Analyzer::run('Veriler iş ortaklarına aktarılır. Sipariş amacıyla bilgi işlenir.');
$lower=Analyzer::run('Veriler iş ortaklarına aktarılır. sipariş amacıyla bilgi işlenir.');
if($upper['score']!==$lower['score']) $failures[]='Sentence capitalization changes score';$checks++;
if($failures) {fwrite(STDERR,implode(PHP_EOL,$failures).PHP_EOL);exit(1);}
echo "$checks analiz regresyon kontrolü başarılı (".count($cases)." sentetik vaka).\n";
echo "Bu sonuç bağımsız uzman etiketli doğruluk ölçümü değildir.\n";
