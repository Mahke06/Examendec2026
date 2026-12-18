<?php
declare(strict_types=1);

namespace Bungalows;

use DateTimeImmutable;

final class Tarif
{
    /** R5 */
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

    /** R6 */
    public static function weekend(string $date): int
    {
        $jourSemaine = (int) (new DateTimeImmutable($date))->format('N');
        if ($jourSemaine === 5 || $jourSemaine === 6) {
            return 120;
        }
        return 100;
    }

    public static function prixNuit(int $base, string $date): int
    {
        return intdiv($base * static::saison($date) * static::weekend($date) + 5000, 10000);
    }
}
