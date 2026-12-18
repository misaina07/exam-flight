# Notes du TP — Bungalows de Nosy Be

**Étudiant :** à compléter  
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
| `src/Validation.php` | Concerne la validation des dates de séjour selon R1 via `Validation::validerDates()` ; la classe est préparée pour accueillir ultérieurement les méthodes liées à R3 et R4, sans les implémenter actuellement |

## Cas limites repérés (au moins 5)

Ces cas ont été vérifiés par `tests/test-validation.php` avec 10/10 tests réussis.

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

## Table de décision de l'annulation

À compléter avant toute implémentation de l'annulation.

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. à compléter
2. à compléter
3. à compléter
4. à compléter
5. à compléter
6. à compléter
7. à compléter

## Question bonus

À compléter uniquement si le bonus est réalisé.

## Bogue le plus instructif

Aucun bogue rencontré n'est déclaré à ce stade.

- Symptômes : à compléter seulement après un bogue réellement rencontré.
- Cause : à compléter seulement après un bogue réellement rencontré.
- Correction : à compléter seulement après un bogue réellement rencontré.
- Test de vérification : à compléter seulement après un bogue réellement rencontré.
- Hash du commit : à compléter seulement après un bogue réellement rencontré.
