<?php

declare(strict_types=1);

namespace App;

final class Annulation
{
    public static function pourcentage(int $ecart): ?int
    {
        if ($ecart < 0) {
            return null;
        }
        if ($ecart >= 7) {
            return 100;
        }
        if ($ecart >= 3) {
            return 50;
        }
        return 0;
    }
}