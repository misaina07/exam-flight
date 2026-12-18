<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Reservation;
use Bungalows\Disponibilite;

$fichier = tempnam(sys_get_temp_dir(),'bungalows-concurrence-');
if ($fichier === false) { throw new RuntimeException('Fichier temporaire indisponible.'); }
function connexion(string $fichier): PDO {
    $db = new PDO('sqlite:' . $fichier);
    $db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 0');
    return $db;
}
function nombre(PDO $db): int {
    return (int)$db->query("SELECT COUNT(*) FROM reservation WHERE statut='CONFIRMEE'")->fetchColumn();
}
$a = $b = null;
$ok = false;
try {
    $a = connexion($fichier);
    $a->exec(file_get_contents(__DIR__.'/schema.sql'));
    $a->exec("INSERT INTO bungalow VALUES (1,'Ylang',2,120000)");
    $b = connexion($fichier);
    $s = ['id_bungalow'=>'1','nom_client'=>'Client A','email'=>'a@exemple.mg',
        'arrivee'=>'2027-02-10','depart'=>'2027-02-13','adultes'=>'2','enfants'=>'0'];
    $jour = '2026-12-18';
    $d = new Disponibilite();
    // Reproduction de l'interleaving, sans transaction commune et sans trigger bonus.
    $va = $d->estDisponible($a,1,$s['arrivee'],$s['depart']);
    $vb = $d->estDisponible($b,1,$s['arrivee'],$s['depart']);
    echo "Sans verrou : A vérifie = " . ($va?'libre':'occupé') . "; B vérifie = " . ($vb?'libre':'occupé') . PHP_EOL;
    $sql = "INSERT INTO reservation (id_bungalow,nom_client,email,arrivee,depart,adultes,enfants,net,taxe,verse,cree_le)
        VALUES (1,?,'test@exemple.mg','2027-02-10','2027-02-13',2,0,384000,12000,116000,'2026-12-18')";
    if ($va) { $a->prepare($sql)->execute(['A']); }
    if ($vb) { $b->prepare($sql)->execute(['B']); }
    $sans = $va && $vb && nombre($a) === 2;
    echo ($sans?'OK':'ECHEC') . ' - Sans verrou : ' . nombre($a) . " réservations confirmées (défaut reproduit).\n";
    $a->exec('DELETE FROM reservation'); // uniquement cette base éphémère

    // Ce trigger TEMP n'interdit rien : il appelle la seconde méthode EXACTEMENT pendant l'INSERT A.
    // Le trigger bonus anti-chevauchement n'est jamais chargé dans ce script.
    $clientB = $s;
    $clientB['nom_client'] = 'Client B';
    $clientB['email'] = 'b@exemple.mg';
    $pendant = null;
    $a->sqliteCreateFunction('tentative_b', function () use ($b,$clientB,$jour,&$pendant): int {
        $pendant = Reservation::enregistrer($b,$clientB,$jour);
        return 0;
    },0);
    $a->exec('CREATE TEMP TRIGGER essai_concurrence BEFORE INSERT ON reservation BEGIN SELECT tentative_b(); END');
    $premiere = Reservation::enregistrer($a,$s,$jour);
    $a->exec('DROP TRIGGER essai_concurrence');
    $verrou = $premiere['id'] !== null && $pendant !== null && $pendant['id'] === null
        && str_contains(implode(' ', $pendant['erreurs']), 'en cours');
    echo ($verrou?'OK':'ECHEC') . " - Avec BEGIN IMMEDIATE : B refusé pendant la transaction A.\n";
    $apres = Reservation::enregistrer($b,$clientB,$jour);
    $recontrole = $apres['id'] === null && str_contains(implode(' ', $apres['erreurs']),'occupé') && nombre($a) === 1;
    echo ($recontrole?'OK':'ECHEC') . ' - Après COMMIT : B recontrôle, séjour occupé ; ' . nombre($a) . " réservation confirmée.\n";
    $ok = $sans && $verrou && $recontrole;
    $a->sqliteCreateFunction('tentative_b', static fn (): int => 0, 0);
} finally {
    $a = $b = null;
    @unlink($fichier);
}
echo 'Résultat concurrence : ' . ($ok?'3/3':'ECHEC') . PHP_EOL;
exit($ok?0:1);
