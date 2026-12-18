<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

/** Règles de remise exprimées en pourcentages entiers. */
final class Remises
{
    /** R8 : taux de longue durée, sans cumul entre les deux paliers. */
    public static function tauxLongueDuree(int $nuits): int
    {
        if ($nuits < 1) {
            throw new InvalidArgumentException('Le séjour doit comprendre au moins une nuit.');
        }

        if ($nuits >= 14) {
            return 15;
        }
        if ($nuits >= 7) {
            return 10;
        }
        return 0;
    }
}
