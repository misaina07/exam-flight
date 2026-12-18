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

    /**
     * R10 : appliquer une seule remise, la plus forte.
     * En cas d'égalité positive, la longue durée est prioritaire.
     *
     * @return array{type:string,taux:int,montant:int,net:int}
     */
    public static function choisir(int $sousTotal, int $tauxDuree, int $tauxFidelite): array
    {
        if ($sousTotal < 0 || $tauxDuree < 0 || $tauxDuree > 100
            || $tauxFidelite < 0 || $tauxFidelite > 100) {
            throw new InvalidArgumentException('Sous-total ou taux de remise invalide.');
        }

        if ($tauxDuree === 0 && $tauxFidelite === 0) {
            $type = 'aucune';
            $taux = 0;
        } elseif ($tauxDuree >= $tauxFidelite) {
            $type = 'longue durée';
            $taux = $tauxDuree;
        } else {
            $type = 'fidélité';
            $taux = $tauxFidelite;
        }

        // Arrondi exact à l'ariary. Décomposer le sous-total évite
        // de multiplier un entier potentiellement très grand par 100.
        $montant = intdiv($sousTotal, 100) * $taux
            + intdiv(($sousTotal % 100) * $taux + 50, 100);

        return [
            'type' => $type,
            'taux' => $taux,
            'montant' => $montant,
            'net' => $sousTotal - $montant,
        ];
    }
}
