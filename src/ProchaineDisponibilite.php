<?php
declare(strict_types=1);

namespace Bungalows;

use DomainException;
use PDO;

/** Bonus A : recherche de nuits libres, indépendante du prix et du séjour minimal. */
final class ProchaineDisponibilite
{
    public static function chercher(PDO $db, string $id, string $nombre, string $debut): ?string
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $debut) !== 1 || Dates::lire($debut) === null) {
            throw new DomainException('Date de recherche invalide.');
        }
        $nuits = filter_var($nombre, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1, 'max_range'=>366]]);
        if ($nuits === false) {
            throw new DomainException('Indiquez un nombre de nuits entier entre 1 et 366.');
        }
        $req = $db->prepare('SELECT id FROM bungalow WHERE id = :id');
        $req->execute(['id'=>$id]);
        if ($req->fetchColumn() === false) {
            throw new DomainException('Bungalow inconnu.');
        }
        $req->closeCursor();
        // Horizon : les dates d’arrivée possibles sont dans les 365/366 jours suivants.
        $fin = Dates::lire($debut)->modify('+1 year')->format('Y-m-d');
        $dispo = new Disponibilite();
        for ($date = $debut; $date < $fin; $date = Dates::ajouter($date, 1)) {
            $depart = Dates::ajouter($date, $nuits);
            if ($dispo->estDisponible($db, $id, $date, $depart)) {
                return $date;
            }
        }
        return null;
    }
}
