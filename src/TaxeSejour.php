<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

/** R11 : taxe de séjour hors remise, à payer sur place. */
final class TaxeSejour
{
    public static function calculer(int $adultes, int $nuits): int
    {
        if ($adultes < 1 || $nuits < 1) {
            throw new InvalidArgumentException('Le nombre d’adultes et de nuits doit être positif.');
        }

        return 2000 * $adultes * min(7, $nuits);
    }
}
