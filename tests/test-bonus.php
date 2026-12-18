<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
use Bungalows\Base;
use Bungalows\ProchaineDisponibilite;
$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__.'/../seed.sql'));
$ok=$total=0;
function test(string $nom,bool $bon): void {
    global $ok,$total;
    ++$total; $ok+=(int)$bon; echo ($bon?'OK':'ECHEC')." - $nom\n";
}
foreach ([
    ['Déjà libre','1','2','2027-01-16','2027-01-16'],
    ['Deux séjours contigus bloquent','1','2','2027-01-10','2027-01-16'],
    ['Fermeture Vanille','2','3','2027-02-28','2027-03-08'],
    ['Départ exact à la fermeture','2','2','2027-02-27','2027-02-27'],
] as [$nom,$id,$n,$debut,$attendu]) {
    test($nom, ProchaineDisponibilite::chercher($db,$id,$n,$debut)===$attendu);
}
$db->exec("UPDATE reservation SET statut='ANNULEE' WHERE id=3");
test('Annulée ignorée',ProchaineDisponibilite::chercher($db,'1','4','2027-01-10')==='2027-01-10');
$db->exec("INSERT INTO fermeture (id_bungalow,debut,fin) VALUES (2,'2027-01-01','2028-01-01')");
test('Aucune dans un an',ProchaineDisponibilite::chercher($db,'2','1','2027-01-01')===null);
foreach ([['1','0','2027-01-01'],['1','1.5','2027-01-01'],['99','2','2027-01-01'],['1','2','2027-02-30']] as $args) {
    $refus=false;
    try { ProchaineDisponibilite::chercher($db,...$args); } catch (DomainException $e) { $refus=true; }
    test('Recherche invalide '.implode('/',$args),$refus);
}
$db = Base::enMemoire();
$db->exec("INSERT INTO bungalow VALUES (1,'Ylang',2,120000),(2,'Vanille',4,180000)");
$db->exec(file_get_contents(__DIR__.'/../bonus-declencheur.sql'));
$sql = "INSERT INTO reservation (id_bungalow,nom_client,email,arrivee,depart,adultes,enfants,statut,net,taxe,verse,cree_le)
    VALUES (?,'Test','test@exemple.mg',?,?,2,0,?,240000,8000,72000,'2026-12-18')";
$req = $db->prepare($sql);
$req->execute([1,'2027-02-10','2027-02-12','CONFIRMEE']);
test('INSERT direct 1 accepté', (int)$db->query('SELECT COUNT(*) FROM reservation')->fetchColumn()===1);
$bloque=false;
try { $req->execute([1,'2027-02-11','2027-02-13','CONFIRMEE']); } catch (PDOException $e) { $bloque=str_contains($e->getMessage(),'CHEVAUCHEMENT'); }
test('INSERT direct 2 bloqué : CHEVAUCHEMENT',$bloque && (int)$db->query('SELECT COUNT(*) FROM reservation')->fetchColumn()===1);
$req->execute([1,'2027-02-12','2027-02-14','CONFIRMEE']);
test('Périodes adjacentes acceptées', (int)$db->query('SELECT COUNT(*) FROM reservation')->fetchColumn()===2);
$req->execute([2,'2027-02-10','2027-02-12','CONFIRMEE']);
test('Autre bungalow accepté',(int)$db->query('SELECT COUNT(*) FROM reservation')->fetchColumn()===3);
$req->execute([1,'2027-02-10','2027-02-12','ANNULEE']);
test('Insertion annulée autorisée',(int)$db->query('SELECT COUNT(*) FROM reservation')->fetchColumn()===4);
$db->exec("UPDATE reservation SET statut='ANNULEE' WHERE id=1");
$req->execute([1,'2027-02-10','2027-02-12','CONFIRMEE']);
test('Ancienne annulée ne bloque plus',(int)$db->query('SELECT COUNT(*) FROM reservation')->fetchColumn()===5);
echo "Résultat bonus : $ok/$total tests réussis.\n";
exit($ok===$total?0:1);
