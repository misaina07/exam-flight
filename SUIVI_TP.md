# Suivi du TP — Bungalows de Nosy Be

**Étudiant :** MISAINA NY AVO Manankasina Aspiera  
**Numéro étudiant :** ETU003968  
**Mode de travail :** individuel (parties A et B)  
**Technologies :** PHP 8.1+, Flight PHP, SQLite, Composer, Git  
**Source de référence :** `sujet/tp-etudiant.md`

> Ce document est un outil de pilotage personnel. Il complète les journaux et NOTES.md exigés par l'enseignant, sans les remplacer. Seules les tâches réellement réalisées et vérifiées sont cochées. Les résultats, dates, hashes et difficultés doivent être renseignés uniquement après réalisation.

## 1. Méthode de travail

Pour chaque tâche :

1. Lire la règle concernée dans le sujet.
2. Définir les entrées, le résultat attendu et les cas limites.
3. Implémenter uniquement la tâche en cours, éventuellement avec Codex.
4. Relire les changements et exécuter les tests concernés.
5. Corriger les erreurs avant de valider.
6. Faire soi-même le commit Git correspondant.
7. Relever le hash réel du commit et renseigner le journal de bord.
8. Renseigner le journal IA pour les usages ayant influencé le travail.
9. Mettre à jour NOTES.md si une décision, un cas limite ou une réponse a été établie.
10. Cocher la tâche, commiter les documents modifiés et pousser les commits.

Ne pas cocher une tâche parce que du code a simplement été généré. Une tâche est terminée lorsqu'elle a été vérifiée.

### Routine Git

Depuis la racine du projet, vérifier le dépôt et sa destination avant tout push :

```bash
git status
git branch --show-current
git remote -v
```

Après une tâche testée, sélectionner les fichiers réellement concernés avec `git add` (en indiquant leurs chemins), puis :

```bash
git diff --cached
git commit -m "Message de la tâche"
git log -1 --oneline
```

Recopier les 7 premiers caractères du hash réel dans les journaux. Mettre ensuite à jour les fichiers de suivi et les journaux, les ajouter à Git et créer un commit documentaire distinct. Enfin, exécuter `git push` si le remote est correct.

En fin de niveau, après les tests et la documentation, créer le tag correspondant sur l'état validé :

```bash
git tag niveau-1
git push
git push --tags
```

Adapter le tag à chaque niveau. Ne jamais créer de faux commit ni de faux résultat pour compléter le journal.

## 2. Phase 0 — Préparation

