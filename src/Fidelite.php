<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;
use PDO;

/** R9 : fidélité du client selon son historique et les nuits du futur séjour. */
final class Fidelite
{
    /** Compte exclusivement les réservations confirmées dont le départ est passé ou aujourd'hui. */
    public static function nombreSejoursTermines(PDO $db, string $email, string $jour): int
    {
        self::verifierDate($jour);
        $email = trim($email);

        if ($email === '') {
            return 0;
        }

        $requete = $db->prepare(
            "SELECT COUNT(*) FROM reservation
             WHERE statut = 'CONFIRMEE'
               AND depart <= :jour
               AND LOWER(TRIM(email, ' ' || char(9) || char(10) || char(13))) = LOWER(:email)"
        );
        $requete->execute(['jour' => $jour, 'email' => $email]);

        return (int) $requete->fetchColumn();
    }

    /** Retourne 0, 5 ou 8 ; la haute saison rend cette remise inapplicable. */
    public static function taux(
        PDO $db,
        string $email,
        string $arrivee,
        string $depart,
        string $jour
    ): int {
        foreach ([$arrivee, $depart, $jour] as $date) {
            self::verifierDate($date);
        }
        if ($depart <= $arrivee) {
            throw new InvalidArgumentException('Le départ doit être postérieur à l’arrivée.');
        }

        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            if (Saison::estHaute($nuit)) {
                return 0;
            }
        }

        $sejours = self::nombreSejoursTermines($db, $email, $jour);
        if ($sejours >= 5) {
            return 8;
        }
        if ($sejours >= 2) {
            return 5;
        }
        return 0;
    }

    private static function verifierDate(string $date): void
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) !== 1 || Dates::lire($date) === null) {
            throw new InvalidArgumentException('Date invalide.');
        }
    }
}
