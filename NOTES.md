# Notes du TP — Bungalows de Nosy Be

**Étudiant :** MISAINA NY AVO Manankasina Aspiera  
**Numéro étudiant :** ETU003968  
**Mode de travail :** individuel (parties A et B)

## Répartition du travail

Comme le TP est réalisé individuellement, l'étudiant ETU003968 assure les responsabilités des parties A et B.

| Niveau | Partie A | Partie B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation (R13, R14) | Réservation sûre (R9, R15) |

## Architecture choisie

Les classes créées et leurs responsabilités sont documentées après leur mise en œuvre réelle.

| Classe | Rôle |
|---|---|
| `src/Validation.php` | Valide les dates via `validerDates()` (R1), puis le bungalow, la durée, les participants et la capacité via `validerDemande()` (R3/R4 et bungalow inexistant). |
| `src/Disponibilite.php` | `estDisponible()` compte les conflits de réservations confirmées et les fermetures dans une seule requête SQL paramétrée (R2). L'identifiant facultatif exclut uniquement la réservation désignée. |
| `src/Dates.php` | Outils de dates et de calcul du nombre de nuits fournis par le kit. |
| `src/Base.php` | Connexion PDO SQLite fournie par le kit. |
| `src/Saison.php` | R5 : `coefficient()` retourne 100, 120 ou 150 pour la nuit donnée ; `estHaute()` facilite les règles ultérieures. Tests R5 : 28/28 réussis (`89f391b`). |
| `src/Tarification.php` | R6 : `prixNuit()` applique les coefficients de saison et du vendredi/samedi, puis un arrondi entier unique. 20/20 tests PHP réussis (`1e3705f`). |
| `src/SejourMinimal.php` | R7 : minimum de 1, 3 ou 5 nuits selon les nuits occupées, avec priorité aux fêtes du 24 décembre au 1er janvier. 23/23 tests PHP réussis (`bd6a60f`). |
| `src/Remises.php` | R8 : `tauxLongueDuree()` choisit le taux entier 0, 10 ou 15 sans cumul des paliers. 12/12 tests PHP réussis (`c4aa1b8`). R10 : `choisir()` sélectionne le taux le plus élevé, priorité longue durée en cas d’égalité, calcule la remise et le net en entiers ; 19/19 tests PHP réussis (`59c41f2`). |
| `src/Fidelite.php` | R9 : compte les séjours CONFIRMEE dont le départ est au plus tard le jour simulé, via une requête paramétrée et un courriel normalisé ; aucun taux fidélité en haute saison. 22/22 tests PHP réussis (`24e1904`). |
| `src/TaxeSejour.php` | R11 : taxe calculée pour les adultes sur au maximum 7 nuits, non remisée ; 14/14 tests réussis (`6488c39`). |
| `src/Acompte.php` | R12 : 30 % du net arrondis au millier supérieur, plafonnés au net, net entier dans moins de 7 jours ; 22/22 tests réussis (`8de6153`). |
| `src/Devis.php` | Coordonne les règles R1 à R12 sur une connexion fournie ; produit les erreurs, les lignes, le détail et les montants bruts réutilisables ; intégration vérifiée : 16/16 en mémoire et 16/16 par HTTP (`e1ace44`). |

| `src/Annulation.php` | R13/R14 : calcul pur des jours avant arrivée, taux, pénalité, remboursement et reste dû ; 24/24 tests PHP réussis (`a311e46`). |
| `src/GestionAnnulation.php` | Annulation logique transactionnelle, refus et conservation des montants. 17/17 tests en mémoire (`6d03b75`), route HTTP à vérifier. |

La route `POST /devis` est implémentée dans `public/index.php` : conserver les saisies brutes, appeler les validations, puis la disponibilité uniquement si les validations réussissent. Elle ne modifie aucune réservation et ne proposait pas le bouton de réservation au niveau 1. Au niveau 3, seuls les devis acceptés proposent ce bouton ; calculer un devis ne modifie toujours aucune réservation. Son exécution HTTP au niveau 1 a été vérifiée par l’étudiant : 22/22 contrôles réussis (commit `d4d983d`). Au niveau 2, la route délègue désormais le devis complet à Devis::calculer ; ses nouveaux tests ont obtenu 16/16 en mémoire et 16/16 HTTP ; les 22/22 tests HTTP du niveau 1 ont aussi été réexécutés avec succès.

