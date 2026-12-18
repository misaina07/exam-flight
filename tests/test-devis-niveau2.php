<?php
declare(strict_types=1);

// Sans argument : base SQLite en mémoire, sans serveur.
// Avec --http : serveur démarré sur localhost:8000, base de démonstration.
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Devis;

$http = in_array('--http', $argv, true);
$db = $http ? Base::ouvrir() : Base::enMemoire();
if (!$http) {
    $db->exec(file_get_contents(__DIR__ . '/../seed.sql'));
}
$snapshot = static fn () => $db->query('SELECT * FROM reservation ORDER BY id')->fetchAll();
$avant = $snapshot();

// Bungalow, dates, email, adultes, enfants, jour simulé, nuits, sous-total,
// remise (type, taux, montant), net, taxe, total, acompte.
$cas = [
    'A' => [2,'2027-02-04','2027-02-07','inconnu@exemple.mg',2,0,'2026-12-18',3,612000,'aucune',0,0,612000,12000,624000,184000],
    'B' => [2,'2027-02-08','2027-02-15','inconnu@exemple.mg',2,0,'2026-12-18',7,1332000,'longue durée',10,133200,1198800,28000,1226800,360000],
    'C' => [2,'2027-02-08','2027-02-15','faly@exemple.mg',2,0,'2026-12-18',7,1332000,'longue durée',10,133200,1198800,28000,1226800,360000],
    'D' => [2,'2027-02-08','2027-02-13','faly@exemple.mg',3,1,'2026-12-18',5,936000,'fidélité',8,74880,861120,30000,891120,259000],
    'D2' => [2,'2027-02-08','2027-02-13','rakoto@exemple.mg',2,0,'2026-12-18',5,936000,'fidélité',5,46800,889200,20000,909200,267000],
    'E' => [2,'2027-07-13','2027-07-18','faly@exemple.mg',2,0,'2026-12-18',5,1350000,'aucune',0,0,1350000,20000,1370000,405000],
    'F' => [3,'2027-03-01','2027-03-15','inconnu@exemple.mg',2,0,'2026-12-18',14,3700000,'longue durée',15,555000,3145000,28000,3173000,944000],
    'G' => [3,'2027-03-01','2027-03-11','inconnu@exemple.mg',2,0,'2027-02-26',10,2600000,'longue durée',10,260000,2340000,28000,2368000,2340000],
    'H' => [2,'2027-12-28','2028-01-03','inconnu@exemple.mg',2,2,'2026-12-18',6,1728000,'aucune',0,0,1728000,24000,1752000,519000],
    'Avant Noël : 3 nuits acceptées' => [2,'2027-12-20','2027-12-23','inconnu@exemple.mg',2,0,'2026-12-18',3,810000,'aucune',0,0,810000,12000,822000,243000],
];

$refus = [
    'Noël : 5 nuits minimum' => [2,'2027-12-24','2027-12-27','2026-12-18',2,0, ['Le séjour doit comprendre au moins 5 nuits pour les dates demandées.']],
    'Juillet : 3 nuits minimum' => [2,'2027-07-14','2027-07-16','2026-12-18',2,0,['Le séjour doit comprendre au moins 3 nuits pour les dates demandées.']],
    'Refus R2 et R7 cumulés' => [3,'2025-08-05','2025-08-06','2025-08-01',2,0,['Le bungalow est occupé ou fermé pour les dates demandées.', 'Le séjour doit comprendre au moins 3 nuits pour les dates demandées.']],
    'Date invalide : priorité' => [1,'2027-02-30','2027-03-04','2026-12-18',0,5,['Date d’arrivée invalide : utilisez une date réelle au format AAAA-MM-JJ.']],
    'Validation avant disponibilité et minimum' => [1,'2027-07-15','2027-07-16','2026-12-18',2,1,['La capacité du bungalow est dépassée.']],
];

function postDevis(array $saisie, string $jour): ?string
{
    $contexte = stream_context_create(['http' => [
        'method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => http_build_query($saisie + ['jour' => $jour]),
        'ignore_errors' => true, 'timeout' => 5,
    ]]);
    $http_response_header = [];
    $html = @file_get_contents('http://localhost:8000/devis', false, $contexte);
    if ($html === false || !preg_match('~HTTP/\S+ 200(?: |$)~', $http_response_header[0] ?? '')
        || preg_match('~(?:Fatal error|Warning|Parse error):~i', $html)) {
        return null;
    }
    return $html;
}

function erreursHtml(string $html): array
{
    if (!preg_match('~<ul class="erreur">(.*?)</ul>~s', $html, $m)) {
        return [];
    }
    preg_match_all('~<li>(.*?)</li>~s', $m[1], $items);
    return array_map(fn ($item) => html_entity_decode($item, ENT_QUOTES, 'UTF-8'), $items[1]);
}

