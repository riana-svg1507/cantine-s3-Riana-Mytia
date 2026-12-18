<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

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
            'couverts' => $couverts
        ],

        'dateJour' => $_POST['date_jour'] ?? '2026-03-02'
    ]);
});


Flight::start();
