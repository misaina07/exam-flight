# Journal de bord individuel

**Nom et prénom :** MISAINA NY AVO Manankasina Aspiera
**Numéro étudiant :** ETU003968
**Travail :** individuel (aucun binôme)

## Mode d'emploi adapté au travail individuel

Ce journal est tenu personnellement pour l'étudiant ETU003968. L'étudiant assure seul toutes les tâches et réalise une autorelecture individuelle au lieu de relectures croisées avec un binôme. Cette adaptation reste sous réserve de l'accord de l'enseignant.

## Journal

Les heures indiquées comme « commit » proviennent de l’historique Git (+03:00), et non de l’heure exacte de début de tâche.

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12/2026 11:37:04 (commit) | Initialisation | Intégration du kit étudiant et installation des dépendances | `9cf6854` | Affichage de la page d'accueil dans le navigateur | Intégration du kit fourni au projet Flight PHP vierge ; travail réalisé individuellement |
| 2 | 18/12/2026 12:04:04 (commit) | Initialisation | Initialisation des journaux individuels et du suivi | `eba2cd7` | Présence des documents du suivi initialisés | Les fichiers documentaires individuels ont été préparés pour le TP |
| 3 | 18/12/2026 12:39:55 (commit) | 1 | Validation des dates de séjour (R1) | `a29ef16` | 10 tests unitaires en ligne de commande réussis | La règle R1 est implémentée dans `src/Validation.php` avec `Validation::validerDates()` et `Dates::lire()` ; vérifications : séjour valide, arrivée le jour même, arrivée passée, arrivée au 30 février, départ au 30 février, départ identique, départ avant l'arrivée, format incorrect, date vide et date simulée invalide |
| 4 | 18/12/2026 13:09:38 (commit) | 1 | Documentation de la validation des dates | `a8245c3` | Historique Git et fichiers documentaires | Suivi R1 et journal mis à jour. |
| 5 | 18/12/2026 13:28:36 (commit) | 1 | Contrôle de la durée et de la capacité (R3/R4) | `64808f9` | 24/24 tests de validation, dont les 10 tests R1 | Participants non entiers ou négatifs, durée et capacité, bungalow inexistant, refus cumulés. Premier commit tenté sans git add ; corrigé. Base SQLite exclue du suivi Git. |
| 6 | 18/12/2026 13:41:41 (commit) | 1 | Vérification des disponibilités (R2) | `4adb19c` | 16/16 tests de disponibilité | Chevauchements et périodes adjacentes, fermetures, statut ANNULEE, exclusion par ID et isolation des bungalows. |
| 7 | 18/12/2026 (heure du commit à compléter) | 1 | Intégration et validation du niveau 1 | `d4d983d` | 24/24 validation, 16/16 disponibilité, 22/22 HTTP (62/62) | Les 15 cas officiels passent ; saisies conservées, erreurs cumulées et prioritaires contrôlées, aucune réservation modifiée. |
| 8 | 18/12/2026 (heure du commit à compléter) | 1 | Finalisation de la documentation et tag niveau-1 | `e329e3b` | Commit et tag poussés ; arbre de travail propre | Le tag niveau-1 pointe sur e329e3b. |
| 9 | 18/12/2026 (heure du commit à compléter) | 2 | Calcul des tarifs saisonniers (R5) | `89f391b` | 28/28 tests CLI réussis | Bornes incluses, changement d’année, année bissextile et dates invalides. Branche niveau2, push confirmé. |
| 10 | 18/12/2026 (heure du commit à compléter) | 2 | Documentation des tarifs saisonniers | `10c085d` | Commit poussé sur niveau2 | Documentation R5 et suivi. |
| 11 | 18/12/2026 (heure du commit à compléter) | 2 | Gestion des majorations du weekend (R6) | `1e3705f` | 20/20 tests R6 réussis ; 28/28 R5 réexécutés | Coefficients multiplicatifs, vendredi et samedi, arrondi unique entier. |
| 12 | 18/12/2026 (heure du commit à compléter) | 2 | Documentation des majorations du weekend | `3b169ec` | Commit poussé sur niveau2 | Documentation R6 et suivi. |
| 13 | 18/12/2026 (heure du commit à compléter) | 2 | Contrôle des séjours minimaux (R7) | `bd6a60f` | 23/23 tests CLI réussis | Minimum le plus strict selon toutes les nuits, départ exclu, fêtes et haute saison. |
| 14 | 18/12/2026 (heure du commit à compléter) | 2 | Documentation des séjours minimaux | `2305b59` | Commit poussé sur niveau2 | Documentation R7 actualisée. |
| 15 | 18/12/2026 (heure du commit à compléter) | 2 | Calcul des remises de longue durée (R8) | `c4aa1b8` | 12/12 tests CLI réussis | Taux 0/10/15 %, seuils à 7 et 14 nuits, entrées invalides refusées. |
| 16 | 18/12/2026 (heure du commit à compléter) | 2 | Documentation des remises de longue durée | `12a60c7` | Commit poussé sur niveau2 | Documentation R8 actualisée. |
| 17 | 18/12/2026 (heure du commit à compléter) | 2 | Gestion de la fidélité client (R9) | `24e1904` | 22/22 tests CLI réussis | Historique CONFIRMEE et départ <= jour simulé, normalisation email, taux 0/5/8 % et exclusion en haute saison. |
| 18 | 18/12/2026 (heure du commit à compléter) | 2 | Documentation de la fidélité client | `442e88c` | Commit poussé sur niveau2 | Documentation R9 actualisée. |
| 19 | 18/12/2026 (heure du commit à compléter) | 2 | Sélection de la remise la plus avantageuse (R10) | `59c41f2` | 19/19 tests CLI réussis | Maximum des taux, égalité en faveur de la durée, remise arrondie et net calculé. |
| 20 | 18/12/2026 (heure du commit à compléter) | 2 | Calcul de la taxe de séjour (R11) | `6488c39` | 14/14 tests CLI réussis | 2 000 Ar par adulte et par nuit, maximum 7 nuits. |
| 21 | 18/12/2026 (heure du commit à compléter) | 2 | Calcul des acomptes (R12) | `8de6153` | 22/22 tests CLI réussis | 30 % du net arrondis au millier supérieur, plafond du net, seuil des 7 jours. Commit et trois règles poussés ensemble. |
| 22 | 18/12/2026 (heure du commit à compléter) | 2 | Documentation des remises, taxes et acomptes | `7ab40bf` | Commit poussé sur niveau2 | Documentation des règles R10 à R12 actualisée. |
| 23 | 18/12/2026 (heure du commit à compléter) | 2 | Intégration et validation du niveau 2 | `e1ace44` | 16/16 mémoire, 16/16 HTTP, 22/22 non-régression HTTP | Tous les cas A à H dont D2 conformes, refus R2 et R7 cumulés, détail des nuits, réservations inchangées. |
| 24 | 18/12/2026 (heure du commit à compléter) | 2 | Finalisation de la documentation du niveau 2 | `7ef4902` | Commit et tag niveau-2 poussés | Tag niveau-2 pointe vers ce commit ; trois documents mis à jour. |
| 25 | 18/12/2026 (heure du commit à compléter) | 3 | Table de décision des annulations et clôture du niveau 2 | `5ce29b7` | Table des huit paliers saisonniers documentée | Commit préparatoire poussé sur niveau3. |
| 26 | 18/12/2026 (heure du commit à compléter) | 3 | Calcul des pénalités d'annulation selon la saison (R13/R14) | `a311e46` | 24/24 tests CLI réussis | Sept cas officiels, seuils, arrivée passée, arrondis, entrées invalides. Branche niveau3 synchronisée avec origin/niveau3. |
| 27 | 18/12/2026 16:12:16 (commit) | 3 | Documentation des pénalités d'annulation | `210b718` | Commit poussé sur niveau3 | Actualisation des notes, du suivi et du journal. |
| 28 | 18/12/2026 16:12:47 (commit) | 3 | Gestion des annulations en base de données | `6d03b75` | 17/17 tests BDD réussis ; 24/24 R13/R14 réexécutés | Cas officiels conformes, refus et rollback vérifiés, disponibilité libérée, historique conservé. Commit poussé ; arbre de travail propre. |
| 29 | 18/12/2026 16:27:41 (commit) | 3 | Sécurisation transactionnelle des réservations (R15) | `cfed484` | 11/11 tests réussis | Recalcul serveur, refus des doublons, rollback et réservation après annulation. |
| 30 | 18/12/2026 16:27:58 (commit) | 3 | Démonstration des accès concurrents SQLite | `eec881d` | 3/3 contrôles réussis | Deux réservations sans verrou ; seconde demande refusée pendant transaction ; une seule après COMMIT. |
| 31 | 18/12/2026 16:28:15 (commit) | Bonus A | Recherche de la prochaine disponibilité | `3ce2bf1` | Cas de recherche réussis dans la suite bonus 16/16 commune | Fermetures, réservations annulées, périodes contiguës, horizon et saisies invalides. |
| 32 | 18/12/2026 16:28:35 (commit) | Bonus B | Protection SQL contre les chevauchements | `fc6a30a` | 16/16 contrôles bonus A/B réussis | Deux INSERT directs, rejet CHEVAUCHEMENT, cas adjacents et autres bungalows. |
| 33 | 18/12/2026 16:29:07 (commit) | 3 | Intégration finale du niveau 3 et des bonus | `e64c769` | Premier HTTP : 10/12 | Deux échecs : bouton Réserver et activation du trigger ; anciens fichiers restés en place (copies). |

