<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * Règles de validation des demandes de séjour.
 * Les méthodes pour les règles R3 et R4 pourront être ajoutées à cette classe.
 */
final class Validation
{
    /**
     * Valide les dates d'un séjour selon la règle R1.
     *
     * @return list<string>
     */
    public function validerDates(string $arrivee, string $depart, string $dateDuJour): array
    {
        $aujourdhui = Dates::lire($dateDuJour);
        if ($aujourdhui === null) {
            return ['Date du jour simulée invalide : utilisez une date réelle au format AAAA-MM-JJ.'];
        }

        $dateArrivee = Dates::lire($arrivee);
        if ($dateArrivee === null) {
            return ['Date d’arrivée invalide : utilisez une date réelle au format AAAA-MM-JJ.'];
        }

        $dateDepart = Dates::lire($depart);
        if ($dateDepart === null) {
            return ['Date de départ invalide : utilisez une date réelle au format AAAA-MM-JJ.'];
        }

        if ($dateArrivee < $aujourdhui) {
            return ['L’arrivée ne doit pas être antérieure à la date du jour.'];
        }

        if ($dateDepart <= $dateArrivee) {
            return ['Le départ doit être strictement postérieur à l’arrivée.'];
        }

        return [];
    }
}
