<?php
declare(strict_types=1);

// Lancer le serveur dans un autre terminal : php -S localhost:8000 -t public
// Puis, à la racine : php tests/test-devis-http.php
// Les requêtes sont toutes en lecture métier : aucune réservation ne doit changer.
// Exécuter sur la base de démonstration (les résultats attendus dépendent du seed).
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;

$url = $argv[1] ?? 'http://localhost:8000';
$db = Base::ouvrir();
$snapshot = static fn () => $db->query('SELECT * FROM reservation ORDER BY id')->fetchAll();
$avant = $snapshot();
$jour = '2026-12-18';
$capacite = 'La capacité du bungalow est dépassée.';
$adulte = 'Le séjour doit comprendre au moins un adulte.';
$duree = 'Un séjour ne peut pas dépasser 30 nuits.';
$occupe = 'Le bungalow est occupé ou fermé pour les dates demandées.';
$dateInvalide = 'Date d’arrivée invalide : utilisez une date réelle au format AAAA-MM-JJ.';
$cas = [
    '01 R3 Ylang 2/1' => [1, '2027-02-10', '2027-02-13', 2, 1, [$capacite]],
    '02 R3 Vanille 2/4' => [2, '2027-02-10', '2027-02-13', 2, 4, []],
    '03 R3 Vanille 2/5' => [2, '2027-02-10', '2027-02-13', 2, 5, [$capacite]],
    '04 R4 Aucun adulte' => [2, '2027-02-10', '2027-02-13', 0, 1, [$adulte]],
    '05 R1 30 février par HTTP' => [2, '2027-02-30', '2027-03-04', 2, 0, [$dateInvalide]],
    '06 R1 Départ égal' => [2, '2027-02-10', '2027-02-10', 2, 0, ['Le départ doit être strictement postérieur à l’arrivée.']],
    '07 R4 31 nuits' => [2, '2027-02-10', '2027-03-13', 2, 0, [$duree]],
    '08 R1 Arrivée passée' => [1, '2026-12-10', '2026-12-12', 2, 0, ['L’arrivée ne doit pas être antérieure à la date du jour.']],
    '09 R2 Ylang 14–16 janvier' => [1, '2027-01-14', '2027-01-16', 2, 0, [$occupe]],
    '10 R2 Ylang 13–15 janvier' => [1, '2027-01-13', '2027-01-15', 2, 0, [$occupe]],
    '11 R2 Ylang 12–16 janvier' => [1, '2027-01-12', '2027-01-16', 2, 0, [$occupe]],
    '12 R2 Ylang 16–18 janvier' => [1, '2027-01-16', '2027-01-18', 2, 0, []],
    '13 R2 Vanille fermée' => [2, '2027-03-02', '2027-03-04', 2, 0, [$occupe]],
    '14 R2 Départ avant fermeture' => [2, '2027-02-27', '2027-03-01', 2, 0, []],
    '15 R2 Arrivée à la réouverture' => [2, '2027-03-08', '2027-03-10', 2, 0, []],
    '16 Bungalow inexistant' => [99, '2027-02-10', '2027-02-13', 2, 0, ['Le bungalow demandé n’existe pas.']],
    '17 Refus cumulés' => [1, '2027-01-01', '2027-02-01', 0, 5, [$duree, $adulte, $capacite]],
    '18 Date invalide prioritaire' => [1, '2027-02-30', '2027-03-04', 0, 5, [$dateInvalide]],
    '19 Adultes non entiers' => [2, '2027-02-10', '2027-02-13', '1.5', 0, ['Le nombre d’adultes doit être un entier.']],
    '20 Enfants non entiers' => [2, '2027-02-10', '2027-02-13', 2, '1.5', ['Le nombre d’enfants doit être un entier.']],
    '21 Jour simulé explicitement invalide' => [2, '2027-02-10', '2027-02-13', 2, 0, ['Date du jour simulée invalide : utilisez une date réelle au format AAAA-MM-JJ.'], '2026-02-30'],
];
$ok = 0;
foreach ($cas as $nom => $casTest) {
    [$id, $arrivee, $depart, $adultes, $enfants, $attendu] = $casTest;
    $dateSimulee = $casTest[6] ?? $jour;
    $champs = [
        'id_bungalow' => $id, 'arrivee' => $arrivee, 'depart' => $depart,
        'adultes' => $adultes, 'enfants' => $enfants, 'jour' => $dateSimulee,
        'nom_client' => 'Client <test>', 'email' => 'test@exemple.mg',
    ];
    $contexte = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => http_build_query($champs),
        'ignore_errors' => true,
        'timeout' => 5,
    ]]);
    $http_response_header = [];
    $html = @file_get_contents(rtrim($url, '/') . '/devis', false, $contexte);
    $statut = $http_response_header[0] ?? '';
    if ($html === false || !preg_match('~HTTP/\S+ 200(?: |$)~', $statut)) {
        echo "ECHEC - $nom : " . ($statut ?: 'serveur inaccessible') . PHP_EOL;
        continue;
    }

    $erreurs = [];
    if (preg_match('~<ul class="erreur">(.*?)</ul>~s', $html, $m)) {
        preg_match_all('~<li>(.*?)</li>~s', $m[1], $items);
        $erreurs = array_map(fn ($item) => html_entity_decode($item, ENT_QUOTES, 'UTF-8'), $items[1]);
    }
    $messageAttendu = $attendu === [] ? 'Demande acceptable' : 'Demande refusée';
    $echappe = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $saisiePreservee = true;
    foreach ($champs as $nomChamp => $valeur) {
        if ($nomChamp === 'id_bungalow') {
            $motif = '~<option value="' . preg_quote($echappe($valeur), '~') . '" selected(?:\s|>)~';
        } else {
            $motif = '~<input\b[^>]*\bname="' . preg_quote($nomChamp, '~')
                . '"[^>]*\bvalue="' . preg_quote($echappe($valeur), '~') . '"~';
        }
        $saisiePreservee = $saisiePreservee && preg_match($motif, $html) === 1;
    }
    $conforme = $erreurs === $attendu
        && str_contains($html, $messageAttendu)
        && (str_contains($html, 'action="/reserver"') === ($attendu === []))
        && !preg_match('~(?:Fatal error|Warning|Parse error):~i', $html)
        && $saisiePreservee;
    echo ($conforme ? 'OK - ' : 'ECHEC - ') . $nom . PHP_EOL;
    if (!$conforme) {
        echo '  Attendu : ' . json_encode($attendu, JSON_UNESCAPED_UNICODE) . PHP_EOL;
        echo '  Obtenu : ' . json_encode($erreurs, JSON_UNESCAPED_UNICODE) . PHP_EOL;
        echo '  Saisie conservée : ' . ($saisiePreservee ? 'oui' : 'non') . PHP_EOL;
    } else {
        $ok++;
    }
}

$inchangees = $snapshot() === $avant;
echo ($inchangees ? 'OK' : 'ECHEC') . ' - Toutes les réservations sont restées inchangées.' . PHP_EOL;
echo 'Résultat HTTP : ' . ($ok + (int) $inchangees) . '/' . (count($cas) + 1) . ' tests réussis.' . PHP_EOL;
exit($ok === count($cas) && $inchangees ? 0 : 1);
