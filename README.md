# Bungalows de Nosy Be

TP Flight PHP / SQLite — ETU003968, travail individuel. Le sujet se trouve dans `sujet/tp-etudiant.md`.

## Démarrage

Prérequis : PHP 8.1 ou supérieur, extension pdo_sqlite, Composer. Paiements simulés uniquement.

```powershell
composer install
php -S localhost:8000 -t public
```

Ouvrir http://localhost:8000. La base `data/bungalows.sqlite` est initialisée au premier accès avec `schema.sql` et `seed.sql`. Le déclencheur du bonus B est installé automatiquement si absent. Pour repartir à zéro, arrêter le serveur et sauvegarder/déplacer la base avant de redémarrer. Ne jamais committer le fichier SQLite généré.

## Fonctionnalités

- Devis R1–R12, détail nuit par nuit, dates simulées.
- Réservation R15 : recalcul côté serveur, transaction BEGIN IMMEDIATE, insertion du net, taxe et acompte.
- Annulation logique R13/R14 : pénalité, remboursement, reste dû, conservation de l'historique.
- Bonus A : première arrivée avec N nuits libres sur un horizon d'un an (disponibilité seule, indépendamment du minimum de séjour).
- Bonus B : trigger SQLite `bonus-declencheur.sql` qui protège les INSERT confirmés. La preuve R15 n'utilise pas ce trigger.

Il s'agit d'un simulateur pédagogique local, pas d'un service commercial avec authentification ou paiement réel.

## Tests

Depuis la racine du dépôt (sans serveur) :

```powershell
php tests/test-validation.php
php tests/test-disponibilite.php
php tests/test-saison.php
php tests/test-tarification.php
php tests/test-sejour-minimal.php
php tests/test-remise-duree.php
php tests/test-fidelite.php
php tests/test-choix-remise.php
php tests/test-taxe-sejour.php
php tests/test-acompte.php
php tests/test-devis-niveau2.php
php tests/test-annulation-calcul.php
php tests/test-annulation-bdd.php
php tests/test-reservation.php
php concurrence.php
php tests/test-bonus.php
php tests/test-niveau3-http.php
```

Le dernier script démarre automatiquement un serveur sur un port libre et utilise une base temporaire (variable serveur BUNGALOWS_DB_PATH). Il ne touche pas à la base de démonstration. Le script concurrence.php crée un fichier temporaire sans trigger bonus et reproduit le défaut sans verrou avant de vérifier deux appels concurrents à la méthode protégée.

Les anciens tests HTTP de devis peuvent aussi être réexécutés sur une base de démonstration neuve, dans un terminal pendant que le serveur écoute sur localhost:8000 :

```powershell
php tests/test-devis-http.php
php tests/test-devis-niveau2.php --http
```

Le bouton Réserver est maintenant attendu sur un devis accepté, mais un devis ne modifie toujours aucune réservation.

## Livraison

Voir NOTES.md, SUIVI_TP.md et journal/journal-ETU003968.md. Compléter les résultats et hashes réels, capturer un devis, un refus, une réservation et une annulation. Déclarer l'assistance IA conformément au sujet. Vérifier que la branche de rendu et les tags niveau-1, niveau-2, niveau-3 sont visibles en ligne.
