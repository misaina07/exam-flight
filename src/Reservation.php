<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use PDOException;

/** R15 : recalcule et enregistre sur la même connexion verrouillée. */
final class Reservation
{
    public static function enregistrer(PDO $db, array $saisie, string $jour): array
    {
        $resultat = ['erreurs'=>[], 'lignes'=>[], 'detail'=>[], 'reservable'=>false, 'calcul'=>null, 'id'=>null];
        $ouverte = false;
        try {
            $db->exec('BEGIN IMMEDIATE');
            $ouverte = true;
            $resultat = Devis::calculer($db, $saisie, $jour);
            $resultat['reservable'] = false;
            $resultat['id'] = null;
            if ($resultat['erreurs'] !== []) {
                return $resultat;
            }
            if (trim($saisie['nom_client']) === '' || filter_var(trim($saisie['email']), FILTER_VALIDATE_EMAIL) === false) {
                $resultat['erreurs'][] = 'Indiquez un nom et une adresse email valide.';
                $resultat['lignes'] = $resultat['detail'] = [];
                return $resultat;
            }
            $c = $resultat['calcul'];
            $req = $db->prepare(
                "INSERT INTO reservation
                (id_bungalow,nom_client,email,arrivee,depart,adultes,enfants,statut,net,taxe,verse,cree_le)
                VALUES (:bungalow,:nom,:email,:arrivee,:depart,:adultes,:enfants,'CONFIRMEE',:net,:taxe,:verse,:jour)"
            );
            $req->execute([
                'bungalow'=>$saisie['id_bungalow'], 'nom'=>trim($saisie['nom_client']),
                'email'=>strtolower(trim($saisie['email'])), 'arrivee'=>$saisie['arrivee'], 'depart'=>$saisie['depart'],
                'adultes'=>(int)$saisie['adultes'], 'enfants'=>(int)$saisie['enfants'],
                'net'=>$c['net'], 'taxe'=>$c['taxe'], 'verse'=>$c['acompte'], 'jour'=>$jour,
            ]);
            $resultat['id'] = (int)$db->lastInsertId();
            $db->exec('COMMIT');
            $ouverte = false;
            return $resultat;
        } catch (PDOException $e) {
            // SQLITE_BUSY / SQLITE_LOCKED : une autre écriture est en cours.
            $code = (int)($e->errorInfo[1] ?? 0);
            if (in_array($code & 255, [5,6], true)) {
                $resultat['erreurs'] = ['Une réservation ou une modification est en cours. Réessayez.'];
                $resultat['id'] = null;
                return $resultat;
            }
            if (str_contains($e->getMessage(), 'CHEVAUCHEMENT')) {
                $resultat['erreurs'] = ['Le bungalow est occupé pour les dates demandées.'];
                $resultat['id'] = null;
                return $resultat;
            }
            throw $e;
        } finally {
            if ($ouverte) {
                $db->exec('ROLLBACK');
            }
        }
    }
}