function lignesHtml(string $html): array
{
    preg_match_all('~<tr><td>(.*?)</td><td class="n">(.*?)</td></tr>~s', $html, $m, PREG_SET_ORDER);
    return array_map(fn ($ligne) => [
        html_entity_decode($ligne[1], ENT_QUOTES, 'UTF-8'),
        html_entity_decode($ligne[2], ENT_QUOTES, 'UTF-8')
    ], $m);
}

$nbOk = 0;
foreach ($cas as $nom => [$id,$a,$d,$email,$adultes,$enfants,$jour,$nuits,$st,$type,$taux,$remise,$net,$taxe,$total,$acompte]) {
    $saisie = ['id_bungalow'=>$id,'arrivee'=>$a,'depart'=>$d,'email'=>$email,'adultes'=>$adultes,'enfants'=>$enfants,'nom_client'=>'Client test'];
    $attendu = ['nuits'=>$nuits,'sous_total'=>$st,'type_remise'=>$type,'taux_remise'=>$taux,'remise'=>$remise,'net'=>$net,'taxe'=>$taxe,'total'=>$total,'acompte'=>$acompte];
    $lignes = [
        ['Nombre de nuits',(string)$nuits], ['Sous-total',$st],
        ["Remise ($type $taux %)",$remise], ['Net',$net],
        ['Taxe de séjour (sur place)',$taxe], ['Total',$total], ['Acompte (en ligne)',$acompte],
    ];
    if ($http) {
        $html = postDevis($saisie, $jour);
        $ok = $html !== null && erreursHtml($html) === [] && str_contains($html,'Demande acceptable') && !str_contains($html,'action="/reserver"');
        if ($ok) {
            $affichees = lignesHtml($html);
            $ar = static fn ($v) => is_int($v) ? number_format($v,0,',',' ') . ' Ar' : $v;
            $lignesAttendues = array_map(fn ($l) => [$l[0],$ar($l[1])],$lignes);
            $details = array_slice($affichees, count($lignesAttendues));
            $somme = 0;
            $dates = [];
            foreach ($details as [$date,$prix]) {
                $dates[] = $date;
                if (!preg_match('/^[0-9 ]+ Ar$/D',$prix)) {$ok = false; break;}
                $somme += (int) str_replace([' ','Ar'],'',$prix);
            }
            $ok = $ok && array_slice($affichees,0,count($lignesAttendues)) === $lignesAttendues
                && $dates === Dates::nuits($a,$d) && $somme === $st;
            if ($nom === 'A') {
                $ok = $ok && $details === [['2027-02-04','180 000 Ar'],['2027-02-05','216 000 Ar'],['2027-02-06','216 000 Ar']];
            }
        }
    } else {
        $r = Devis::calculer($db,$saisie,$jour);
        $ok = $r['erreurs'] === [] && $r['calcul'] === $attendu && $r['lignes'] === $lignes && $r['reservable'] === false
            && array_column($r['detail'],0) === Dates::nuits($a,$d)
            && array_sum(array_column($r['detail'],1)) === $st;
        if ($nom === 'A') {
            $ok = $ok && $r['detail'] === [['2027-02-04',180000],['2027-02-05',216000],['2027-02-06',216000]];
        }
        if (!$ok) {echo '  Calcul obtenu : ' . json_encode($r,JSON_UNESCAPED_UNICODE) . PHP_EOL;}
    }
    echo ($ok?'OK':'ECHEC') . " - Devis $nom\n";
    $nbOk += (int)$ok;
}
foreach ($refus as $nom => [$id,$a,$d,$jour,$adultes,$enfants,$attendu]) {
    $saisie = ['id_bungalow'=>$id,'arrivee'=>$a,'depart'=>$d,'email'=>'inconnu@exemple.mg','adultes'=>$adultes,'enfants'=>$enfants,'nom_client'=>'Client test'];
    if ($http) {
        $html = postDevis($saisie,$jour);
        $ok = $html !== null && erreursHtml($html) === $attendu && str_contains($html,'Demande refusée')
            && lignesHtml($html) === [] && !str_contains($html,'action="/reserver"');
    } else {
        $r = Devis::calculer($db,$saisie,$jour);
        $ok = $r['erreurs'] === $attendu && $r['calcul'] === null && $r['lignes'] === [] && $r['detail'] === [] && $r['reservable'] === false;
    }
    echo ($ok?'OK':'ECHEC') . " - $nom\n";
    $nbOk += (int)$ok;
}
$inchangees = $snapshot() === $avant;
$nbOk += (int)$inchangees;
$totalCas = count($cas) + count($refus) + 1;
echo ($inchangees?'OK':'ECHEC') . " - Réservations inchangées\n";
echo 'Résultat niveau 2 (' . ($http?'HTTP':'SQLite mémoire') . ") : $nbOk/$totalCas tests réussis.\n";
exit($nbOk === $totalCas ? 0 : 1);