## Choix concernant la base SQLite

Le schéma fourni contient déjà les bungalows, fermetures et réservations ainsi que les colonnes nécessaires au calcul des devis et aux futures annulations. Les niveaux 1 et 2 ne nécessitent donc pas de modification de `schema.sql` ni de `seed.sql`. La disponibilité et la fidélité utilisent les requêtes SQL paramétrées de leurs classes respectives. Les tests de devis en mémoire et par HTTP confirment l’absence de modification des réservations.

Le contrôle transactionnel du niveau 3 a été vérifié indépendamment du déclencheur bonus : 3/3 contrôles dans concurrence.php (eec881d). Le déclencheur SQL du bonus B est séparé du schéma initial. Il est installé sur la base applicative ; la preuve de concurrence utilise une base temporaire sans ce déclencheur pour ne pas masquer le défaut sans verrou. Un ajout d’index ne sera envisagé que si un besoin de performance est constaté.

## Cas limites repérés (au moins 5)

Résultats transmis par l’étudiant : `php tests/test-validation.php` (24/24, dont 10 pour R1) et `php tests/test-disponibilite.php` (16/16). Les essais HTTP ont ensuite obtenu 22/22 contrôles réussis ; total de 62/62 (24 + 16 + 22, les dix tests R1 étant déjà inclus dans les 24).

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | Séjour valide | Aucun refus | Script CLI, test « Séjour valide » |
| 2 | R1 | Arrivée le jour même | Accepté | Script CLI, test « Arrivée le jour même » |
| 3 | R1 | Arrivée antérieure à la date du jour | Arrivée passée refusée | Script CLI, test « Arrivée dans le passé » |
| 4 | R1 | Arrivée au 30 février | Date invalide refusée seule | Script CLI, test « Arrivée au 30 février » |
| 5 | R1 | Départ au 30 février | Date invalide refusée seule | Script CLI, test « Départ au 30 février » |
| 6 | R1 | Départ égal à l'arrivée | Départ refusé | Script CLI, test « Départ identique à l’arrivée » |
| 7 | R1 | Départ antérieur à l'arrivée | Départ refusé | Script CLI, test « Départ avant l’arrivée » |
| 8 | R1 | Format de date incorrect | Date invalide au format AAAA-MM-JJ | Script CLI, test « Format incorrect » |
| 9 | R1 | Date d'arrivée vide | Date invalide au format AAAA-MM-JJ | Script CLI, test « Date vide » |
| 10 | R1 | Date simulée invalide | Date du jour simulée refusée proprement | Script CLI, test « Date du jour simulée invalide » |
| 11 | R3 | Ylang : 2 adultes et 1 enfant | Refus : 3 places pour 2 | Test CLI de validation |
| 12 | R3 | Vanille : 2 adultes et 4 enfants | Accepté : 4 places | Test CLI de validation |
| 13 | R3 | Vanille : 2 adultes et 5 enfants | Refus : 5 places pour 4 | Test CLI de validation |
| 14 | R4 | Aucun adulte | Refus | Test CLI de validation |
| 15 | R4 | 30 nuits puis 31 nuits | Accepté puis refusé | Tests CLI de validation |
| 16 | R3/R4 | Participants négatifs ou non entiers | Refus, sans troncature | Tests CLI de validation |
| 17 | Validation | Bungalow inexistant | Refus explicite | Test CLI de validation |
| 18 | R1/R3/R4 | Date invalide et autres erreurs | Seule l’erreur de date est retournée | Test CLI de validation |
| 19 | R3/R4 | Durée, absence d'adulte et capacité invalides | Trois refus cumulés | Test CLI de validation |
| 20 | R2 | Deux périodes adjacentes | Disponibilité maintenue | Test CLI de disponibilité |
| 21 | R2 | Même période, chevauchement ou inclusion | Conflit détecté | Tests CLI de disponibilité |
| 22 | R2 | Fermeture de Vanille et ses bornes | Occupée pendant les travaux, disponible aux bornes autorisées | Tests CLI de disponibilité |
| 23 | R2 | Réservation annulée | N'est plus bloquante | Test CLI de disponibilité |
| 24 | R2 | ID de réservation ignoré | N'ignore ni un autre conflit ni les fermetures | Tests CLI de disponibilité |
| 25 | R2 | Réservation d'un autre bungalow | Ne bloque pas le bungalow demandé | Test CLI de disponibilité |
| 26 | R1/R3/R4 | Saisie HTTP non entière ou date impossible | Refus sans troncature, erreur de date prioritaire | test-devis-http.php, cas 05 et 18–21 |
| 27 | R1–R4 | Saisie valide ou refusée après POST /devis | Champs réaffichés, bouton de réservation absent | test-devis-http.php, 21 requêtes HTTP |
| 28 | Niveau 1 | Réservations présentes avant et après les essais | Réservations inchangées | test-devis-http.php, dernier contrôle |
| 29 | R5 | 5 puis 6 janvier | 150 % puis 100 % | test-saison.php, tests exécutés et réussis |
| 30 | R5 | 14 puis 15 juillet | 120 % puis 150 % | test-saison.php |
| 31 | R5 | 15 puis 16 septembre | 150 % puis 120 % | test-saison.php |
| 32 | R5 | 31 décembre puis 1er janvier | Haute saison sur les deux nuits | test-saison.php |
| 33 | R5 | 29 février bissextile et date impossible | Nuit valide à 100 %, date impossible refusée | test-saison.php |
| 34 | R6 | Vendredi et samedi en basse saison, dimanche sans majoration | 216 000 Ar puis 180 000 Ar pour Vanille | test-tarification.php |
| 35 | R6 | Vendredi en haute saison | 180 000 × 150 % × 120 % = 324 000 Ar | test-tarification.php, exemple du sujet |
| 36 | R6 | Demi-ariary : 7,5 Ar | Arrondi à 8 Ar | test-tarification.php |
| 37 | R6 | Saison moyenne + week-end, petit montant | Une seule opération d'arrondi sur le produit ; 2 × 120 % × 120 % = 3 Ar | test-tarification.php |
| 38 | R7 | Départ le premier jour de haute saison | La date du départ n’est pas une nuit ; le minimum reste 1 si les nuits sont en moyenne saison | test-sejour-minimal.php |
| 39 | R7 | Passage de moyenne à haute saison | Minimum 3 nuits dès une nuit haute ; séjour de 2 nuits refusé | test-sejour-minimal.php |
| 40 | R7 | Départ le 24 décembre | Pas de nuit de fête si le 24 est la date du départ ; minimum 3 si séjour en haute saison | test-sejour-minimal.php |
| 41 | R7 | Une nuit le 24 décembre ou le 1er janvier | Minimum 5 nuits, prioritaire sur le minimum haute saison | test-sejour-minimal.php |
| 42 | R7 | Séjour de 6 nuits traversant le nouvel an | Accepté au regard de R7, minimum 5 nuits | test-sejour-minimal.php |
| 43 | R8 | 6 puis 7 nuits | 0 % puis 10 % | test-remise-duree.php |
| 44 | R8 | 13 puis 14 nuits | 10 % puis 15 % (sans cumul) | test-remise-duree.php |
| 45 | R8 | Durée nulle ou négative | Taux non calculé, exception contrôlée | test-remise-duree.php |
| 46 | R9 | Séjour se terminant exactement le jour simulé | Comptabilisé comme terminé | test-fidelite.php |
| 47 | R9 | Séjours futurs et annulés | Exclus du comptage | test-fidelite.php |
| 48 | R9 | Adresse email en casse différente et entourée d’espaces | Même client | test-fidelite.php |
| 49 | R9 | Séjour comportant une nuit haute saison | Remise fidélité inapplicable, même pour client fidèle | test-fidelite.php |
| 50 | R9 | Jour du départ en haute saison mais aucune nuit haute | Remise fidélité autorisée | test-fidelite.php |
| 51 | R10 | Remises concurrentes, 10 % durée et 8 % fidélité | Seule la remise 10 % est sélectionnée | test-choix-remise.php |
| 52 | R10 | Égalité positive | Longue durée prioritaire | test-choix-remise.php |
| 53 | R10 | Montant de remise demi-ariary | Arrondi vers le haut | test-choix-remise.php |
| 54 | R11 | 7, 8 et 14 nuits avec 2 adultes | Taxe plafonnée à 28 000 Ar | test-taxe-sejour.php |
| 55 | R11 | Trois adultes et un enfant, 5 nuits | 30 000 Ar, seuls les adultes paient | test-taxe-sejour.php, cas D |
| 56 | R12 | Arrivée exactement à 7 jours puis à 6 jours | 30 % arrondis au millier, puis net entier | test-acompte.php |
| 57 | R12 | 30 % = 1 000,2 Ar | Acompte 2 000 Ar, sans arrondi intermédiaire | test-acompte.php |
| 58 | R12 | Net inférieur à 1 000 Ar | Acompte plafonné au net | test-acompte.php |
| 59 | R2/R7 | Un bungalow occupé et un séjour haute saison trop court | Les deux refus sont affichés ensemble | test-devis-niveau2.php (mémoire et HTTP) |
| 60 | R1–R12 | Devis A–H, dont D2 | Tous les montants de référence sont conformes ; détail nuit par nuit | test-devis-niveau2.php (mémoire et HTTP) |
| 61 | Niveaux 1–2 | Calcul d'un devis | Aucune réservation créée ni modifiée | tests de devis, contrôle de l’historique avant/après |