- [x] P00 — Examiner le projet vierge et le kit fourni.
- [x] P01 — Intégrer le kit depuis `sujet/kit-etudiant-bungalows/bungalows-nosy-be/` dans la racine.
  - Reprendre `public/index.php`, `app/views/accueil.php`, `src/`, `data/`, les fichiers SQL, Composer et les modèles Markdown du kit.
  - Préserver `.git/` ; ne pas mélanger le bootstrap vierge avec celui du kit.
  - Choisir les dépendances du kit et conserver son autoload `Bungalows\` vers `src/`.
  - Adapter `.gitignore` pour exclure les bases SQLite, `vendor/`, les secrets et permettre le suivi du lock Composer.
  - Laisser le sujet local si sa publication n'est pas nécessaire.
- [x] P02 — Vérifier PHP, Composer et l'extension pdo_sqlite ; installer les dépendances.
- [x] P03 — Démarrer avec `php -S localhost:8000 -t public`, ouvrir localhost:8000 et vérifier l'accueil, les trois bungalows, le formulaire et les réservations initiales.
- [ ] P04 — Vérifier le dépôt Git public de rendu et son remote (le projet contient déjà .git).
- [x] P05 — Créer `journal/journal-ETU003968.md` et `journal/journal-ia-ETU003968.md` à partir des modèles, remplacer le numéro et indiquer le travail individuel.
- [x] P06 — Initialiser NOTES.md (identité selon consignes, travail individuel, architecture provisoire).
- [ ] P07 — Vérifier le premier push et l'accessibilité du dépôt sans connexion.

| Commit conseillé | Tâches | Hash réel |
|---|---|---|
| Intégration du kit étudiant | P01–P03 | `9cf6854` |
| Initialisation des journaux individuels et du suivi | P05–P06 | `eba2cd7` |

## 3. Niveau 1 — Validation et disponibilité

**Objectif :** POST /devis refuse clairement les demandes invalides ou indisponibles ; sinon affiche « demande acceptable ». Pas encore de réservation effective.

### Liste de réalisation

- [ ] N1.01 — Compléter à la main le tableau des quatre chevauchements et la question 1 dans NOTES.md (proposition rédigée, relecture personnelle à faire).
- [x] N1.02 — R1 : valider les dates réelles et leur format AAAA-MM-JJ, la date d'arrivée non passée et le départ strictement postérieur. Vérification unitaire CLI : 10/10 tests réussis.
- [x] N1.03 — R3 : contrôler la capacité avec adultes + arrondi supérieur(enfants / 2).
- [x] N1.04 — R4 : contrôler au moins un adulte et au maximum 30 nuits ; refuser aussi les nombres négatifs et valeurs non entières.
- [x] N1.05 — Refuser un identifiant de bungalow inexistant ; si une date est invalide, afficher uniquement ce refus. Regrouper les refus durée/adulte/capacité applicables.
- [x] N1.06 — R2 : compter les réservations CONFIRMEE qui se chevauchent avec une requête SQL paramétrée, sans boucle PHP ; inclure les fermetures et prévoir un ID de réservation à ignorer.
- [x] N1.07 — Ajouter POST /devis et transmettre saisie, résultat et messages à la vue. Contrôler la disponibilité seulement après validation. Route exécutée et contrôlée (22/22 tests HTTP).
- [x] N1.08 — Tester tous les cas ci-dessous sur une base de démonstration.
- [ ] N1.09 — Relecture individuelle documentée ; noter la question 2, les cas limites et les difficultés réellement rencontrées.
- [x] N1.10 — Compléter les journaux, pousser les commits, poser et pousser `niveau-1` (tag confirmé sur `e329e3b`).

| Commit conseillé | Tâches | Hash réel |
|---|---|---|
| Validation des dates de séjour | N1.02 | `a29ef16` |
| Contrôle de la durée et de la capacité | N1.03–N1.05 | `64808f9` |
| Vérification des disponibilités | N1.06 | `4adb19c` |
| Intégration et validation du niveau 1 | N1.07–N1.08 | `d4d983d` |

**État :** niveau 1 clôturé sur Git (`niveau-1` = `e329e3b`) ; les rubriques de relecture personnelle restent à confirmer par l’étudiant.

**Commit documentaire R1 :** `a8245c3`.

**Tests rapportés par l’étudiant :** 24/24 validation, 16/16 disponibilité. Les 22 vérifications de `tests/test-devis-http.php` ont toutes réussi (62/62 au total).

### Tests HTTP du niveau 1

- [x] Exécuter `php tests/test-validation.php` (non-régression).
- [x] Exécuter `php tests/test-disponibilite.php` (non-régression).
- [x] Depuis un autre terminal, serveur démarré : `php tests/test-devis-http.php`. Les 15 cas officiels, six scénarios supplémentaires et le contrôle de l'absence de modification des réservations sont inclus.
- [ ] Tester le formulaire manuellement et conserver le résultat réellement observé.
- [x] Compléter les journaux avec le hash réel de l'intégration : `d4d983d`.


## 4. Niveau 2 — Tarification

**Objectif :** un devis détaillé, reproductible et conforme aux montants du sujet.

- [x] N2.01 — R5 : saison calculée pour chaque nuit, bornes incluses (haute 150 %, moyenne 120 %, basse 100 %). Test CLI R5 : 28/28 réussis (`89f391b`).
- [x] N2.02 — R6 : vendredi et samedi à 120 %, multiplicatif avec la saison ; arrondi entier à l'ariary le plus proche. 20/20 tests réussis (`1e3705f`).
- [x] N2.03 — R7 : minimum 5 nuits si une nuit du 24/12 au 01/01 ; sinon 3 si une nuit haute saison ; sinon 1. Après validation, afficher ensemble refus de disponibilité et de séjour minimal s'ils coexistent. 23/23 tests unitaires réussis (`bd6a60f`). Intégration au devis encore à faire (cumul avec R2 à tester alors).
- [x] N2.04 — R8 : remise 10 % dès 7 nuits, 15 % dès 14 nuits. Taux calculé dans Remises.php ; montant de la remise à calculer dans R10. 12/12 tests PHP réussis (`c4aa1b8`).
- [x] N2.05 — R9 : compter en SQL les séjours CONFIRMEE terminés (départ <= date simulée), email normalisé ; fidélité 5 % dès 2 séjours, 8 % dès 5, interdite si une nuit est haute saison. 22/22 tests PHP réussis (`24e1904`).
- [x] N2.06 — R10 : retenir la plus forte remise (durée en cas d'égalité), jamais les cumuler ; arrondi entier. 19/19 tests réussis (`59c41f2`).
- [x] N2.07 — R11 : taxe 2 000 Ar/adulte/nuit sur 7 nuits maximum, hors remise et payée sur place. 14/14 tests réussis (`6488c39`).
- [x] N2.08 — R12 : acompte 30 % du net, arrondi au millier supérieur et plafonné au net ; net entier si arrivée dans moins de 7 jours. 22/22 tests réussis (`8de6153`).
- [x] N2.09 — Compléter POST /devis : nombre de nuits, sous-total, remise type et %, net, taxe, total, acompte, détail par nuit. Conserver les champs de saisie. Route et Devis.php validés : 16/16 en mémoire et 16/16 HTTP (`e1ace44`).
- [x] N2.10 — Vérifier les cas tarifaires et limites ci-dessous ; à ce stade, ne pas présenter une réservation fonctionnelle si le niveau 3 n'est pas disponible.
- [ ] N2.11 — Répondre aux questions 3 et 4, documenter les cas limites, effectuer une autorelecture.
- [x] N2.12 — Compléter les journaux, pousser les commits, poser et pousser `niveau-2` (tag confirmé sur `7ef4902`).

**Tests d’intégration préparés :** `php tests/test-devis-niveau2.php` (SQLite mémoire) et `php tests/test-devis-niveau2.php --http` (serveur local), 16/16 vérifications chacun, réussies. Le test HTTP du niveau 1 a été réexécuté et a obtenu 22/22. Commit de code : `e1ace44`.

**État :** niveau 2 clôturé sur Git : tag `niveau-2` = `7ef4902` ; autorelecture personnelle à confirmer.

### Devis de référence (en Ar)

Reprendre les séjours et clients exacts du tableau A–H du sujet. Date simulée 2026-12-18, sauf G (2027-02-26).

| Cas | Nuits | Sous-total | Remise | Net | Taxe | Total | Acompte | Observé / conforme ? |
|---|---:|---:|---:|---:|---:|---:|---:|---|
| A | 3 | 612000 | 0 | 612000 | 12000 | 624000 | 184000 |Conforme (mémoire + HTTP) |
| B | 7 | 1332000 | 133200 | 1198800 | 28000 | 1226800 | 360000 |Conforme (mémoire + HTTP) |
| C | 7 | 1332000 | 133200 | 1198800 | 28000 | 1226800 | 360000 |Conforme (mémoire + HTTP) |
| D | 5 | 936000 | 74880 | 861120 | 30000 | 891120 | 259000 |Conforme (mémoire + HTTP) |
| D2 | 5 | 936000 | 46800 | 889200 | 20000 | 909200 | 267000 |Conforme (mémoire + HTTP) |
| E | 5 | 1350000 | 0 | 1350000 | 20000 | 1370000 | 405000 |Conforme (mémoire + HTTP) |
| F | 14 | 3700000 | 555000 | 3145000 | 28000 | 3173000 | 944000 |Conforme (mémoire + HTTP) |
| G | 10 | 2600000 | 260000 | 2340000 | 28000 | 2368000 | 2340000 |Conforme (mémoire + HTTP) |
| H | 6 | 1728000 | 0 | 1728000 | 24000 | 1752000 | 519000 |Conforme (mémoire + HTTP) |

Autres vérifications :

- [x] Prix Vanille du jeudi 04/02/2027 : 180 000 Ar.
- [x] Prix Vanille du vendredi 05/02/2027 : 216 000 Ar.
- [x] Prix Vanille du vendredi 16/07/2027 : 324 000 Ar.
- [x] 24–27/12/2027 : refus, cinq nuits minimum.
- [x] 14–16/07/2027 : refus, trois nuits minimum.
- [x] 20–23/12/2027 : accepté.
- [x] Tester les transitions de saison et le passage d'année.
- [x] Tester exactement 7 jours avant l'arrivée et moins de 7 jours.
- [x] Tester un email connu avec majuscules/espaces et des réservations annulées ou futures qui ne comptent pas pour la fidélité.

| Commit conseillé | Tâches | Hash réel |
|---|---|---|
| Calcul des tarifs saisonniers | N2.01 | `89f391b` |
| Gestion des majorations du week-end | N2.02 | `1e3705f` |
| Contrôle des séjours minimaux | N2.03 | `bd6a60f` |
| Calcul des remises de longue durée | N2.04 | `c4aa1b8` |
| Gestion de la fidélité client | N2.05 | `24e1904` |
| Sélection de la remise la plus avantageuse | N2.06 | `59c41f2` |
| Calcul de la taxe de séjour | N2.07 | `6488c39` |
| Calcul des acomptes | N2.08 | `8de6153` |
| Intégration et validation du niveau 2 | N2.09–N2.10 | `e1ace44` |

## 5. Niveau 3 — Réservation sûre et annulation

- [x] N3.01 — Table de décision préparée et commitée avant le code (`5ce29b7`) ; seuils vérifiés par les tests R13/R14.
- [x] N3.02 — R13 : calculer la pénalité sur le net, le remboursement et le reste dû (24/24 tests communs R13/R14 ; `a311e46`).
- [x] N3.03 — R14 : doubler les seuils si la nuit d'arrivée est en haute saison (24/24 tests communs R13/R14 ; `a311e46`).
- [x] N3.04 — Annulation logique implémentée et testée en base (17/17, `6d03b75`). Route POST /annuler/@id ajoutée ; vérification HTTP finale à effectuer (N3.09).
- [x] N3.05 — R15 : implémenter BEGIN IMMEDIATE ; revalider les données, la disponibilité et le devis dans la même transaction que l'insertion ; enregistrer net, taxe, acompte versé.
- [x] N3.06 — Garantir COMMIT ou ROLLBACK dans tous les chemins après ouverture de transaction, même en cas d'exception. Passer la même connexion PDO aux fonctions concernées.
- [x] N3.07 — Ajouter POST /reserver ; ne jamais accepter un prix ni un acompte transmis par le client sans recalcul.
- [x] N3.08 — Écrire concurrence.php : deux connexions SQLite sur un même fichier de test isolé, montrer le défaut sans verrou puis la protection et le refus de la deuxième demande. Ne pas modifier les données utiles du projet.
- [ ] N3.09 — Tester les scénarios ci-dessous et la concurrence réelle du script.
- [ ] N3.10 — Répondre aux questions 5–7 ; documenter la séquence de double réservation, le bogue instructif réellement rencontré et l'autorelecture.
- [ ] N3.11 — Compléter les journaux, pousser les commits, poser et pousser `niveau-3`.

### Tests d'annulation

Les sept cas financiers ci-dessous sont confirmés par les 24/24 tests de calcul (`a311e46`) et les 17/17 tests d'annulation en base (`6d03b75`). Vérification HTTP finale encore à effectuer.

| Cas | Jours avant | Pénalité | Remboursement | Reste dû | Observé / conforme ? |
|---|---:|---:|---:|---:|---|
| Rakoto hors haute saison | 14 | 0 | 137000 | 0 | Calcul et BDD conformes |
| Rakoto hors haute saison | 7 | 136800 | 200 | 0 | Calcul et BDD conformes |
| Rakoto hors haute saison | 5 | 319200 | 0 | 182200 | Calcul et BDD conformes |
| Vanille haute saison | 28 | 0 | 438000 | 0 | Calcul et BDD conformes |
| Vanille haute saison | 13 | 1020600 | 0 | 582600 | Calcul et BDD conformes |
| Vanille haute saison | 4 | 1020600 | 0 | 582600 | Calcul et BDD conformes |
| Vanille haute saison | 3 | 1458000 | 0 | 1020000 | Calcul et BDD conformes |

- [x] Annuler deux fois : deuxième refus (test BDD confirmé).
- [x] Annuler un ID inexistant : refus (test BDD confirmé).
- [x] Annuler le jour du départ ou après : refus (test BDD confirmé).
- [x] Annuler puis réserver le même séjour : accepté si les autres conditions restent valides.
- [x] Deux réservations identiques successives : deuxième refus.
- [x] Les réservations annulées et futures ne comptent pas pour la fidélité.
- [x] Deux connexions concurrentes : preuve sans verrou et preuve avec verrou ; une seule réservation confirmée après protection.
- [x] Vérifier la fermeture de la transaction après succès, refus et exception.

| Commit conseillé | Tâches | Hash réel |
|---|---|---|
| Table de décision des annulations | N3.01 | `5ce29b7` |
| Calcul des pénalités d'annulation | N3.02–N3.03 | `a311e46` |
| Gestion des annulations | N3.04 | `6d03b75` |
| Enregistrement sécurisé des réservations | N3.05–N3.07 | `cfed484`, route `e64c769` |
| Ajout des tests de concurrence | N3.08 | `eec881d` |
| Intégration du niveau 3 | N3.09–N3.10 | `e64c769` ; correction et validation finale à confirmer |

## 6. Bonus — implémentés, tests indépendants réussis

- [x] B01 — Trouver la première arrivée possible pour N nuits libres, sur un horizon d'un an.
- [x] B02 — Afficher la prochaine date libre ou « aucune ».
- [x] B03 — Créer bonus-declencheur.sql, trigger bloquant les INSERT de réservations CONFIRMEE chevauchantes avec CHEVAUCHEMENT.
- [x] B04 — Vérifier avec deux INSERT directs (test isolé).
- [x] B05 — Répondre à la question bonus (rôle du trigger et de BEGIN IMMEDIATE).
- [ ] B06 — Mettre à jour les journaux et pousser les commits.

| Commit conseillé | Tâches | Hash réel |
|---|---|---|
| Recherche des prochaines disponibilités | B01–B02 | `3ce2bf1` ; interface `e64c769` |
| Protection SQL contre les chevauchements | B03–B05 | `fc6a30a` ; activation applicative à revérifier |

### État de la dernière livraison de code

Les règles métier du niveau 3 et les deux bonus ont réussi leurs tests indépendants. Le premier HTTP niveau 3 a donné 10/12 ; les copies obsolètes ont été remplacées et quatre empreintes vérifiées. La réexécution HTTP après correction, son commit, les non-régressions HTTP et la livraison restent à confirmer.

| Script | Résultat attendu | Résultat réel |
|---|---:|---|
| test-annulation-bdd.php | 17/17 | 17/17 (`6d03b75`) |
| test-reservation.php | 11/11 | 11/11 (`cfed484`) |
| concurrence.php | 3/3 | 3/3 (`eec881d`) |
| test-bonus.php | 16/16 | 16/16 (`fc6a30a`) |
| test-niveau3-http.php | 12/12 | 10/12 avant correction ; réexécution à confirmer |

## 7. Tableau de traçabilité R1 à R15

| Règle | Sujet | Tâche | Fichier / méthode réelle | Test réel | Statut |
|---|---|---|---|---|---|
| R1 | Dates | N1.02 | `src/Validation.php` → `Validation::validerDates()` ; `Dates::lire()` | `php tests/test-validation.php` : 10/10 tests réussis | Implémentée et testée au niveau unitaire |
| R2 | Disponibilité | N1.06 | `src/Disponibilite.php` : `estDisponible()` | 16/16 tests de disponibilité (`4adb19c`) | Testée en CLI |
| R3 | Capacité | N1.03 | `src/Validation.php` : `validerDemande()` | 24/24 tests de validation au total (`64808f9`) | Testée en CLI |
| R4 | Durée et adulte | N1.04 | `src/Validation.php` : `validerDemande()` | 24/24 tests de validation au total (`64808f9`) | Testée en CLI |
| R5 | Saisons | N2.01 | `src/Saison.php` : `coefficient()`, `estHaute()` | 28/28 tests R5 | Testée en CLI |
| R6 | Week-end | N2.02 | `src/Tarification.php` : `prixNuit()` | 20/20 tests PHP réussis | Testée en CLI |
| R7 | Séjour minimal | N2.03 | `src/SejourMinimal.php` : `minimum()`, `valider()` | 23/23 tests PHP réussis | Testée en CLI |
| R8 | Longue durée | N2.04 | `src/Remises.php` : `tauxLongueDuree()` | 12/12 tests PHP réussis | Testée en CLI |
| R9 | Fidélité | N2.05 | `src/Fidelite.php` : `nombreSejoursTermines()`, `taux()` | 22/22 tests PHP réussis | Testée en CLI |
| R10 | Remises non cumulables | N2.06 | `src/Remises.php` : `choisir()` | 19/19 tests PHP réussis | Testée en CLI |
| R11 | Taxe | N2.07 | `src/TaxeSejour.php` : `calculer()` | 14/14 tests PHP réussis | Testée en CLI |
| R12 | Acompte | N2.08 | `src/Acompte.php` : `calculer()` | 22/22 tests PHP réussis | Testée en CLI |
| R13 | Pénalité | N3.02 | `src/Annulation.php` : `calculer()` | 24/24 tests communs R13/R14 | Calcul et annulation en base testés ; HTTP final à vérifier |
| R14 | Haute saison à l'annulation | N3.03 | `src/Annulation.php` : `calculer()` et `Saison::estHaute()` | 24/24 tests communs R13/R14 | Calcul et annulation en base testés ; HTTP final à vérifier |
| R15 | Transaction | N3.05–N3.08 | `src/Reservation.php` : enregistrer ; `concurrence.php` | 11/11 réservation ; 3/3 concurrence | Testée ; vérification HTTP finale à confirmer |

## 8. Suivi documentaire

| Document | Quand le modifier | Contenu à tenir à jour |
|---|---|---|
| NOTES.md | Conception, décisions, fin de niveau | Travail individuel, architecture, 5 cas limites minimum, table d'annulation, questions 1–7, bogue réel, bonus éventuel |
| Journal de bord | Après chaque commit de tâche | Date/heure réelle, niveau, tâche, hash réel, jeu d'essai, remarque, autorelecture, tags |
| Journal IA | À chaque usage important | Outil/modèle utilisé, demande, réponse retenue/modifiée/rejetée, modifications, vérification, hash, bilan personnel |
| README.md | Initialisation et livraison | Installation, démarrage, lancement des tests et du script de concurrence |
| Ce suivi | Après une tâche vérifiée | Cases, résultats, hashes, règles et état du rendu |

Comme le travail est individuel, documenter les autorelectures au lieu d'inventer des relectures croisées. Confirmer cette adaptation avec l'enseignant.

### Cas limites à examiner dans NOTES.md

Exemples proposés, à documenter après vérification effective (au moins cinq) :

- Départ et arrivée le même jour pour deux séjours.
- Date impossible (30 février).
- Capacité avec nombre impair d'enfants.
- Séjour de 30 nuits exactement et de 31 nuits.
- Nuit de changement de saison ou de changement d'année.
- Acompte à exactement 7 jours de l'arrivée.
- Annulation aux seuils exacts de pénalité.
- Échec d'une réservation pendant une transaction concurrente.

## 9. Livraison finale

- [ ] Toutes les règles obligatoires R1 à R15 sont testées et tracées.
- [ ] Les quatre routes attendues fonctionnent.
- [ ] Le code métier se trouve dans src/ ; les routes restent courtes.
- [x] concurrence.php est présent, reproductible et documenté.
- [ ] NOTES.md contient toutes les rubriques et réponses obligatoires.
- [ ] Les deux journaux individuels sont complets, sans données inventées, avec hashes vérifiables.
- [ ] Captures présentes : un devis, un refus, une réservation et une annulation.
- [ ] README.md permet de démarrer sur une copie propre.
- [ ] Aucun secret, aucune donnée personnelle réelle ni base SQLite générée n'est commité.
- [ ] Les bonus réalisés, le cas échéant, sont vérifiés.
- [ ] Les tags niveau-1, niveau-2 et niveau-3 sont visibles en ligne.

- [ ] Tous les commits et les dernières modifications documentaires sont poussés avant la clôture.
- [ ] Le dépôt public s’ouvre en navigation privée.
- [ ] Je sais expliquer les règles, les classes, les calculs et la transaction.

**URL du dépôt de rendu :** https://github.com/misaina07/exam-flight (branche niveau3 ; visibilité finale à confirmer).

**Commit final :** à compléter après correction HTTP et clôture des documents.

**Bilan confirmé :** 325 contrôles réussis sur les séries entièrement validées ; 10/12 HTTP niveau 3 avant correction, résultat après correction à renseigner.
