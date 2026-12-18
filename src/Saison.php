<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

/** R5 : coefficient tarifaire entier d'une nuit, selon sa date. */
final class Saison
{
    /**
     * Retourne 100 (basse saison), 120 (moyenne) ou 150 (haute).
     * Les bornes de chaque période sont incluses.
     */
    public static function coefficient(string $nuit): int
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $nuit) !== 1 || Dates::lire($nuit) === null) {
            throw new InvalidArgumentException('Date de nuit invalide.');
        }

        $moisJour = substr($nuit, 5);

        // Haute saison : juillet à septembre et période de fin d'année
        // qui traverse le 31 décembre.
        if (($moisJour >= '07-15' && $moisJour <= '09-15')
            || $moisJour >= '12-15'
            || $moisJour <= '01-05') {
            return 150;
        }

        if (($moisJour >= '05-01' && $moisJour <= '07-14')
            || ($moisJour >= '09-16' && $moisJour <= '11-30')) {
            return 120;
        }

        return 100;
    }

    /** Utilisé ultérieurement pour les règles R7, R9 et R14. */
    public static function estHaute(string $nuit): bool
    {
        return self::coefficient($nuit) === 150;
    }
}
