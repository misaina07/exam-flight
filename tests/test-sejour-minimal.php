<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\SejourMinimal;

// Les dates du départ ne comptent pas comme nuits.
$cas = [
    'Sujet : Noël 3 nuits, refus' => ['2027-12-24', '2027-12-27', 5, false],
    'Sujet : passage en haute saison 2 nuits, refus' => ['2027-07-14', '2027-07-16', 3, false],
    'Sujet : décembre avant Noël 3 nuits, accepté' => ['2027-12-20', '2027-12-23', 3, true],
    'Basse saison 1 nuit' => ['2027-02-04', '2027-02-05', 1, true],
    'Moyenne saison 1 nuit' => ['2027-05-04', '2027-05-05', 1, true],
    'Départ premier jour de haute saison' => ['2027-07-14', '2027-07-15', 1, true],
    'Haute saison exactement 3 nuits' => ['2027-07-15', '2027-07-18', 3, true],
    'Haute saison seulement 2 nuits' => ['2027-07-15', '2027-07-17', 3, false],
    'Dernière nuit de haute saison septembre' => ['2027-09-15', '2027-09-16', 3, false],
    'Première nuit moyenne saison septembre' => ['2027-09-16', '2027-09-17', 1, true],
    'Départ le 24 décembre sans nuit de fête' => ['2027-12-21', '2027-12-24', 3, true],
    'Une nuit du 24 décembre impose 5 nuits' => ['2027-12-23', '2027-12-25', 5, false],
    'Fêtes exactement 5 nuits' => ['2027-12-24', '2027-12-29', 5, true],
    'Fêtes traversant le Nouvel An' => ['2027-12-28', '2028-01-03', 5, true],
    'Fêtes 4 nuits fin décembre' => ['2027-12-28', '2028-01-01', 5, false],
    'Le 1er janvier est inclus dans les fêtes' => ['2028-01-01', '2028-01-02', 5, false],
    'Le 2 janvier : minimum haute saison normal' => ['2028-01-02', '2028-01-05', 3, true],
    'Départ le 6 janvier : dernière nuit haute' => ['2028-01-05', '2028-01-06', 3, false],
    'Le 6 janvier : basse saison' => ['2028-01-06', '2028-01-07', 1, true],
    'Une période mixte prend le minimum le plus fort' => ['2027-12-14', '2027-12-26', 5, true],
];
$reussis = 0;
foreach ($cas as $nom => [$arrivee, $depart, $attendu, $valide]) {
    $minimum = SejourMinimal::minimum($arrivee, $depart);
    $erreurs = SejourMinimal::valider($arrivee, $depart);
    $attenduErreurs = $valide ? [] : ["Le séjour doit comprendre au moins $attendu nuits pour les dates demandées."];
    $ok = $minimum === $attendu && $erreurs === $attenduErreurs;
    echo ($ok ? 'OK' : 'ECHEC') . " - $nom (minimum : $minimum ; attendu : $attendu)\n";
    $reussis += (int) $ok;
}

$invalides = [
    'date impossible' => ['2027-02-30', '2027-03-05'],
    'départ égal' => ['2027-02-10', '2027-02-10'],
    'départ antérieur' => ['2027-02-10', '2027-02-09'],
];
foreach ($invalides as $nom => [$arrivee, $depart]) {
    $ok = false;
    try {
        SejourMinimal::minimum($arrivee, $depart);
    } catch (InvalidArgumentException $e) {
        $ok = true;
    }
    echo ($ok ? 'OK' : 'ECHEC') . " - Rejet $nom\n";
    $reussis += (int) $ok;
}

$total = count($cas) + count($invalides);
echo "Résultat R7 : $reussis/$total tests réussis.\n";
exit($reussis === $total ? 0 : 1);
