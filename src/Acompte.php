<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

/** R12 : acompte en ligne, calculé sur le net hors taxe. */
final class Acompte
{
    public static function calculer(int $net, string $arrivee, string $jour): int
    {
        if ($net < 0) {
            throw new InvalidArgumentException('Le montant net ne peut pas être négatif.');
        }
        foreach ([$arrivee, $jour] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) !== 1 || Dates::lire($date) === null) {
                throw new InvalidArgumentException('Date invalide pour le calcul de l’acompte.');
            }
        }
        $joursAvant = Dates::ecartJours($jour, $arrivee);
        if ($joursAvant < 0) {
            throw new InvalidArgumentException('L’arrivée ne peut pas être passée.');
        }
        if ($joursAvant < 7) {
            return $net;
        }

        // 30 % du net, arrondi directement au millier supérieur.
        // Les blocs de 10 000 Ar représentent exactement 3 000 Ar d'acompte.
        // On ne doit pas arrondir d'abord à l'ariary (cela changerait certains résultats).
        $acompte = intdiv($net, 10000) * 3000
            + intdiv(($net % 10000) * 30 + 99999, 100000) * 1000;

        return min($net, $acompte);
    }
}
