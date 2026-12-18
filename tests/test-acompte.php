<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Acompte;

$cas = [
    'A' => [612000, '2027-02-04', '2026-12-18', 184000],
    'B/C' => [1198800, '2027-02-08', '2026-12-18', 360000],
    'D' => [861120, '2027-02-08', '2026-12-18', 259000],
    'D2' => [889200, '2027-02-08', '2026-12-18', 267000],
    'E' => [1350000, '2027-07-13', '2026-12-18', 405000],
    'F' => [3145000, '2027-03-01', '2026-12-18', 944000],
    'G : arrivée dans 3 jours, net entier' => [2340000, '2027-03-01', '2027-02-26', 2340000],
    'H' => [1728000, '2027-12-28', '2026-12-18', 519000],
    'Exactement 7 jours : 30 %' => [10000, '2027-02-08', '2027-02-01', 3000],
    '6 jours : net entier' => [10000, '2027-02-07', '2027-02-01', 10000],
    'Même jour : net entier' => [9999, '2027-02-01', '2027-02-01', 9999],
    'Arrondi millier supérieur' => [10001, '2027-02-08', '2027-02-01', 4000],
    '30 % valent 999,9 Ar : 1000 Ar' => [3333, '2027-02-08', '2027-02-01', 1000],
    '30 % valent 1000,2 Ar : 2000 Ar' => [3334, '2027-02-08', '2027-02-01', 2000],
    'Net inférieur à 1000 Ar : plafond' => [999, '2027-02-08', '2027-02-01', 999],
    'Net de 1 Ar : plafond' => [1, '2027-02-08', '2027-02-01', 1],
    'Net nul' => [0, '2027-02-08', '2027-02-01', 0],
    'Passage d’année à 7 jours' => [10000, '2028-01-04', '2027-12-28', 3000],
];
$reussis = 0;
foreach ($cas as $nom => [$net, $arrivee, $jour, $attendu]) {
    $obtenu = Acompte::calculer($net, $arrivee, $jour);
    $ok = $obtenu === $attendu;
    echo ($ok ? 'OK' : 'ECHEC') . " - $nom : $obtenu Ar (attendu $attendu)\n";
    $reussis += (int) $ok;
}
$invalides = [
    'montant négatif' => [-1, '2027-02-08', '2027-02-01'],
    'arrivée passée' => [10000, '2027-02-01', '2027-02-02'],
    'arrivée impossible' => [10000, '2027-02-30', '2027-02-01'],
    'jour simulé impossible' => [10000, '2027-03-01', '2027-02-30'],
];
foreach ($invalides as $nom => $arguments) {
    $ok = false;
    try {
        Acompte::calculer(...$arguments);
    } catch (InvalidArgumentException $e) {
        $ok = true;
    }
    echo ($ok ? 'OK' : 'ECHEC') . " - Rejet $nom\n";
    $reussis += (int) $ok;
}
$total = count($cas) + count($invalides);
echo "Résultat R12 : $reussis/$total tests réussis.\n";
exit($reussis === $total ? 0 : 1);
