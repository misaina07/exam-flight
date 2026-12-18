<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    /**
     * Indique si aucune réservation confirmée ni fermeture ne chevauche le séjour.
     */
    public function estDisponible(
        PDO $db,
        int|string $idBungalow,
        string $arrivee,
        string $depart,
        ?int $idReservationAIgnorer = null
    ): bool {
        $sql = <<<'SQL'
            SELECT COUNT(*)
            FROM (
                SELECT id
                FROM reservation
                WHERE id_bungalow = :id_bungalow_reservation
                  AND statut = 'CONFIRMEE'
                  AND arrivee < :depart_demande_reservation
                  AND depart > :arrivee_demande_reservation
                  AND id <> COALESCE(:id_reservation_a_ignorer, -1)

                UNION ALL

                SELECT id
                FROM fermeture
                WHERE id_bungalow = :id_bungalow_fermeture
                  AND debut < :depart_demande_fermeture
                  AND fin > :arrivee_demande_fermeture
            ) AS conflits
            SQL;

        $requete = $db->prepare($sql);
        $requete->execute([
            'id_bungalow_reservation' => $idBungalow,
            'depart_demande_reservation' => $depart,
            'arrivee_demande_reservation' => $arrivee,
            'id_reservation_a_ignorer' => $idReservationAIgnorer,
            'id_bungalow_fermeture' => $idBungalow,
            'depart_demande_fermeture' => $depart,
            'arrivee_demande_fermeture' => $arrivee,
        ]);

        return (int) $requete->fetchColumn() === 0;
    }
}