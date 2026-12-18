<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
use Bungalows\Base;
use Bungalows\Reservation;
use Bungalows\GestionAnnulation;
use Bungalows\Fidelite;

$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__.'/../seed.sql'));
$jour = '2026-12-18';
$base = ['id_bungalow'=>'2','nom_client'=>'Client test','email'=>'inconnu@exemple.mg',
    'arrivee'=>'2027-08-10','depart'=>'2027-08-15','adultes'=>'2','enfants'=>'0'];
$ok = $total = 0;
function test(string $nom,bool $bon): void {
    global $ok,$total;
    ++$total; $ok += (int)$bon; echo ($bon?'OK':'ECHEC')." - $nom\n";
}
function lignes(PDO $db): array { return $db->query('SELECT * FROM reservation ORDER BY id')->fetchAll(); }
$avant = lignes($db);
$r = Reservation::enregistrer($db,$base+['net'=>1,'taxe'=>1,'acompte'=>1,'verse'=>1],$jour);
$id = $r['id'];
$ligne = $db->query('SELECT * FROM reservation ORDER BY id DESC LIMIT 1')->fetch();
test('Réservation officielle Vanille et montants recalculés', $id !== null && count(lignes($db)) === count($avant)+1
    && $ligne['id'] === $id && $ligne['net'] === 1458000 && $ligne['taxe'] === 20000 && $ligne['verse'] === 438000
    && $ligne['statut'] === 'CONFIRMEE' && $ligne['cree_le'] === $jour && $ligne['penalite'] === null);
$avant = lignes($db);
$r = Reservation::enregistrer($db,$base,$jour);
test('Deuxième réservation identique refusée', $r['id'] === null && str_contains(implode(' ',$r['erreurs']),'occupé') && lignes($db) === $avant);
foreach ([
    'Date impossible'=>['arrivee'=>'2027-02-30'],
    'Capacité dépassée'=>['adultes'=>'5'],
    'Aucun adulte'=>['adultes'=>'0'],
    'Séjour minimal'=>['depart'=>'2027-08-12'],
    'Fermeture'=>['arrivee'=>'2027-03-02','depart'=>'2027-03-04'],
    'Email invalide'=>['email'=>'invalide','arrivee'=>'2027-08-16','depart'=>'2027-08-20'],
] as $nom=>$modifs) {
    $r = Reservation::enregistrer($db,$modifs+$base,$jour);
    test($nom.' : refus sans écriture',$r['id'] === null && $r['erreurs'] !== [] && lignes($db) === $avant);
}
$ann = GestionAnnulation::annuler($db,(string)$id,'2027-07-28');
$r = Reservation::enregistrer($db,$base,'2027-07-28');
test('Annuler puis réserver le même séjour', $ann['penalite'] === 1020600 && $r['id'] !== null && $r['id'] !== $id);
test('Fidélité : annulée et future exclues', Fidelite::nombreSejoursTermines($db,$base['email'],'2027-07-29') === 0);
$avant = lignes($db);
$db->exec("CREATE TEMP TRIGGER echec_insertion BEFORE INSERT ON reservation BEGIN SELECT RAISE(ABORT,'ERREUR_TEST'); END");
$exception = false;
$autre = ['arrivee'=>'2027-08-16','depart'=>'2027-08-20']+$base;
try { Reservation::enregistrer($db,$autre,$jour); } catch (PDOException $e) { $exception = str_contains($e->getMessage(),'ERREUR_TEST'); }
$db->exec('DROP TRIGGER echec_insertion');
$inchange = lignes($db) === $avant;
$r = Reservation::enregistrer($db,$autre,$jour);
test('Exception SQL : rollback, puis réservation possible',$exception && $inchange && $r['id'] !== null);
echo "Résultat réservation : $ok/$total tests réussis.\n";
exit($ok===$total?0:1);
