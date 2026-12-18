<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Fidelite;

// Base SQLite isolée : les données du simulateur restent intactes.
$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/../seed.sql'));
$jour = '2026-12-18';

$ajouter = $db->prepare(
    "INSERT INTO reservation
     (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
     VALUES (1, 'Client test', :email, :arrivee, :depart, 1, 0, :statut, 120000, 2000, 36000, '2025-12-01')"
);

foreach ([
    [' MiXeD@exemple.mg ', '2026-01-01', '2026-01-02', 'CONFIRMEE'],
    ['MIXED@exemple.mg', '2026-02-01', '2026-02-02', 'ANNULEE'],
    ['mixed@exemple.mg', '2027-01-01', '2027-01-02', 'CONFIRMEE'],
    ['mixed@exemple.mg', '2026-12-17', '2026-12-18', 'CONFIRMEE'],
] as [$email, $arrivee, $depart, $statut]) {
    $ajouter->execute(compact('email', 'arrivee', 'depart', 'statut'));
}

$reussis = 0;
$total = 0;
$verifier = function (string $nom, int $obtenu, int $attendu) use (&$reussis, &$total): void {
    $ok = $obtenu === $attendu;
    echo ($ok ? 'OK' : 'ECHEC') . " - $nom ($obtenu ; attendu $attendu)\n";
    $total++;
    $reussis += (int) $ok;
};

$comptages = [
    'Rakoto : 2 séjours terminés' => ['rakoto@exemple.mg', $jour, 2],
    'Faly : 5 séjours terminés' => ['faly@exemple.mg', $jour, 5],
    'Rasoa : séjour futur non compté' => ['rasoa@exemple.mg', $jour, 0],
    'Client inconnu' => ['inconnu@exemple.mg', $jour, 0],
    'Courriel avec majuscules et espaces' => ['  FALY@EXEMPLE.MG  ', $jour, 5],
    'Séjour exact au jour de départ' => ['rakoto@exemple.mg', '2026-06-13', 2],
    'Séjour non terminé la veille' => ['rakoto@exemple.mg', '2026-06-12', 1],
    'Annulation et futur exclus' => ['mixed@exemple.mg', '2026-12-17', 1],
    'Courriel enregistré avec espaces et casse différente' => [' MIXED@EXEMPLE.MG ', $jour, 2],
    'Courriel vide : aucun historique' => ['', $jour, 0],
];
foreach ($comptages as $nom => [$email, $date, $attendu]) {
    $verifier($nom, Fidelite::nombreSejoursTermines($db, $email, $date), $attendu);
}

$taux = [
    'Inconnu : 0 %' => ['inconnu@exemple.mg', '2027-02-08', '2027-02-13', $jour, 0],
    'Rakoto : 5 %' => ['rakoto@exemple.mg', '2027-02-08', '2027-02-13', $jour, 5],
    'Faly : 8 %' => ['faly@exemple.mg', '2027-02-08', '2027-02-13', $jour, 8],
    'Faly 4 séjours : 5 %' => ['faly@exemple.mg', '2027-02-08', '2027-02-13', '2026-09-09', 5],
    'Un séjour terminé : 0 %' => ['mixed@exemple.mg', '2027-02-08', '2027-02-13', '2026-12-17', 0],
    'Deux séjours dont un se termine aujourd’hui : 5 %' => ['mixed@exemple.mg', '2027-02-08', '2027-02-13', $jour, 5],
    'Départ le premier jour haute saison : remise maintenue' => ['faly@exemple.mg', '2027-07-13', '2027-07-15', $jour, 8],
    'Séjour traversant une haute saison : 0 %' => ['faly@exemple.mg', '2027-07-13', '2027-07-18', $jour, 0],
    'Séjour uniquement haute saison : 0 %' => ['faly@exemple.mg', '2027-08-10', '2027-08-15', $jour, 0],
    'Une seule nuit haute saison bloque la fidélité' => ['rakoto@exemple.mg', '2027-09-15', '2027-09-18', $jour, 0],
    'Séjour traversant le nouvel an : 0 %' => ['faly@exemple.mg', '2027-12-28', '2028-01-03', $jour, 0],
    'Séjour du 6 janvier : remise maintenue' => ['faly@exemple.mg', '2027-01-06', '2027-01-08', $jour, 8],
];
foreach ($taux as $nom => [$email, $arrivee, $depart, $date, $attendu]) {
    $verifier($nom, Fidelite::taux($db, $email, $arrivee, $depart, $date), $attendu);
}
echo "Résultat R9 : $reussis/$total tests réussis.\n";
exit($reussis === $total ? 0 : 1);