## Tableau des chevauchements (niveau 1)

Tableau proposé à relire par l’étudiant :

| Période 1 | Période 2 | Chevauchement ? |
|---|---|---|
| 10 → 14 janvier | 14 → 16 janvier | Non |
| 10 → 14 janvier | 13 → 15 janvier | Oui |
| 10 → 20 janvier | 12 → 13 janvier | Oui |
| 10 → 12 janvier | 10 → 12 janvier | Oui |

## Table de décision de l'annulation

Conception préalable des règles R13 et R14 : le nombre de jours est la différence entre la date d'annulation simulée et la date d'arrivée. Seule la saison de la **nuit d'arrivée** détermine les seuils.

| Palier hors haute saison | Palier haute saison | Pénalité sur le net |
|---|---|---:|
| 14 jours ou plus | 28 jours ou plus | 0 % |
| 7 à 13 jours | 14 à 27 jours | 30 % |
| 2 à 6 jours | 4 à 13 jours | 70 % |
| 1 jour, jour même ou arrivée passée | 0 à 3 jours ou arrivée passée | 100 % |

Les seuils en haute saison sont doublés. Une annulation le jour du départ ou après le départ est refusée par la méthode d'annulation en base.

Calculs en ariary entiers :
- pénalité = net × taux / 100, arrondi au plus proche, 0,5 vers le haut ;
- remboursement = max(0, versé − pénalité) ;
- reste dû = max(0, pénalité − versé).

