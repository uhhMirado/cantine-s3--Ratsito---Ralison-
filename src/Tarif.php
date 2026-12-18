<?php

declare(strict_types=1);

namespace App;

final class Tarif
{
    
    public static function calculer(int $prixCouvert, int $couverts, int $nbJours, int $ecart): int
    {
        $repas = $couverts * $nbJours;
        $base = $repas * $prixCouvert;                         // R5 : prix de base

        $montant = $base;
        if ($ecart >= 2 && $ecart <= 4) {                      // R5 : majoration express de 10 %
            $montant += intdiv($base, 10);
        }

        if ($repas >= 100) {                                   // R6 : remise de 10 % sur le montant majore
            $montant -= intdiv($montant, 10);
        }

        return intdiv($montant + 99, 100) * 100;               // R7 : arrondi à la centaine superieure
    }

    
    public static function nbJours(string $dateDebut, string $dateFin): int
    {
        return Validation::lireDate($dateFin)->diff(Validation::lireDate($dateDebut))->days + 1;
    }

    public static function ecart(string $dateJour, string $dateDebut): int
    {
        return (int) Validation::lireDate($dateJour)->diff(Validation::lireDate($dateDebut))->format('%r%a');
    }
}