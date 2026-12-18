<?php
declare(strict_types=1);
namespace App;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class Validation
{
    public static function r1(string $client, string $menu, string $couverts, array $codesMenus): ?string
    {
        $longueur = mb_strlen(trim($client), 'UTF-8');
        if ($longueur < 1 || $longueur > 40) {
            return 'R1 : le nom du client doit compter de 1 à 40 caractères.';
        }

        if (!preg_match('/^\d+$/', $couverts) || (int) $couverts < 1 || (int) $couverts > 50) {
            return 'R1 : le nombre de couverts par jour doit etre un entier de 1 à 50.';
        }

        if (!in_array($menu, $codesMenus, true)) {
            return "R1 : le menu « $menu » n'existe pas.";
        }

        return null;
    }

    public static function r2(string $dateDebut, string $dateFin): ?string
    {
        $debut = self::lireDate($dateDebut);
        $fin = self::lireDate($dateFin);

        if ($debut === null || $fin === null) {
            return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister réellement.';
        }

        if ($fin < $debut) {
            return 'R2 : la date de fin ne peut pas être avant la date de début.';
        }

        // Premier et dernier jour compris : on ajoute 1 à l'écart en jours.
        $duree = $debut->diff($fin)->days + 1;
        if ($duree > 5) {
            return "R2 : la réservation dure $duree jours, le maximum est de 5.";
        }

        return null;
    }

    public static function lireDate(string $valeur): ?DateTimeImmutable
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valeur, $morceaux)) {
            return null;
        }

        if (!checkdate((int) $morceaux[2], (int) $morceaux[3], (int) $morceaux[1])) {
            return null;
        }

        return DateTimeImmutable::createFromFormat('!Y-m-d', $valeur, new DateTimeZone('UTC')) ?: null;
    }
    
    public static function r3(string $dateJour, string $dateDebut): ?string
    {
        $jour = self::lireDate($dateJour);
        $debut = self::lireDate($dateDebut);

        if ($jour === null || $debut === null) {
            return 'R3 : la date du jour ou la date de début est invalide.';
        }

        $ecart = (int) $jour->diff($debut)->format('%r%a');
        if ($ecart < 2) {
            return 'R3 : le premier jour doit tomber au moins 2 jours après la date du jour.';
        }

        return null;
    }

    
    public static function r4(PDO $pdo, string $dateDebut, string $dateFin, int $couverts): ?string
    {
        $debut = self::lireDate($dateDebut);
        $fin = self::lireDate($dateFin);

        if ($debut === null || $fin === null) {
            return 'R4 : les dates de la période sont invalides.';
        }
        
        $requete = $pdo->prepare(
            "SELECT COALESCE(SUM(CAST(couverts AS INTEGER)), 0)
             FROM reservations
             WHERE statut = 'confirmee'
               AND date_debut <= :jour
               AND date_fin >= :jour"
        );

        for ($jour = $debut; $jour <= $fin; $jour = $jour->modify('+1 day')) {
            $libelle = $jour->format('Y-m-d');

            $requete->execute([':jour' => $libelle]);
            $dejaReserves = (int) $requete->fetchColumn();

            if ($dejaReserves + $couverts > 120) {
                $disponibles = max(0, 120 - $dejaReserves);
                return "R4 : le $libelle, il ne reste que $disponibles couvert(s) disponible(s).";
            }
        }

        return null;
    }
}