La table de décision a été commitée avant le code (`5ce29b7`). Les 24/24 tests de `tests/test-annulation-calcul.php` ont réussi (`a311e46`), dont les sept cas officiels, les seuils 14/13, 7/6, 2/1, 28/27, 14/13 haute saison, 4/3, l'arrivée dépassée et les arrondis.

## Annulation logique — intégration en base validée

`GestionAnnulation::annuler()` utilise la connexion fournie, ouvre une transaction SQLite `BEGIN IMMEDIATE`, lit la réservation, refuse un identifiant inconnu, un statut déjà annulé ou un jour égal/postérieur au départ. La méthode réutilise `Annulation::calculer()` sur les montants historiques. Un UPDATE paramétré modifie uniquement statut, penalite, remboursement et annulee_le. COMMIT en cas de succès, ROLLBACK en cas de refus ou d'exception. Les montants net, taxe et versé ne sont pas modifiés ; le reste dû est calculé, non stocké. La route POST /annuler/@id affiche les trois montants et conserve le jour simulé. Aucun changement de schéma nécessaire.

`tests/test-annulation-bdd.php` : **17/17 tests réussis**, commit `6d03b75`. Les sept cas officiels, les refus (inconnue, déjà annulée, date invalide, séjour terminé), la disponibilité après annulation, l'exclusion de la fidélité et le rollback après exception ont été confirmés. La réservation haute saison est une fixture dans ce script. La validation HTTP reste à effectuer dans le test final.

## Réponses aux questions

