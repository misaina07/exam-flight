<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/**
 * Règles de validation des demandes de séjour.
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

    /**
     * Valide les dates, la capacité, les participants et l'existence du bungalow.
     *
     * @return list<string>
     */
    public function validerDemande(
        PDO $db,
        int|string $idBungalow,
        string $arrivee,
        string $depart,
        string $dateDuJour,
        mixed $adultes,
        mixed $enfants
    ): array {
        $erreurs = $this->validerDates($arrivee, $depart, $dateDuJour);
        if ($erreurs !== []) {
            return $erreurs;
        }

        $erreurs = [];
        if (Dates::ecartJours($arrivee, $depart) > 30) {
            $erreurs[] = 'Un séjour ne peut pas dépasser 30 nuits.';
        }

        $nombreAdultes = $this->lireEntier($adultes);
        if ($nombreAdultes === null) {
            $erreurs[] = 'Le nombre d’adultes doit être un entier.';
        } elseif ($nombreAdultes < 0) {
            $erreurs[] = 'Le nombre d’adultes ne peut pas être négatif.';
        } elseif ($nombreAdultes === 0) {
            $erreurs[] = 'Le séjour doit comprendre au moins un adulte.';
        }

        $nombreEnfants = $this->lireEntier($enfants);
        if ($nombreEnfants === null) {
            $erreurs[] = 'Le nombre d’enfants doit être un entier.';
        } elseif ($nombreEnfants < 0) {
            $erreurs[] = 'Le nombre d’enfants ne peut pas être négatif.';
        }

        $requete = $db->prepare('SELECT capacite FROM bungalow WHERE id = :id');
        $requete->execute(['id' => $idBungalow]);
        $capacite = $requete->fetchColumn();

        if ($capacite === false) {
            $erreurs[] = 'Le bungalow demandé n’existe pas.';
        } elseif (
            $nombreAdultes !== null
            && $nombreAdultes >= 0
            && $nombreEnfants !== null
            && $nombreEnfants >= 0
            && $nombreAdultes + intdiv($nombreEnfants, 2) + ($nombreEnfants % 2) > (int) $capacite
        ) {
            $erreurs[] = 'La capacité du bungalow est dépassée.';
        }

        return $erreurs;
    }

    private function lireEntier(mixed $valeur): ?int
    {
        if (is_int($valeur)) {
            return $valeur;
        }

        if (!is_string($valeur)) {
            return null;
        }

        $texte = trim($valeur);
        if (preg_match('/^[+-]?\d+$/D', $texte) !== 1) {
            return null;
        }

        $negatif = str_starts_with($texte, '-');
        $chiffres = ltrim($texte, '+-');
        $chiffres = ltrim($chiffres, '0');
        $chiffres = $chiffres === '' ? '0' : $chiffres;
        $normalise = $negatif && $chiffres !== '0' ? '-' . $chiffres : $chiffres;
        $entier = filter_var($normalise, FILTER_VALIDATE_INT);

        return $entier === false ? null : $entier;
    }
}
