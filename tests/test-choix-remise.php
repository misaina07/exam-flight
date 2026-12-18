<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Remises;

$cas = [
    'A : aucune remise' => [612000, 0, 0, 'aucune', 0, 0, 612000],
    'B : durée 10 %' => [1332000, 10, 0, 'longue durée', 10, 133200, 1198800],
    'C : durée 10 % plutôt que fidélité 8 %' => [1332000, 10, 8, 'longue durée', 10, 133200, 1198800],
    'D : fidélité 8 %' => [936000, 0, 8, 'fidélité', 8, 74880, 861120],
    'D2 : fidélité 5 %' => [936000, 0, 5, 'fidélité', 5, 46800, 889200],
    'E : aucune remise (fidélité non applicable)' => [1350000, 0, 0, 'aucune', 0, 0, 1350000],
    'F : durée 15 %' => [3700000, 15, 0, 'longue durée', 15, 555000, 3145000],
    'G : durée 10 %' => [2600000, 10, 0, 'longue durée', 10, 260000, 2340000],
    'H : aucune remise' => [1728000, 0, 0, 'aucune', 0, 0, 1728000],
    'Égalité positive : priorité longue durée' => [100000, 10, 10, 'longue durée', 10, 10000, 90000],
    'Fidélité plus forte (cas synthétique)' => [100000, 5, 8, 'fidélité', 8, 8000, 92000],
    'Arrondi 0,5 vers le haut' => [5, 10, 0, 'longue durée', 10, 1, 4],
    'Arrondi 0,4 vers le bas' => [4, 10, 0, 'longue durée', 10, 0, 4],
    'Arrondi 1,5 vers le haut' => [15, 10, 0, 'longue durée', 10, 2, 13],
    'Taux 100 % (borne de la méthode)' => [7, 100, 0, 'longue durée', 100, 7, 0],
    'Sous-total nul' => [0, 10, 0, 'longue durée', 10, 0, 0],
];
$reussis = 0;
foreach ($cas as $nom => [$sousTotal, $duree, $fidelite, $type, $taux, $montant, $net]) {
    $attendu = compact('type', 'taux', 'montant', 'net');
    $obtenu = Remises::choisir($sousTotal, $duree, $fidelite);
    $ok = $obtenu === $attendu;
    echo ($ok ? 'OK' : 'ECHEC') . " - $nom : " . json_encode($obtenu, JSON_UNESCAPED_UNICODE) . "\n";
    $reussis += (int) $ok;
}

$invalides = [
    'sous-total négatif' => [-1, 10, 0],
    'taux négatif' => [1000, -1, 0],
    'taux fidélité supérieur à 100' => [1000, 10, 101],
];
foreach ($invalides as $nom => $arguments) {
    $ok = false;
    try {
        Remises::choisir(...$arguments);
    } catch (InvalidArgumentException $e) {
        $ok = true;
    }
    echo ($ok ? 'OK' : 'ECHEC') . " - Rejet $nom\n";
    $reussis += (int) $ok;
}

$total = count($cas) + count($invalides);
echo "Résultat R10 : $reussis/$total tests réussis.\n";
exit($reussis === $total ? 0 : 1);