1. Deux périodes se chevauchent si `arrivee_existante < nouveau_depart` ET `depart_existant > nouvelle_arrivee`. Ces deux comparaisons couvrent le chevauchement partiel, l'inclusion et les séjours identiques ; elles excluent les périodes adjacentes.
2. Le jour du départ n'est pas une nuit réservée. Par exemple, un client quitte le bungalow le 14 janvier au matin, le personnel le prépare, puis un autre client arrive l'après-midi. Les deux séjours n'ont aucune nuit en commun.
3. Dans C, le client est éligible à la fidélité de 8 %, mais la remise durée de 10 % est plus avantageuse. R10 interdit de cumuler : on choisit la plus forte. Dans E, au moins une nuit est en haute saison : R9 interdit la fidélité dès le départ, même si le client possède assez de séjours terminés. Il n'y a donc pas de taux fidélité à comparer.
4. Dans F, la taxe est limitée aux sept premières nuits et concerne deux adultes : 2 000 × 2 × 7 = 28 000 Ar. Les sept autres nuits ne sont pas taxées. Les enfants ne sont pas imposés et la remise ne diminue pas la taxe.
5. Le 14 juillet est en moyenne saison et 13 jours correspondent au palier de 30 %. Le 15 juillet est en haute saison : les seuils doublent, donc 13 jours correspondent au palier de 70 %. Seule la nuit d'arrivée compte. Les deux cas ont réussi dans les tests R13/R14.
6. Supprimer physiquement la ligne ferait perdre l'historique de la réservation (dates, identité du client) et les informations financières (net, somme versée, pénalité et remboursement). L'annulation logique préserve ces informations tout en libérant le bungalow puisque seules les réservations CONFIRMEE bloquent la disponibilité.
7. Sans verrou, A vérifie : libre ; B vérifie : libre ; A insère ; B insère sur la base de sa vérification périmée. Avec BEGIN IMMEDIATE, A prend le verrou d'écriture avant de vérifier, B ne peut pas commencer une transaction d'écriture pendant celle de A. Après COMMIT de A, B doit recommencer et recontrôler la disponibilité : le séjour est désormais occupé. La vérification expérimentale a réussi : 2 réservations confirmées sans verrou, seconde demande refusée pendant la transaction, puis 1 seule réservation confirmée après COMMIT (3/3, eec881d).

## Réservation sûre (R15) — tests validés

`Reservation::enregistrer()` exécute BEGIN IMMEDIATE avant toute lecture métier. Sur cette même connexion, Devis recalcule R1–R12, puis le service insère le net, la taxe et l'acompte recalculés (jamais les montants du formulaire). Une erreur métier, une exception SQL ou un conflit entraîne un rollback si la transaction a été ouverte. Un verrou détenu par une autre connexion entraîne un refus explicite. Le nom et le courriel valide sont exigés à l'enregistrement ; le calcul du devis reste possible indépendamment. La route POST /reserver reste courte et la page propose le bouton uniquement après un devis accepté.

`concurrence.php` prépare deux connexions SQLite au même fichier temporaire sans déclencheur de protection. Il reproduit le défaut sans verrou, puis appelle la méthode concurrente exactement durant l'insertion de la première (déclencheur TEMP de synchronisation, sans protection). Enfin, il vérifie que la deuxième demande recalculée après COMMIT est refusée car le bungalow est occupé. Résultat PHP confirmé : 3/3 (eec881d). Les 11/11 tests de réservation ont aussi réussi (cfed484), notamment les montants recalculés, le second refus, l’annulation puis nouvelle réservation et le rollback après exception.

## Bonus A — Prochaine arrivée libre

`ProchaineDisponibilite::chercher()` valide les paramètres (1 à 366 nuits, bungalow connu, date réelle), puis examine les arrivées successives à partir du début demandé jusqu'à son anniversaire exclu. Une arrivée peut être proposée lorsque toutes les nuits sont disponibles ; le séjour peut se terminer après l'horizon, puisque celui-ci concerne les dates d'arrivée. Réutilisation de R2 : fermetures et réservations confirmées bloquent, les annulées ne bloquent pas. Les autres règles, notamment la limite de 30 nuits et le séjour minimal, sont vérifiées séparément lors du devis/réservation. Une section de la page présente le résultat ou « aucune dans un an ». Aucun changement des réservations. Les cas de recherche du bonus A ont réussi (16/16 contrôles communs avec B, commit 3ce2bf1 pour la classe et fc6a30a pour les tests). Les deux contrôles HTTP du bonus A (affichage et entrée invalide) ont également réussi avant la correction des copies.

