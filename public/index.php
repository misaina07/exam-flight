<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Validation;
use Bungalows\Disponibilite;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = [], ?PDO $db = null): void
{
    $db ??= Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/**
 * Préserve les valeurs textuelles reçues, sans convertir les nombres en int.
 * Un champ non scalaire ou contenant un caractère NUL est considéré invalide.
 */
function champTexte(mixed $valeur): string
{
    if (!is_string($valeur) && !is_int($valeur) && !is_float($valeur)) {
        return '';
    }
    $texte = (string) $valeur;
    return str_contains($texte, "\0") ? '' : $texte;
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => champTexte($d->id_bungalow),
        'nom_client' => champTexte($d->nom_client),
        'email' => champTexte($d->email),
        'arrivee' => champTexte($d->arrivee),
        'depart' => champTexte($d->depart),
        'adultes' => champTexte($d->adultes),
        'enfants' => champTexte($d->enfants),
    ];
}

/** Le jour réel n'est utilisé que si aucune date simulée n'est fournie. */
function jourDuFormulaire(): string
{
    $requete = Flight::request();
    $jour = $requete->data->jour;
    if ($jour === null) {
        $jour = $requete->query->jour;
    }
    return $jour === null ? date('Y-m-d') : champTexte($jour);
}

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function (): void {
    $db = Base::ouvrir();
    $saisie = demande();
    $jour = jourDuFormulaire();

    $erreurs = (new Validation())->validerDemande(
        $db,
        $saisie['id_bungalow'],
        $saisie['arrivee'],
        $saisie['depart'],
        $jour,
        $saisie['adultes'],
        $saisie['enfants']
    );

    if ($erreurs === [] && !(new Disponibilite())->estDisponible(
        $db,
        $saisie['id_bungalow'],
        $saisie['arrivee'],
        $saisie['depart']
    )) {
        $erreurs[] = 'Le bungalow est occupé ou fermé pour les dates demandées.';
    }

    page([
        'jour' => $jour,
        'saisie' => $saisie,
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => [],
            'detail' => [],
            'reservable' => false,
        ],
        'message' => $erreurs === []
            ? ['type' => 'ok', 'texte' => 'Demande acceptable']
            : ['type' => 'erreur', 'texte' => 'Demande refusée'],
    ], $db);
});

// À AJOUTER AUX NIVEAUX SUIVANTS :
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::start();
