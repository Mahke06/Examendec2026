<?php
declare(strict_types=1);

namespace Bungalows;
final class Tarif
{
    /** Renvoie le pourcentage saisonnier d'une date: 100, 120 ou 150. */
    public static function saison(string $date): int
    {
        $moisjour = substr($date, 5);

        if (($moisjour >= '07-15' && $moisjour <= '09-15') || $moisjour >= '12-15' || $moisjour <= '01-05') {
            return 150;
        }

        if (($moisjour >= '05-01' && $moisjour <= '07-14') || ($moisjour >= '09-16' && $moisjour <= '11-30')) {
            return 120;
        }

        return 100;
    }
}