## Bonus B — déclencheur SQLite

Le fichier `bonus-declencheur.sql` contient un BEFORE INSERT conditionné à NEW.statut = CONFIRMEE et à l'existence d'une réservation confirmée du même bungalow avec chevauchement strict des deux bornes. RAISE(ABORT, 'CHEVAUCHEMENT') rejette l'insertion. Les périodes adjacentes sont acceptées. Base::ouvrir installe ce déclencheur dans la base applicative ; Base::enMemoire n'en charge aucun par défaut. Le script de concurrence ne charge pas le déclencheur bonus. Le test bonus a confirmé les deux INSERT directs, le message CHEVAUCHEMENT, les périodes adjacentes, les autres bungalows et les annulations (16/16 communs aux deux bonus, fc6a30a). L’activation applicative a échoué lors du premier essai HTTP car Base.php n’avait pas été remplacé ; fichier maintenant conforme à l’archive, dernier test HTTP à relancer.

## Question bonus

Non. Le déclencheur protège l'insertion de réservations confirmées chevauchantes, même en dehors de PHP, mais ne recalcule ni les prix, ni la fidélité, ni la capacité, ni le séjour minimal, ni les fermetures. BEGIN IMMEDIATE rend atomiques les vérifications et l'insertion de la réservation. Le déclencheur constitue une seconde protection, non un remplacement de la transaction. Il est limité aux INSERT conformément au sujet ; une future fonctionnalité modifiant les dates d'une réservation confirmée nécessiterait une protection UPDATE adaptée.

## Bilan de vérification

| Contrôle | Attendu | Observé |
|---|---:|---|
| Calcul R13/R14 | 24/24 | 24/24 (`a311e46`) |
| Annulation BDD | 17/17 | 17/17 (`6d03b75`) |
| Réservation | 11/11 | 11/11 (cfed484), réexécutés avec succès après correction des copies |
| Concurrence | 3/3 | 3/3 (eec881d), réexécutés avec succès |
| Bonus A et B | 16/16 | 16/16 (3ce2bf1, fc6a30a), réexécutés avec succès |
| HTTP niveau 3 | 12/12 | 10/12 lors du premier essai (e64c769) ; réexécution après correction à confirmer |
| Devis niveau 2, mémoire et HTTP | 16/16 chacun | Mémoire 16/16 après correction ; HTTP 16/16 confirmé au niveau 2, non-régression HTTP finale à exécuter |
| HTTP niveau 1 | 22/22 | 22/22 confirmé aux niveaux 1 et 2 ; non-régression HTTP finale à exécuter |

## Bogue le plus instructif — versions obsolètes après intégration

- **Symptômes observés :** premier test HTTP du niveau 3 : 10/12. Le bouton de réservation manque et le déclencheur bonus B n'est pas activé sur la base applicative. Les tests métier indépendants passent.
- **Cause :** la copie de l'archive a généré des fichiers nommés Base copy.php, Devis copy.php et des copies des deux scripts de test, au lieu de remplacer les originaux. PHP utilisait encore les anciennes versions de Base.php et Devis.php.
- **Correction réalisée :** remplacement des quatre fichiers d'origine par les versions préparées, restauration de README.md, contrôle des quatre empreintes SHA-256 (toutes identiques à l'archive), déplacement des doublons et du dossier de l'archive hors du dépôt. Aucun fichier de données n'a été supprimé.
- **Vérification après correction :** devis niveau 2 (16/16 en mémoire), réservation (11/11), concurrence (3/3) et bonus (16/16) réussis. Git ne signale plus de fichier non suivi ou supprimé. La réexécution HTTP niveau 3 (12/12 attendu) reste à confirmer.
- **Hash de correction :** à renseigner après commit réel.

**Bilan :** 325 contrôles confirmés sur les séries déjà entièrement réussies (62 au niveau 1, 192 au niveau 2, 71 au niveau 3 hors série HTTP finale). La série HTTP du niveau 3 a obtenu 10/12 avant correction : ne pas déclarer 337/337 avant sa réexécution réussie.
