<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Annulation;

// net, versé, arrivée, annulation, jours avant, taux, pénalité, remboursement, reste dû.
$cas = [
    'Sujet basse : 14 jours' => [456000,137000,'2027-01-10','2026-12-27',14,0,0,137000,0],
    'Sujet basse : 7 jours' => [456000,137000,'2027-01-10','2027-01-03',7,30,136800,200,0],
    'Sujet basse : 5 jours' => [456000,137000,'2027-01-10','2027-01-05',5,70,319200,0,182200],
    'Sujet haute : 28 jours' => [1458000,438000,'2027-08-10','2027-07-13',28,0,0,438000,0],
    'Sujet haute : 13 jours' => [1458000,438000,'2027-08-10','2027-07-28',13,70,1020600,0,582600],
    'Sujet haute : 4 jours' => [1458000,438000,'2027-08-10','2027-08-06',4,70,1020600,0,582600],
    'Sujet haute : 3 jours' => [1458000,438000,'2027-08-10','2027-08-07',3,100,1458000,0,1020000],
    'Hors haute : 13 jours' => [1000,300,'2027-02-20','2027-02-07',13,30,300,0,0],
    'Hors haute : 6 jours' => [1000,300,'2027-02-20','2027-02-14',6,70,700,0,400],
    'Hors haute : 2 jours' => [1000,300,'2027-02-20','2027-02-18',2,70,700,0,400],
    'Hors haute : 1 jour' => [1000,300,'2027-02-20','2027-02-19',1,100,1000,0,700],
    'Jour même' => [1000,300,'2027-02-20','2027-02-20',0,100,1000,0,700],
    'Arrivée passée' => [1000,300,'2027-02-20','2027-02-21',-1,100,1000,0,700],
    'Haute : 27 jours' => [1000,300,'2027-08-10','2027-07-14',27,30,300,0,0],
    'Haute : 14 jours' => [1000,300,'2027-08-10','2027-07-27',14,30,300,0,0],
    'Arrivée le 14 juillet : moyenne' => [1000,300,'2027-07-14','2027-07-01',13,30,300,0,0],
    'Arrivée le 15 juillet : haute' => [1000,300,'2027-07-15','2027-07-02',13,70,700,0,400],
    'Arrondi 1,5 vers le haut' => [5,3,'2027-02-20','2027-02-13',7,30,2,1,0],
    'Arrondi 3,5 vers le haut' => [5,2,'2027-02-20','2027-02-18',2,70,4,0,2],
    'Montants nuls' => [0,0,'2027-02-20','2027-02-20',0,100,0,0,0],
];
$reussis = 0;
foreach ($cas as $nom => [$net,$verse,$arrivee,$jour,$jours,$taux,$penalite,$remboursement,$reste]) {
    $attendu = ['jours_avant'=>$jours,'taux'=>$taux,'penalite'=>$penalite,'remboursement'=>$remboursement,'reste_du'=>$reste];
    $obtenu = Annulation::calculer($net,$verse,$arrivee,$jour);
    $ok = $obtenu === $attendu;
    echo ($ok?'OK':'ECHEC') . " - $nom : " . json_encode($obtenu,JSON_UNESCAPED_UNICODE) . PHP_EOL;
    $reussis += (int)$ok;
}
$invalides = [
    'net négatif' => [-1,0,'2027-02-20','2027-02-13'],
    'versé négatif' => [1000,-1,'2027-02-20','2027-02-13'],
    'arrivée impossible' => [1000,300,'2027-02-30','2027-02-13'],
    'date annulation impossible' => [1000,300,'2027-03-20','2027-02-30'],
];
foreach ($invalides as $nom=>$args) {
    $ok = false;
    try {Annulation::calculer(...$args);} catch (InvalidArgumentException) {$ok=true;}
    echo ($ok?'OK':'ECHEC') . " - Rejet $nom\n";
    $reussis += (int)$ok;
}
$total = count($cas)+count($invalides);
echo "Résultat R13/R14 : $reussis/$total tests réussis.\n";
exit($reussis === $total ? 0 : 1);
