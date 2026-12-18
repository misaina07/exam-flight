<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Devis;
use Bungalows\GestionAnnulation;
use Bungalows\Reservation;
use Bungalows\ProchaineDisponibilite;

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
        'recherche' => [],
        'recherche_effectuee' => false,
        'prochaine' => null,
        'erreur_recherche' => null,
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

    $resultat = Devis::calculer($db, $saisie, $jour);

    page([
        'jour' => $jour,
        'saisie' => $saisie,
        'resultat' => $resultat,
        'message' => $resultat['erreurs'] === []
            ? ['type' => 'ok', 'texte' => 'Demande acceptable']
            : ['type' => 'erreur', 'texte' => 'Demande refusée'],
    ], $db);
});

Flight::route('POST /annuler/@id', function ($id): void {
    $db = Base::ouvrir();
    $jour = jourDuFormulaire();
    try {
        $calcul = GestionAnnulation::annuler($db, champTexte($id), $jour);
        page([
            'jour' => $jour,
            'message' => ['type' => 'ok', 'texte' => 'Réservation annulée.'],
            'resultat' => [
                'erreurs' => [],
                'lignes' => [
                    ['Pénalité (' . $calcul['taux'] . ' %)', $calcul['penalite']],
                    ['Remboursement', $calcul['remboursement']],
                    ['Reste dû', $calcul['reste_du']],
                ],
                'detail' => [],
                'reservable' => false,
            ],
        ], $db);
    } catch (DomainException $e) {
        page(['jour' => $jour, 'message' => ['type' => 'erreur', 'texte' => $e->getMessage()]], $db);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        page(['jour'=>$jour,'message'=>['type'=>'erreur','texte'=>'Annulation impossible. Réessayez.']], $db);
    }
});

Flight::route('POST /reserver', function (): void {
    $db = Base::ouvrir();
    $saisie = demande();
    $jour = jourDuFormulaire();
    try {
        $r = Reservation::enregistrer($db, $saisie, $jour);
        page(['jour'=>$jour, 'saisie'=>$saisie, 'resultat'=>$r,
            'message'=>$r['id'] !== null
                ? ['type'=>'ok','texte'=>'Réservation confirmée n° ' . $r['id'] . ' — acompte versé.']
                : ['type'=>'erreur','texte'=>'Réservation refusée.']], $db);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        page(['jour'=>$jour,'saisie'=>$saisie,
            'message'=>['type'=>'erreur','texte'=>'Enregistrement impossible. Réessayez.']], $db);
    }
});

Flight::route('POST /disponibilite', function (): void {
    $db = Base::ouvrir();
    $d = Flight::request()->data;
    $recherche = ['id_bungalow'=>champTexte($d->id_bungalow),
        'nuits'=>champTexte($d->nuits),'debut'=>champTexte($d->debut)];
    try {
        $date = ProchaineDisponibilite::chercher($db, $recherche['id_bungalow'], $recherche['nuits'], $recherche['debut']);
        page(['recherche'=>$recherche,'recherche_effectuee'=>true,'prochaine'=>$date], $db);
    } catch (DomainException $e) {
        page(['recherche'=>$recherche,'erreur_recherche'=>$e->getMessage()], $db);
    }
});

Flight::start();
