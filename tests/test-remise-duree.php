<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Remises;

$cas = [
    '1 nuit : aucune remise' => [1, 0],
    '5 nuits : aucune remise' => [5, 0],
    '6 nuits : aucune remise' => [6, 0],
    '7 nuits : premier palier' => [7, 10],
    '8 nuits : premier palier' => [8, 10],
    '10 nuits : premier palier' => [10, 10],
    '13 nuits : premier palier' => [13, 10],
    '14 nuits : second palier' => [14, 15],
    '15 nuits : second palier' => [15, 15],
    '30 nuits : second palier' => [30, 15],
];

$reussis = 0;
foreach ($cas as $nom => [$nuits, $attendu]) {
    $obtenu = Remises::tauxLongueDuree($nuits);
    $ok = $obtenu === $attendu;
    echo ($ok ? 'OK' : 'ECHEC') . " - $nom ($obtenu % ; attendu $attendu %)\n";
    $reussis += (int) $ok;
}

$invalides = [0, -1];
foreach ($invalides as $nuits) {
    $ok = false;
    try {
        Remises::tauxLongueDuree($nuits);
    } catch (InvalidArgumentException $e) {
        $ok = true;
    }
    echo ($ok ? 'OK' : 'ECHEC') . " - Rejet $nuits nuit(s)\n";
    $reussis += (int) $ok;
}

$total = count($cas) + count($invalides);
echo "Résultat R8 : $reussis/$total tests réussis.\n";
exit($reussis === $total ? 0 : 1);
