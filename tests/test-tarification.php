<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Tarification;

$cas = [
    'Vanille jeudi basse saison (sujet)' => [180000, '2027-02-04', 180000],
    'Vanille vendredi basse saison (sujet)' => [180000, '2027-02-05', 216000],
    'Vanille vendredi haute saison (sujet)' => [180000, '2027-07-16', 324000],
    'Vanille samedi basse saison' => [180000, '2027-02-06', 216000],
    'Vanille dimanche basse saison' => [180000, '2027-02-07', 180000],
    'Vanille mardi moyenne saison' => [180000, '2027-05-04', 216000],
    'Vanille samedi moyenne saison' => [180000, '2027-05-01', 259200],
    'Vanille dimanche moyenne saison' => [180000, '2027-05-02', 216000],
    'Vanille jeudi haute saison' => [180000, '2027-07-15', 270000],
    'Vanille samedi haute saison' => [180000, '2027-07-17', 324000],
    'Vanille dimanche haute saison' => [180000, '2027-07-18', 270000],
    'Ylang veille de la haute saison' => [120000, '2027-07-14', 144000],
    'Baobab vendredi du nouvel an' => [250000, '2027-01-01', 450000],
    'Baobab premier jour de basse saison de janvier' => [250000, '2027-01-06', 250000],
    'Arrondi demi-ariary vers le haut' => [5, '2027-07-15', 8],
    'Arrondi vers le bas après multiplication' => [3, '2027-07-16', 5],
    'Arrondi unique moyenne saison et week-end' => [2, '2027-05-01', 3],
];
$reussis = 0;
foreach ($cas as $nom => [$base, $nuit, $attendu]) {
    $obtenu = Tarification::prixNuit($base, $nuit);
    $ok = $obtenu === $attendu;
    echo ($ok ? 'OK' : 'ECHEC') . " - $nom : $obtenu Ar (attendu $attendu)\n";
    $reussis += (int) $ok;
}

$invalides = [
    'base nulle' => [0, '2027-02-04'],
    'base négative' => [-1, '2027-02-04'],
    'date invalide' => [180000, '2027-02-30'],
];
foreach ($invalides as $nom => [$base, $nuit]) {
    $ok = false;
    try {
        Tarification::prixNuit($base, $nuit);
    } catch (InvalidArgumentException $e) {
        $ok = true;
    }
    echo ($ok ? 'OK' : 'ECHEC') . " - Rejet $nom\n";
    $reussis += (int) $ok;
}

$total = count($cas) + count($invalides);
echo "Résultat R6 : $reussis/$total tests réussis.\n";
exit($reussis === $total ? 0 : 1);
