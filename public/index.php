<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

function dateValide($date)
{
    $dateObjet = DateTime::createFromFormat('!Y-m-d', $date);

    if ($dateObjet === false) {
        return false;
    }

    return $dateObjet->format('Y-m-d') === $date;
}

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).



Flight::route('POST /reserver', function () {

    $pdo = Database::connexion();
    $client = trim($_POST['client'] ?? '');
    $couverts = $_POST['couverts'] ?? '';
    $menu = $_POST['menu'] ?? '';
    $dateDebut = $_POST['date_debut'] ?? '';
    $dateFin = $_POST['date_fin'] ?? '';
    $dateJour = $_POST['date_jour'] ?? '2026-03-02';

    $message = null;
    $type = 'succes';


    if (strlen($client) < 1 || strlen($client) > 40) {

        $message = 'R1 : Le nom doit contenir entre 1 et 40 caractères.';
        $type = 'erreur';
    } elseif (
        filter_var($couverts, FILTER_VALIDATE_INT) === false
        || (int) $couverts < 1
        || (int) $couverts > 50
    ) {

        $message = 'R1 : Le nombre de couverts doit être un entier entre 1 et 50.';
        $type = 'erreur';
    } else {

        $requete = $pdo->prepare(
            'SELECT COUNT(*) FROM menus WHERE code = ?'
        );

        $requete->execute([$menu]);

        $menuExiste = $requete->fetchColumn();

        if ($menuExiste == 0) {

            $message = 'R1 : Le menu sélectionné n’existe pas.';
            $type = 'erreur';
        }
    }
    if ($message === null) {
        if (!dateValide($dateDebut) || !dateValide($dateFin)) {

            $message = 'R2 : Les dates doivent être valides.';
            $type = 'erreur';
        } elseif ($dateFin < $dateDebut) {

            $message = 'R2 : La date de fin doit être supérieure ou égale à la date de début.';
            $type = 'erreur';
        } else {

            $date1 = new DateTime($dateDebut);
            $date2 = new DateTime($dateFin);

            $duree = $date1->diff($date2)->days + 1;

            if ($duree > 5) {

                $message = 'R2 : La réservation ne peut pas dépasser 5 jours.';
                $type = 'erreur';
            }
        }
    }
    if ($message === null) {

        if (!dateValide($dateJour)) {

            $message = 'R3 : La date du jour est incorrecte.';
            $type = 'erreur';
        } else {

            $dateMinimum = new DateTime($dateJour);
            $dateMinimum->modify('+2 days');

            if ($dateDebut < $dateMinimum->format('Y-m-d')) {

                $message = 'R3 : La date de début doit être au moins deux jours après la date du jour.';
                $type = 'erreur';
            }
        }
    }

    Flight::render('accueil', [
        'reservations' => $pdo->query(
            'SELECT * FROM reservations ORDER BY date_debut, id'
        )->fetchAll(),

        'menus' => $pdo->query(
            'SELECT code, libelle, prix FROM menus ORDER BY prix'
        )->fetchAll(),

        'message' => $message,
        'type' => $type,

        'saisie' => [
            'client' => $client,
            'menu' => $menu,
            'couverts' => $couverts,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
            'dateJour' => $dateJour
        ],
    ]);
});


Flight::start();
