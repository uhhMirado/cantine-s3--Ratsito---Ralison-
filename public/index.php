<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Validation;
use App\Tarif;
use App\Annulation;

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

    $codesMenus = $pdo->query('SELECT code FROM menus')->fetchAll(PDO::FETCH_COLUMN);

    // Ordre fixe : R1, R2, R3, R4. Le premier refus s'affiche seul.
    $erreur = Validation::r1($saisie['client'], $saisie['menu'], $saisie['couverts'], $codesMenus)
        ?? Validation::r2($saisie['date_debut'], $saisie['date_fin'])
        ?? Validation::r3($dateJour, $saisie['date_debut'])
        ?? Validation::r4($pdo, $saisie['date_debut'], $saisie['date_fin'], (int) $saisie['couverts']);

    if ($erreur !== null) {
        afficherAccueil($erreur, 'erreur', $saisie, $dateJour);
        return;
    }

    // R5, R6, R7 : calcul du montant.
    $requetePrix = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
    $requetePrix->execute([':code' => $saisie['menu']]);
    $prixCouvert = (int) $requetePrix->fetchColumn();

    $montant = Tarif::calculer(
        $prixCouvert,
        (int) $saisie['couverts'],
        Tarif::nbJours($saisie['date_debut'], $saisie['date_fin']),
        Tarif::ecart($dateJour, $saisie['date_debut'])
    );

    $requete = $pdo->prepare(
        'INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :date_debut, :date_fin, :montant, :statut, :date_reservation)'
    );
    $requete->execute([
        ':client' => $saisie['client'],
        ':menu' => $saisie['menu'],
        ':couverts' => $saisie['couverts'],
        ':date_debut' => $saisie['date_debut'],
        ':date_fin' => $saisie['date_fin'],
        ':montant' => $montant,
        ':statut' => 'confirmee',
        ':date_reservation' => $dateJour,
    ]);

    $numero = $pdo->lastInsertId();
    $montantAr = number_format($montant, 0, '', ' ') . ' Ar';
    afficherAccueil("Réservation n° $numero enregistrée : montant $montantAr.", 'succes', [], $dateJour);
});

Flight::route('POST /annuler/@id', function ($id) {
    $id = (int) $id;
    $dateJour = (string) Flight::request()->data->date_jour;
    $pdo = Database::connexion();

    $requete = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
    $requete->execute([':id' => $id]);
    $reservation = $requete->fetch(PDO::FETCH_ASSOC);

    if ($reservation === false) {
        afficherAccueil("R8 : la réservation n° $id est inconnue.", 'erreur', [], $dateJour);
        return;
    }

    if ($reservation['statut'] === 'annulee') {
        afficherAccueil("R8 : la réservation n° $id est déjà annulée.", 'erreur', [], $dateJour);
        return;
    }

    if (Validation::lireDate($dateJour) === null) {
        afficherAccueil('R8 : la date du jour est invalide.', 'erreur', [], $dateJour);
        return;
    }

    $ecart = Tarif::ecart($dateJour, $reservation['date_debut']);
    $pourcentage = Annulation::pourcentage($ecart);

    if ($pourcentage === null) {
        afficherAccueil("R8 : la réservation n° $id a déjà commencé, annulation refusée.", 'erreur', [], $dateJour);
        return;
    }

    // Division entière : le remboursement ne contient jamais de décimales.
    $remboursement = intdiv((int) $reservation['montant'] * $pourcentage, 100);

    // Le montant d'origine n'est pas modifié : on change seulement le statut et le remboursement.
    $miseAJour = $pdo->prepare(
        "UPDATE reservations
         SET statut = 'annulee', date_annulation = :jour, remboursement = :remboursement
         WHERE id = :id"
    );
    $miseAJour->execute([
        ':jour' => $dateJour,
        ':remboursement' => $remboursement,
        ':id' => $id,
    ]);
    $montantAr = number_format($remboursement, 0, '', ' ') . ' Ar';
    afficherAccueil(
        "Réservation n° $id annulée : remboursement de $montantAr ($pourcentage %).",
        'succes',
        [],
        $dateJour
    );
});
Flight::start();
