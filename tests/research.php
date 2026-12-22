<?php
declare(strict_types=1);
require __DIR__ . '/../app/ResearchDataset.php';

$checks = 0;
function checkResearch(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) {
        throw new RuntimeException($label);
    }
    $checks++;
    echo 'PASS: ' . $label . PHP_EOL;
}

$empty = ResearchDataset::cohensKappa([]);
checkResearch($empty['n'] === 0 && $empty['kappa'] === 0.0, 'Boş eşleştirmede Kappa 0 döner');

$perfect = ResearchDataset::cohensKappa([
    ['a' => 'sufficient', 'b' => 'sufficient'],
    ['a' => 'insufficient', 'b' => 'insufficient'],
    ['a' => 'uncertain', 'b' => 'uncertain'],
]);
checkResearch($perfect['kappa'] === 1.0 && $perfect['po'] === 1.0, 'Tam uzlaşmada Kappa 1.0 döner');

$partial = ResearchDataset::cohensKappa([
    ['a' => 'sufficient', 'b' => 'sufficient'],
    ['a' => 'sufficient', 'b' => 'sufficient'],
    ['a' => 'insufficient', 'b' => 'insufficient'],
    ['a' => 'sufficient', 'b' => 'insufficient'],
]);
checkResearch($partial['n'] === 4 && $partial['agreed'] === 3 && $partial['po'] === 0.75 && $partial['kappa'] > 0.4 && $partial['kappa'] < 0.6, 'Kısmi uzlaşmada Cohen\'s Kappa doğru hesaplanır');

echo PHP_EOL . $checks . ' araştırma ve Kappa kontrolü başarılı.' . PHP_EOL;
