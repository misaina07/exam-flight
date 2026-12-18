<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

/** R7 : durée minimale d'un séjour selon les nuits réellement occupées. */
final class SejourMinimal
{
    /** Retourne le minimum de 1, 3 ou 5 nuits. */
    public static function minimum(string $arrivee, string $depart): int
    {
        // En utilisation normale, Validation::validerDemande a déjà contrôlé ces dates.
        foreach ([$arrivee, $depart] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) !== 1 || Dates::lire($date) === null) {
                throw new InvalidArgumentException('Date de séjour invalide.');
            }
        }

        if ($depart <= $arrivee) {
            throw new InvalidArgumentException('Le départ doit être postérieur à l’arrivée.');
        }

        $minimum = 1;
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $moisJour = substr($nuit, 5);

            // Les fêtes du 24 décembre au 1er janvier ont la priorité.
            if ($moisJour >= '12-24' || $moisJour === '01-01') {
                return 5;
            }
            if (Saison::estHaute($nuit)) {
                $minimum = 3;
            }
        }

        return $minimum;
    }

    /** @return list<string> Message explicite si le séjour est trop court. */
    public static function valider(string $arrivee, string $depart): array
    {
        $minimum = self::minimum($arrivee, $depart);
        if (Dates::ecartJours($arrivee, $depart) < $minimum) {
            return ["Le séjour doit comprendre au moins $minimum nuits pour les dates demandées."];
        }

        return [];
    }
}
