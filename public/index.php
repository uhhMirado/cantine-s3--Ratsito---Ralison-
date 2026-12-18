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

function afficherAccueil(?string $message, string $type, array $saisie, string $dateJour): void
{
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
}

Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data;
    $pdo = Database::connexion();

    $saisie = [
        'client' => trim((string) $donnees->client),
        'menu' => (string) $donnees->menu,
        'couverts' => (string) $donnees->couverts,
        'date_debut' => (string) $donnees->date_debut,
        'date_fin' => (string) $donnees->date_fin,
    ];
    $dateJour = (string) $donnees->date_jour;

    $requete = $pdo->prepare(
        'INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :date_debut, :date_fin, 0, :statut, :date_reservation)'
    );
    $requete->execute([
        ':client' => $saisie['client'],
        ':menu' => $saisie['menu'],
        ':couverts' => $saisie['couverts'],
        ':date_debut' => $saisie['date_debut'],
        ':date_fin' => $saisie['date_fin'],
        ':statut' => 'confirmee',
        ':date_reservation' => $dateJour,
    ]);

    $numero = $pdo->lastInsertId();
    afficherAccueil("Réservation n° $numero enregistrée.", 'succes', [], $dateJour);
});

Flight::start();