### Correction en cours de validation

Le 18/12/2026, les quatre fichiers Base.php, Devis.php et les scripts de régression ont été remplacés et leurs empreintes comparées à l'archive : quatre OK. Le README a été restauré. Les doublons ont été déplacés dans une sauvegarde hors du dépôt (dossier créé à 16:38:41). Les tests devis mémoire (16/16), réservation (11/11), concurrence (3/3) et bonus (16/16) ont été réexécutés avec succès. Le test HTTP final n'a pas encore été transmis après correction.

| Tâche restante | Date/heure réelle | Hash réel | Résultat réel |
|---|---|---|---|
| Correction d'intégration du devis et du trigger | À renseigner | À renseigner | HTTP niveau 3 à réexécuter |
| Non-régression HTTP et captures | À renseigner | À renseigner | À renseigner |
| Documentation finale et tag niveau-3 | À renseigner | À renseigner | À renseigner |

## Autorelecture individuelle

Sous réserve de l'accord de l'enseignant, les relectures prévues pour un binôme sont remplacées par une autorelecture personnelle documentée.

| Niveau | Hash relu | Point d'autorelecture | Suite donnée (hash) |
|---|---|---|---|
| 1 | `a29ef16` | Vérification de R1 sur les dix cas prévus | |
| 1 | `d4d983d` | Autorelecture personnelle du code et des réponses à effectuer ; 62/62 tests déjà exécutés | À compléter après relecture |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `e329e3b` |
| 2 | `niveau-2` | `7ef4902` |
| 3 | `niveau-3` | |
