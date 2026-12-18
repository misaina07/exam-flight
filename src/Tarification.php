<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

/** Calcul des montants en ariary entiers. */
final class Tarification
{
    /** R5/R6 : prix d'une nuit, saison et week-end multipliés, sans float. */
    public static function prixNuit(int $prixBase, string $nuit): int
    {
        if ($prixBase <= 0) {
            throw new InvalidArgumentException('Le prix de base doit être strictement positif.');
        }

        $saison = Saison::coefficient($nuit);
        // Saison::coefficient a déjà vérifié la date.
        $jourSemaine = (int) Dates::lire($nuit)->format('N');
        $weekend = ($jourSemaine === 5 || $jourSemaine === 6) ? 120 : 100;

        // Arrondi unique au plus proche, 0,5 vers le haut.
        return intdiv($prixBase * $saison * $weekend + 5000, 10000);
    }
}
