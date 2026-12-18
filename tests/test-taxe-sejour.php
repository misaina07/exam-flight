<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\TaxeSejour;

$cas = [
    '1 adulte, 1 nuit' => [1, 1, 2000],
    '2 adultes, 3 nuits (A)' => [2, 3, 12000],
    '2 adultes, 6 nuits (H)' => [2, 6, 24000],
    '2 adultes, exactement 7 nuits (B/C)' => [2, 7, 28000],
    '2 adultes, 8 nuits : plafond' => [2, 8, 28000],
    '2 adultes, 14 nuits (F)' => [2, 14, 28000],
    '2 adultes, 10 nuits (G)' => [2, 10, 28000],
    '3 adultes, 5 nuits (D, enfant non imposé)' => [3, 5, 30000],
    '2 adultes, 5 nuits (D2/E)' => [2, 5, 20000],
    '6 adultes, 30 nuits : plafond par adulte' => [6, 30, 84000],
];
$reussis = 0;
foreach ($cas as $nom => [$adultes, $nuits, $attendu]) {
    $obtenu = TaxeSejour::calculer($adultes, $nuits);
    $ok = $obtenu === $attendu;
    echo ($ok ? 'OK' : 'ECHEC') . " - $nom : $obtenu Ar (attendu $attendu)\n";
    $reussis += (int) $ok;
}
$invalides = [[0, 2], [-1, 2], [2, 0], [2, -1]];
foreach ($invalides as [$adultes, $nuits]) {
    $ok = false;
    try {
        TaxeSejour::calculer($adultes, $nuits);
    } catch (InvalidArgumentException $e) {
        $ok = true;
    }
    echo ($ok ? 'OK' : 'ECHEC') . " - Rejet ($adultes adulte(s), $nuits nuit(s))\n";
    $reussis += (int) $ok;
}
$total = count($cas) + count($invalides);
echo "Résultat R11 : $reussis/$total tests réussis.\n";
exit($reussis === $total ? 0 : 1);
