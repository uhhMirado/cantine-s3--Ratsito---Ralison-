<?php
declare(strict_types=1);
namespace App;
use DateTimeImmutable;
use DateTimeZone;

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

    private static function lireDate(string $valeur): ?DateTimeImmutable
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valeur, $morceaux)) {
            return null;
        }

        if (!checkdate((int) $morceaux[2], (int) $morceaux[3], (int) $morceaux[1])) {
            return null;
        }

        return DateTimeImmutable::createFromFormat('!Y-m-d', $valeur, new DateTimeZone('UTC')) ?: null;
    }
}