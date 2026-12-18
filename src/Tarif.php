<?php
declare(strict_types=1);

namespace Bungalows;

use DateTimeImmutable;

final class Tarif
{
    private const TAXE_PAR_ADULTE = 2000;
    private const NUITS_TAXEES = 7;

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

    /** R7  */
    public static function nuitsMinimales(array $nuits): int
    {
        $hauteSaison = false;

        foreach ($nuits as $nuit) {
            $moisjour = substr($nuit, 5);

            if ($moisjour >= '12-24' || $moisjour <= '01-01') {
                return 5;
            }

            if (static::saison($nuit) === 150) {
                $hauteSaison = true;
            }
        }
        if ($hauteSaison) {
            return 3;
        }
        return 1;
    }

    /** R8  */
    public static function pourcentageLongueDuree(int $nombreNuits): int
    {
        if ($nombreNuits >= 14) {
            return 15;
        }
        if ($nombreNuits >= 7) {
            return 10;
        }
        return 0;
    }

    public static function montantRemise(int $sousTotal, int $pourcentage): int
    {
        return intdiv($sousTotal * $pourcentage + 50, 100);
    }


    /** R9  */
    public static function contientHauteSaison(array $nuits): bool
    {
        foreach ($nuits as $nuit) {
            if (static::saison($nuit) === 150) {
                return true;
            }
        }
        return false;
    }

    public static function pourcentageFidelite(array $nuits, int $sejoursTermines): int
    {
        if (static::contientHauteSaison($nuits)) {
            return 0;
        }
        if ($sejoursTermines >= 5) {
            return 8;
        }
        if ($sejoursTermines >= 2) {
            return 5;
        }
        return 0;
    }

    /** R10 */
    public static function remiseRetenue(int $sousTotal, array $nuits, int $sejoursTermines): array
    {
        $pourcentageDuree = static::pourcentageLongueDuree(count($nuits));
        $pourcentageFidelite = static::pourcentageFidelite($nuits, $sejoursTermines);

        if ($pourcentageFidelite > $pourcentageDuree) {
            $type = 'fidélité';
            $pourcentage = $pourcentageFidelite;

        } elseif ($pourcentageDuree > 0) {
            $type = 'longue durée';
            $pourcentage = $pourcentageDuree;
            
        } else {
            $type = 'aucune';
            $pourcentage = 0;
        }

        return [
            'type' => $type,
            'pourcentage' => $pourcentage,
            'montant' => static::montantRemise($sousTotal, $pourcentage),
        ];
    }

    /** R11 */
    public static function taxeSejour(int $adultes, int $nombreNuits): int
    {
        return static::TAXE_PAR_ADULTE * $adultes * min($nombreNuits, static::NUITS_TAXEES);
    }

    /** R12  */
    public static function acompte(int $net, string $arrivee, string $aujourdhui): int
    {
        if (Dates::ecartJours($aujourdhui, $arrivee) < 7) {
            return $net;
        }

        return min($net, intdiv($net * 30 + 99999, 100000) * 1000);
    }
}
