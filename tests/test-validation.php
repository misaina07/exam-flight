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

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE bungalow (id INTEGER PRIMARY KEY, nom TEXT NOT NULL, capacite INTEGER NOT NULL)');
$db->exec("INSERT INTO bungalow (id, nom, capacite) VALUES (1, 'Ylang', 2), (2, 'Vanille', 4), (3, 'Baobab', 6)");

$casDemande = [
    'Ylang 2 adultes et 1 enfant dépasse la capacité' => [
        [1, '2027-02-10', '2027-02-13', $aujourdhui, 2, 1],
        ['La capacité du bungalow est dépassée.'],
    ],
    'Vanille 2 adultes et 4 enfants respecte la capacité' => [
        [2, '2027-02-10', '2027-02-13', $aujourdhui, 2, 4],
        [],
    ],
    'Vanille 2 adultes et 5 enfants dépasse la capacité' => [
        [2, '2027-02-10', '2027-02-13', $aujourdhui, 2, 5],
        ['La capacité du bungalow est dépassée.'],
    ],
    'Un enfant sans adulte est refusé' => [
        [2, '2027-02-10', '2027-02-13', $aujourdhui, 0, 1],
        ['Le séjour doit comprendre au moins un adulte.'],
    ],
    'Ylang 1 adulte et 1 enfant respecte la capacité' => [
        [1, '2027-02-10', '2027-02-13', $aujourdhui, 1, 1],
        [],
    ],
    'Un séjour de 30 nuits est accepté' => [
        [2, '2027-01-01', '2027-01-31', $aujourdhui, 1, 0],
        [],
    ],
    'Un séjour de 31 nuits est refusé' => [
        [2, '2027-01-01', '2027-02-01', $aujourdhui, 1, 0],
        ['Un séjour ne peut pas dépasser 30 nuits.'],
    ],
    'Un nombre négatif de participants est refusé' => [
        [2, '2027-02-10', '2027-02-13', $aujourdhui, 1, -1],
        ['Le nombre d’enfants ne peut pas être négatif.'],
    ],
    'Un nombre non entier de participants est refusé' => [
        [2, '2027-02-10', '2027-02-13', $aujourdhui, 1, '1.5'],
        ['Le nombre d’enfants doit être un entier.'],
    ],
    'Un nombre négatif d’adultes est refusé' => [
        [2, '2027-02-10', '2027-02-13', $aujourdhui, -1, 0],
        ['Le nombre d’adultes ne peut pas être négatif.'],
    ],
    'Un nombre non entier d’adultes est refusé' => [
        [2, '2027-02-10', '2027-02-13', $aujourdhui, '1.5', 0],
        ['Le nombre d’adultes doit être un entier.'],
    ],
    'Un bungalow inexistant est refusé' => [
        ['99', '2027-02-10', '2027-02-13', $aujourdhui, 1, 0],
        ['Le bungalow demandé n’existe pas.'],
    ],
    'Durée, absence d’adulte et capacité peuvent être refusées ensemble' => [
        [1, '2027-01-01', '2027-02-01', $aujourdhui, 0, 5],
        [
            'Un séjour ne peut pas dépasser 30 nuits.',
            'Le séjour doit comprendre au moins un adulte.',
            'La capacité du bungalow est dépassée.',
        ],
    ],
    'Une date invalide est le seul refus même avec d’autres erreurs' => [
        [1, '2027-02-30', '2027-03-04', $aujourdhui, 0, 5],
        ['Date d’arrivée invalide : utilisez une date réelle au format AAAA-MM-JJ.'],
    ],
];

foreach ($casDemande as $nom => [$arguments, $attendu]) {
    $obtenu = $validation->validerDemande($db, ...$arguments);

    if ($obtenu === $attendu) {
        echo "OK - $nom\n";
        $nombreReussis++;
    } else {
        echo "ECHEC - $nom\n";
        echo 'Attendu : ' . json_encode($attendu, JSON_UNESCAPED_UNICODE) . "\n";
        echo 'Obtenu  : ' . json_encode($obtenu, JSON_UNESCAPED_UNICODE) . "\n";
    }
}

$total += count($casDemande);
echo "Résultat : $nombreReussis/$total tests réussis.\n";

exit($nombreReussis === $total ? 0 : 1);
