<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Sejour
{
    public static function devis(PDO $db, array $saisie, string $jour, ?int $ignorerId = null): array
    {
        $erreurs = self::valider($db, $saisie, $jour);
        if ($erreurs) {
            return ['saisie' => $saisie, 'resultat' => self::refus($erreurs)];
        }

        // R2 et R7 sont tous les deux contrôlés pour afficher les deux refus si nécessaire.
        $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
        $minimum = Tarif::nuitsMinimales($nuits);
        if (count($nuits) < $minimum) {
            $erreurs[] = "Il faut au moins $minimum nuit(s) pour ces dates.";
        }
        if (!self::estDisponible($db, $saisie, $ignorerId)) {
            $erreurs[] = 'Le bungalow est occupé à ces dates.';
        }
        if ($erreurs) {
            return ['saisie' => $saisie, 'resultat' => self::refus($erreurs)];
        }

        return ['saisie' => $saisie, 'resultat' => self::calculer($db, $saisie, $jour)];
    }

    private static function valider(PDO $db, array $saisie, string $jour): array
    {
        // R1 
        $arrivee = Dates::lire($saisie['arrivee']);
        $depart = Dates::lire($saisie['depart']);
        if (!$arrivee || !$depart) {
            return ['Les dates doivent être de vraies dates au format AAAA-MM-JJ.'];
        }
        if (!Dates::lire($jour)) return ['La date du jour est invalide.'];

        $erreurs = [];
        if ($saisie['arrivee'] < $jour) $erreurs[] = 'L’arrivée ne peut pas être dans le passé.';
        if ($saisie['depart'] <= $saisie['arrivee']) $erreurs[] = 'Le départ doit être après l’arrivée.';

        // R4 
        $nuits = Dates::ecartJours($saisie['arrivee'], $saisie['depart']);
        if ($saisie['depart'] > $saisie['arrivee'] && $nuits > 30) {
            $erreurs[] = 'Le séjour ne peut pas dépasser 30 nuits.';
        }
        if ($saisie['adultes'] < 1) $erreurs[] = 'Il faut au moins un adulte.';
        if ($saisie['enfants'] < 0) $erreurs[] = 'Le nombre d’enfants est invalide.';

        // R3 
        $bungalow = $db->prepare('SELECT capacite FROM bungalow WHERE id = ?');
        $bungalow->execute([$saisie['id_bungalow']]);
        $capacite = $bungalow->fetchColumn();
        if ($capacite === false) {
            $erreurs[] = 'Ce bungalow n’existe pas.';
        } elseif ($saisie['adultes'] + intdiv($saisie['enfants'] + 1, 2) > (int) $capacite) {
            $erreurs[] = 'La capacité du bungalow est dépassée.';
        }
        return $erreurs;
    }

    private static function estDisponible(PDO $db, array $saisie, ?int $ignorerId): bool
    {
        $sql = "SELECT
            (SELECT COUNT(*) FROM reservation
             WHERE id_bungalow = ? AND statut = 'CONFIRMEE'
               AND arrivee < ? AND depart > ? AND (? IS NULL OR id <> ?))
            +
            (SELECT COUNT(*) FROM fermeture
             WHERE id_bungalow = ? AND debut < ? AND fin > ?)";
        $requete = $db->prepare($sql);
        $requete->execute([
            $saisie['id_bungalow'], $saisie['depart'], $saisie['arrivee'], $ignorerId, $ignorerId,
            $saisie['id_bungalow'], $saisie['depart'], $saisie['arrivee'],
        ]);

        return (int) $requete->fetchColumn() === 0;
    }

    private static function refus(array $erreurs): array
    {
        return ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false];
    }

    private static function calculer(PDO $db, array $saisie, string $jour): array
    {
        $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);

        $requete = $db->prepare('SELECT prix_base FROM bungalow WHERE id = ?');
        $requete->execute([$saisie['id_bungalow']]);
        $prixBase = (int) $requete->fetchColumn();

        $detail = [];
        $sousTotal = 0;
        foreach ($nuits as $nuit) {
            $prix = Tarif::prixNuit($prixBase, $nuit);
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
        }

        $sejoursTermines = Clients::compterSejoursTermines($saisie['email'], $jour);
        $remise = Tarif::remiseRetenue($sousTotal, $nuits, $sejoursTermines);
        $net = $sousTotal - $remise['montant'];
        $taxe = Tarif::taxeSejour($saisie['adultes'], count($nuits));
        $acompte = Tarif::acompte($net, $saisie['arrivee'], $jour);

        $libelleRemise = $remise['pourcentage'] === 0
            ? 'Remise'
            : 'Remise ' . $remise['type'] . ' (' . $remise['pourcentage'] . '%)';

        return [
            'erreurs' => [],
            'lignes' => [
                ['Nombre de nuits', (string) count($nuits)],
                ['Sous-total', $sousTotal],
                [$libelleRemise, $remise['montant']],
                ['Net', $net],
                ['Taxe de séjour', $taxe],
                ['Total', $net + $taxe],
                ['Acompte', $acompte],
            ],
            'detail' => $detail,
            'reservable' => true,
            'net' => $net,
            'taxe' => $taxe,
            'acompte' => $acompte,
        ];
    }
}
