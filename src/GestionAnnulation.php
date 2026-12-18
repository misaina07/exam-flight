<?php
declare(strict_types=1);

namespace Bungalows;

use DomainException;
use PDO;

/** Enregistre une annulation logique sans modifier les montants historiques. */
final class GestionAnnulation
{
    public static function annuler(PDO $db, string $id, string $jour): array
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $jour) !== 1 || Dates::lire($jour) === null) {
            throw new DomainException('Date d’annulation invalide.');
        }
        $numero = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($numero === false) {
            throw new DomainException('Réservation inconnue.');
        }

        // La lecture et la modification sont protégées par le même verrou.
        // BEGIN IMMEDIATE est lancé avant le try : si le verrou échoue, rien à annuler.
        $db->exec('BEGIN IMMEDIATE');
        $terminee = false;
        try {
            $requete = $db->prepare('SELECT * FROM reservation WHERE id = :id');
            $requete->execute(['id' => $numero]);
            $r = $requete->fetch();
            $requete->closeCursor();
            if ($r === false) {
                throw new DomainException('Réservation inconnue.');
            }
            if ($r['statut'] === 'ANNULEE') {
                throw new DomainException('Réservation déjà annulée.');
            }
            if ($jour >= $r['depart']) {
                throw new DomainException('Séjour terminé : annulation impossible.');
            }

            $calcul = Annulation::calculer((int) $r['net'], (int) $r['verse'], $r['arrivee'], $jour);
            $modification = $db->prepare(
                "UPDATE reservation
                 SET statut = 'ANNULEE', penalite = :penalite,
                     remboursement = :remboursement, annulee_le = :jour
                 WHERE id = :id AND statut = 'CONFIRMEE'"
            );
            $modification->execute([
                'penalite' => $calcul['penalite'],
                'remboursement' => $calcul['remboursement'],
                'jour' => $jour,
                'id' => $numero,
            ]);
            if ($modification->rowCount() !== 1) {
                throw new DomainException('La réservation ne peut plus être annulée.');
            }

            $db->exec('COMMIT');
            $terminee = true;
            return $calcul;
        } finally {
            // Une transaction ouverte par SQL est terminée par SQL, pas PDO::rollBack().
            if (!$terminee) {
                $db->exec('ROLLBACK');
            }
        }
    }
}
