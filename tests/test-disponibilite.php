<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Disponibilite;

$racine = dirname(__DIR__);
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec((string) file_get_contents($racine . '/schema.sql'));
$db->exec((string) file_get_contents($racine . '/seed.sql'));

$disponibilite = new Disponibilite();
$ajouterReservation = static function (
    int $idBungalow,
    string $arrivee,
    string $depart,
    string $statut = 'CONFIRMEE'
) use ($db): int {
    $requete = $db->prepare(
        'INSERT INTO reservation '
        . '(id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le) '
        . 'VALUES (:id_bungalow, :nom_client, :email, :arrivee, :depart, 1, 0, :statut, 0, 0, 0, :cree_le)'
    );
    $requete->execute([
        'id_bungalow' => $idBungalow,
        'nom_client' => 'Client de test',
        'email' => 'test@exemple.mg',
        'arrivee' => $arrivee,
        'depart' => $depart,
        'statut' => $statut,
        'cree_le' => '2026-12-18',
    ]);

    return (int) $db->lastInsertId();
};

$idReference = $ajouterReservation(2, '2027-03-10', '2027-03-15');
$idAnnulee = $ajouterReservation(1, '2027-04-10', '2027-04-12', 'ANNULEE');
$idDansFermeture = $ajouterReservation(2, '2027-03-02', '2027-03-04');

$cas = [
    'Deux périodes adjacentes ne se chevauchent pas' => static fn (): bool => $disponibilite->estDisponible(
        $db,
        2,
        '2027-03-15',
        '2027-03-18'
    ),
    'Chevauchement partiel détecté' => static fn (): bool => !$disponibilite->estDisponible(
        $db,
        2,
        '2027-03-14',
        '2027-03-17'
    ),
    'Séjour inclus dans une réservation détecté' => static fn (): bool => !$disponibilite->estDisponible(
        $db,
        2,
        '2027-03-11',
        '2027-03-14'
    ),
    'Périodes identiques détectées comme conflit' => static fn (): bool => !$disponibilite->estDisponible(
        $db,
        2,
        '2027-03-10',
        '2027-03-15'
    ),
    'Ylang du 14 au 16 janvier est occupé' => static fn (): bool => !$disponibilite->estDisponible(
        $db,
        1,
        '2027-01-14',
        '2027-01-16'
    ),
    'Ylang du 13 au 15 janvier est occupé' => static fn (): bool => !$disponibilite->estDisponible(
        $db,
        1,
        '2027-01-13',
        '2027-01-15'
    ),
    'Ylang du 12 au 16 janvier est occupé' => static fn (): bool => !$disponibilite->estDisponible(
        $db,
        1,
        '2027-01-12',
        '2027-01-16'
    ),
    'Ylang du 16 au 18 janvier est disponible' => static fn (): bool => $disponibilite->estDisponible(
        $db,
        1,
        '2027-01-16',
        '2027-01-18'
    ),
    'Vanille du 2 au 4 mars est fermée' => static fn (): bool => !$disponibilite->estDisponible(
        $db,
        2,
        '2027-03-02',
        '2027-03-04'
    ),
    'Vanille du 27 février au 1er mars est disponible' => static fn (): bool => $disponibilite->estDisponible(
        $db,
        2,
        '2027-02-27',
        '2027-03-01'
    ),
    'Vanille du 8 au 10 mars est disponible' => static fn (): bool => $disponibilite->estDisponible(
        $db,
        2,
        '2027-03-08',
        '2027-03-10'
    ),
    'Une réservation annulée ne bloque pas' => static fn (): bool => $disponibilite->estDisponible(
        $db,
        1,
        '2027-04-11',
        '2027-04-13'
    ),
    'Une réservation ignorée par son ID ne bloque pas' => static fn (): bool => $disponibilite->estDisponible(
        $db,
        2,
        '2027-03-10',
        '2027-03-15',
        $idReference
    ),
    'Ignorer une réservation ne masque pas un autre conflit' => static function () use (
        $ajouterReservation,
        $db,
        $disponibilite,
        $idReference
    ): bool {
        $ajouterReservation(2, '2027-03-12', '2027-03-17');

        return !$disponibilite->estDisponible($db, 2, '2027-03-10', '2027-03-15', $idReference);
    },
    'Une réservation sur un autre bungalow ne bloque pas' => static fn (): bool => $disponibilite->estDisponible(
        $db,
        1,
        '2027-03-10',
        '2027-03-15'
    ),
    'Une fermeture reste bloquante avec une réservation ignorée' => static fn (): bool => !$disponibilite->estDisponible(
        $db,
        2,
        '2027-03-02',
        '2027-03-04',
        $idDansFermeture
    ),
];

$reussis = 0;
foreach ($cas as $nom => $verification) {
    if ($verification()) {
        echo "OK - $nom\n";
        $reussis++;
    } else {
        echo "ECHEC - $nom\n";
    }
}

$total = count($cas);
echo "Résultat : $reussis/$total tests réussis.\n";

exit($reussis === $total ? 0 : 1);