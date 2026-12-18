<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Saison;

// Une date désigne une nuit (le jour du départ est exclu du séjour).
$cas = [
    'Fin haute saison de janvier' => ['2027-01-05', 150],
    'Début basse saison de janvier' => ['2027-01-06', 100],
    'Nouvel an' => ['2027-01-01', 150],
    'Février en basse saison' => ['2027-02-10', 100],
    'Année bissextile' => ['2028-02-29', 100],
    'Dernier jour de basse saison avant mai' => ['2027-04-30', 100],
    'Premier jour de moyenne saison' => ['2027-05-01', 120],
    'Juin en moyenne saison' => ['2027-06-15', 120],
    'Dernier jour de moyenne saison de juillet' => ['2027-07-14', 120],
    'Premier jour haute saison de juillet' => ['2027-07-15', 150],
    'Août en haute saison' => ['2027-08-10', 150],
    'Dernier jour haute saison de septembre' => ['2027-09-15', 150],
    'Retour moyenne saison en septembre' => ['2027-09-16', 120],
    'Octobre en moyenne saison' => ['2027-10-15', 120],
    'Dernier jour de moyenne saison de novembre' => ['2027-11-30', 120],
    'Premier jour de basse saison de décembre' => ['2027-12-01', 100],
    'Dernier jour de basse saison de décembre' => ['2027-12-14', 100],
    'Premier jour haute saison de décembre' => ['2027-12-15', 150],
    'Noël en haute saison' => ['2027-12-25', 150],
    '31 décembre' => ['2027-12-31', 150],
    'Passage à une nouvelle année' => ['2028-01-01', 150],
    'Dernier jour haute saison année suivante' => ['2028-01-05', 150],
    'Retour basse saison année suivante' => ['2028-01-06', 100],
];
$reussis = 0;
foreach ($cas as $nom => [$nuit, $attendu]) {
    $obtenu = Saison::coefficient($nuit);
    $estHaute = Saison::estHaute($nuit);
    $ok = $obtenu === $attendu && $estHaute === ($attendu === 150);
    echo ($ok ? 'OK' : 'ECHEC') . ' - ' . $nom . " ($nuit : $obtenu % ; attendu : $attendu %)\n";
    $reussis += (int) $ok;
}

$invalides = ['2027-02-29', '2027-02-30', '2027-7-15', '', "2027-07-15\0"];
foreach ($invalides as $nuit) {
    $ok = false;
    try {
        Saison::coefficient($nuit);
    } catch (InvalidArgumentException $e) {
        $ok = true;
    }
    echo ($ok ? 'OK' : 'ECHEC') . ' - Rejet date invalide ' . json_encode($nuit) . "\n";
    $reussis += (int) $ok;
}

$total = count($cas) + count($invalides);
echo "Résultat R5 : $reussis/$total tests réussis.\n";
exit($reussis === $total ? 0 : 1);
