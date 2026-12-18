<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Coordonne les règles R1 à R12 avec une connexion SQLite fournie. */
final class Devis
{
    public static function calculer(PDO $db, array $saisie, string $jour): array
    {
        $id = $saisie['id_bungalow'];
        $arrivee = $saisie['arrivee'];
        $depart = $saisie['depart'];
        $erreurs = (new Validation())->validerDemande(
            $db, $id, $arrivee, $depart, $jour, $saisie['adultes'], $saisie['enfants']
        );

        // Les contrôles R2 et R7 ne sont effectués qu'après validation.
        $resultat = [
            'erreurs' => $erreurs,
            'lignes' => [],
            'detail' => [],
            'reservable' => false,
            'calcul' => null,
        ];
        if ($erreurs !== []) {
            return $resultat;
        }

        if (!(new Disponibilite())->estDisponible($db, $id, $arrivee, $depart)) {
            $resultat['erreurs'][] = 'Le bungalow est occupé ou fermé pour les dates demandées.';
        }
        // Les refus R2 et R7 se cumulent si tous les deux s'appliquent.
        $resultat['erreurs'] = array_merge($resultat['erreurs'], SejourMinimal::valider($arrivee, $depart));
        if ($resultat['erreurs'] !== []) {
            return $resultat;
        }

        $requete = $db->prepare('SELECT prix_base FROM bungalow WHERE id = :id');
        $requete->execute(['id' => $id]);
        $prixBase = $requete->fetchColumn();
        if ($prixBase === false) {
            $resultat['erreurs'][] = 'Le bungalow demandé n’existe pas.';
            return $resultat;
        }

        $nuits = Dates::nuits($arrivee, $depart);
        $nombre = count($nuits);
        $sousTotal = 0;
        foreach ($nuits as $nuit) {
            $prix = Tarification::prixNuit((int) $prixBase, $nuit);
            $resultat['detail'][] = [$nuit, $prix];
            $sousTotal += $prix;
        }

        $tauxDuree = Remises::tauxLongueDuree($nombre);
        $tauxFidelite = Fidelite::taux($db, $saisie['email'], $arrivee, $depart, $jour);
        $remise = Remises::choisir($sousTotal, $tauxDuree, $tauxFidelite);
        $net = $remise['net'];
        $taxe = TaxeSejour::calculer((int) $saisie['adultes'], $nombre);
        $total = $net + $taxe;
        $acompte = Acompte::calculer($net, $arrivee, $jour);

        // Les montants bruts seront réutilisables au niveau 3, sans relire la vue.
        $resultat['calcul'] = [
            'nuits' => $nombre,
            'sous_total' => $sousTotal,
            'type_remise' => $remise['type'],
            'taux_remise' => $remise['taux'],
            'remise' => $remise['montant'],
            'net' => $net,
            'taxe' => $taxe,
            'total' => $total,
            'acompte' => $acompte,
        ];
        $resultat['lignes'] = [
            ['Nombre de nuits', (string) $nombre],
            ['Sous-total', $sousTotal],
            ['Remise (' . $remise['type'] . ' ' . $remise['taux'] . ' %)', $remise['montant']],
            ['Net', $net],
            ['Taxe de séjour (sur place)', $taxe],
            ['Total', $total],
            ['Acompte (en ligne)', $acompte],
        ];

        // L'enregistrement n'est pas encore disponible au niveau 2.
        return $resultat;
    }
}
