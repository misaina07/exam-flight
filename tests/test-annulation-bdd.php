<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;
use Bungalows\Fidelite;
use Bungalows\GestionAnnulation;

function baseTest(): PDO
{
    $db = Base::enMemoire();
    $db->exec(file_get_contents(__DIR__ . '/../seed.sql'));
    // Fixture Vanille du sujet : la route de réservation sera développée ensuite.
    $db->exec("INSERT INTO reservation
        (id,id_bungalow,nom_client,email,arrivee,depart,adultes,enfants,net,taxe,verse,cree_le)
        VALUES (100,2,'Client test','inconnu@exemple.mg','2027-08-10','2027-08-15',2,0,1458000,20000,438000,'2026-12-18')");
    return $db;
}

function instantane(PDO $db): array
{
    return $db->query('SELECT * FROM reservation ORDER BY id')->fetchAll();
}

$ok = 0;
$total = 0;
function verifier(string $nom, bool $conforme): void
{
    global $ok, $total;
    ++$total;
    $ok += (int) $conforme;
    echo ($conforme ? 'OK' : 'ECHEC') . " - $nom\n";
}

$cas = [
    ['Rakoto : 14 jours','3','2026-12-27',0,137000,0],
    ['Rakoto : 7 jours','3','2027-01-03',136800,200,0],
    ['Rakoto : 5 jours','3','2027-01-05',319200,0,182200],
    ['Vanille : 28 jours','100','2027-07-13',0,438000,0],
    ['Vanille : 13 jours','100','2027-07-28',1020600,0,582600],
    ['Vanille : 4 jours','100','2027-08-06',1020600,0,582600],
    ['Vanille : 3 jours','100','2027-08-07',1458000,0,1020000],
];
foreach ($cas as [$nom,$id,$jour,$penalite,$remboursement,$reste]) {
    $db = baseTest();
    $attendu = instantane($db);
    foreach ($attendu as &$ligne) {
        if ((int) $ligne['id'] === (int) $id) {
            $ligne['statut'] = 'ANNULEE';
            $ligne['penalite'] = $penalite;
            $ligne['remboursement'] = $remboursement;
            $ligne['annulee_le'] = $jour;
        }
    }
    unset($ligne);
    $r = GestionAnnulation::annuler($db,$id,$jour);
    verifier($nom, $r['penalite'] === $penalite && $r['remboursement'] === $remboursement
        && $r['reste_du'] === $reste && instantane($db) === $attendu);
}

$refus = [
    ['Réservation inconnue','999','2027-01-03','Réservation inconnue.'],
    ['Identifiant mal formé','3abc','2027-01-03','Réservation inconnue.'],
    ['Jour impossible','3','2027-02-30','Date d’annulation invalide.'],
    ['Jour du départ','3','2027-01-14','Séjour terminé : annulation impossible.'],
    ['Après le départ','3','2027-01-15','Séjour terminé : annulation impossible.'],
];
foreach ($refus as [$nom,$id,$jour,$message]) {
    $db = baseTest();
    $avant = instantane($db);
    $refuse = false;
    try {
        GestionAnnulation::annuler($db,$id,$jour);
    } catch (DomainException $e) {
        $refuse = $e->getMessage() === $message;
    }
    // Le refus ne doit laisser aucun verrou ni modification.
    $db->exec('BEGIN IMMEDIATE');
    $db->exec('ROLLBACK');
    verifier($nom, $refuse && instantane($db) === $avant);
}

$db = baseTest();
$dispo = new Disponibilite();
$occupe = !$dispo->estDisponible($db,1,'2027-01-10','2027-01-14');
GestionAnnulation::annuler($db,'3','2027-01-03');
verifier('Annulation libère exactement le séjour', $occupe &&
    $dispo->estDisponible($db,1,'2027-01-10','2027-01-14') &&
    !$dispo->estDisponible($db,1,'2027-01-14','2027-01-16'));
$avant = instantane($db);
$refuse = false;
try {
    GestionAnnulation::annuler($db,'3','2027-01-05');
} catch (DomainException $e) {
    $refuse = $e->getMessage() === 'Réservation déjà annulée.';
}
verifier('Deuxième annulation sans modification', $refuse && instantane($db) === $avant);
verifier('Fidélité : séjour annulé exclu', Fidelite::nombreSejoursTermines($db,'rakoto@exemple.mg','2027-01-20') === 2);

$db = baseTest();
$r = GestionAnnulation::annuler($db,'3','2027-01-11');
verifier('Annulation après arrivée mais avant départ : 100 %', $r['taux'] === 100 && $r['penalite'] === 456000);

$db = baseTest();
$avant = instantane($db);
// Déclencheur temporaire uniquement destiné à provoquer une erreur de test.
$db->exec("CREATE TEMP TRIGGER test_echec BEFORE UPDATE ON reservation
    BEGIN SELECT RAISE(ABORT, 'Erreur volontaire du test'); END");
$exception = false;
try {
    GestionAnnulation::annuler($db,'3','2027-01-03');
} catch (PDOException $e) {
    $exception = str_contains($e->getMessage(),'Erreur volontaire du test');
}
$db->exec('DROP TRIGGER test_echec');
$inchange = instantane($db) === $avant;
$r = GestionAnnulation::annuler($db,'3','2027-01-03');
verifier('Exception SQL : rollback puis nouvelle annulation possible', $exception && $inchange && $r['penalite'] === 136800);

echo "Résultat annulation en base : $ok/$total tests réussis.\n";
exit($ok === $total ? 0 : 1);
