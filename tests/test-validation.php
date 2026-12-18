<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Validation;

$validation = new Validation();
$aujourdhui = '2026-12-18';

$cas = [
    'Séjour valide' => [
        ['2027-02-10', '2027-02-13', $aujourdhui],
        [],
    ],
    'Arrivée le jour même' => [
        ['2026-12-18', '2026-12-20', $aujourdhui],
        [],
    ],
    'Arrivée dans le passé' => [
        ['2026-12-17', '2026-12-20', $aujourdhui],
        ['L’arrivée ne doit pas être antérieure à la date du jour.'],
    ],
    'Arrivée au 30 février' => [
        ['2027-02-30', '2027-03-04', $aujourdhui],
        ['Date d’arrivée invalide : utilisez une date réelle au format AAAA-MM-JJ.'],
    ],
    'Départ au 30 février' => [
        ['2027-02-10', '2027-02-30', $aujourdhui],
        ['Date de départ invalide : utilisez une date réelle au format AAAA-MM-JJ.'],
    ],
    'Départ identique à l’arrivée' => [
        ['2027-02-10', '2027-02-10', $aujourdhui],
        ['Le départ doit être strictement postérieur à l’arrivée.'],
    ],
    'Départ avant l’arrivée' => [
        ['2027-02-10', '2027-02-09', $aujourdhui],
        ['Le départ doit être strictement postérieur à l’arrivée.'],
    ],
    'Format de date incorrect' => [
        ['2027/02/10', '2027-02-13', $aujourdhui],
        ['Date d’arrivée invalide : utilisez une date réelle au format AAAA-MM-JJ.'],
    ],
    'Date vide' => [
        ['', '2027-02-13', $aujourdhui],
        ['Date d’arrivée invalide : utilisez une date réelle au format AAAA-MM-JJ.'],
    ],
    'Date du jour simulée invalide' => [
        ['2027-02-10', '2027-02-13', '2027-02-30'],
        ['Date du jour simulée invalide : utilisez une date réelle au format AAAA-MM-JJ.'],
    ],
];

$nombreReussis = 0;

foreach ($cas as $nom => [$arguments, $attendu]) {
    $obtenu = $validation->validerDates(...$arguments);

    if ($obtenu === $attendu) {
        echo "OK - $nom\n";
        $nombreReussis++;
    } else {
        echo "ECHEC - $nom\n";
        echo 'Attendu : ' . json_encode($attendu, JSON_UNESCAPED_UNICODE) . "\n";
        echo 'Obtenu  : ' . json_encode($obtenu, JSON_UNESCAPED_UNICODE) . "\n";
    }
}

$total = count($cas);
echo "Résultat : $nombreReussis/$total tests réussis.\n";

exit($nombreReussis === $total ? 0 : 1);
