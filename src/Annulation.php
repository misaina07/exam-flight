<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

/** R13 et R14 : calcul pur des conséquences financières d'une annulation. */
final class Annulation
{
    /**
     * Le contrôle du statut et du départ appartient au service d'annulation en base.
     * Ici, aucune ligne de réservation n'est modifiée.
     *
     * @return array{jours_avant:int,taux:int,penalite:int,remboursement:int,reste_du:int}
     */
    public static function calculer(int $net, int $verse, string $arrivee, string $jour): array
    {
        if ($net < 0 || $verse < 0) {
            throw new InvalidArgumentException('Les montants ne peuvent pas être négatifs.');
        }
        foreach ([$arrivee, $jour] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) !== 1 || Dates::lire($date) === null) {
                throw new InvalidArgumentException('Date invalide pour le calcul de l’annulation.');
            }
        }

        $jours = Dates::ecartJours($jour, $arrivee);
        $facteur = Saison::estHaute($arrivee) ? 2 : 1;

        if ($jours >= 14 * $facteur) {
            $taux = 0;
        } elseif ($jours >= 7 * $facteur) {
            $taux = 30;
        } elseif ($jours >= 2 * $facteur) {
            $taux = 70;
        } else {
            $taux = 100;
        }

        // Arrondi entier au plus proche, sans float ni débordement par net × taux.
        $penalite = intdiv($net, 100) * $taux
            + intdiv(($net % 100) * $taux + 50, 100);

        return [
            'jours_avant' => $jours,
            'taux' => $taux,
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'reste_du' => max(0, $penalite - $verse),
        ];
    }
}
