<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Sejour
{
    public static function devis(PDO $db, array $saisie, string $jour): array
    {
        $arrivee = Dates::lire($saisie['arrivee']);
        $depart = Dates::lire($saisie['depart']);
        if (!$arrivee || !$depart) {
            return self::reponse(['Les dates doivent être de vraies dates au format AAAA-MM-JJ.'], $saisie);
        }

        $erreurs = [];
        if ($saisie['arrivee'] < $jour) $erreurs[] = 'L’arrivée ne peut pas être dans le passé.';
        if ($saisie['depart'] <= $saisie['arrivee']) $erreurs[] = 'Le départ doit être après l’arrivée.';

        // R4
        $nuits = Dates::ecartJours($saisie['arrivee'], $saisie['depart']);
        if ($saisie['depart'] > $saisie['arrivee'] && $nuits > 30) {
            $erreurs[] = 'Le séjour ne peut pas dépasser 30 nuits.';
        }
        if ($saisie['adultes'] < 1) $erreurs[] = 'Il faut au moins un adulte.';

        // R3
        $requete = $db->prepare('SELECT capacite FROM bungalow WHERE id = ?');
        $requete->execute([$saisie['id_bungalow']]);
        $capacite = $requete->fetchColumn();
        if ($capacite === false) {
            $erreurs[] = 'Ce bungalow n’existe pas.';
        } elseif ($saisie['adultes'] + intdiv($saisie['enfants'] + 1, 2) > (int) $capacite) {
            $erreurs[] = 'La capacité du bungalow est dépassée.';
        }

        // R2
        if (!$erreurs) {
            $sql = "SELECT
                (SELECT COUNT(*) FROM reservation
                 WHERE id_bungalow = ? AND statut = 'CONFIRMEE'
                   AND arrivee < ? AND depart > ?)
                +
                (SELECT COUNT(*) FROM fermeture
                 WHERE id_bungalow = ? AND debut < ? AND fin > ?)";
            $requete = $db->prepare($sql);
            $requete->execute([
                $saisie['id_bungalow'], $saisie['depart'], $saisie['arrivee'],
                $saisie['id_bungalow'], $saisie['depart'], $saisie['arrivee'],
            ]);

            if ((int) $requete->fetchColumn() > 0) {
                $erreurs[] = 'Le bungalow est occupé à ces dates.';
            }
        }

        return self::reponse($erreurs, $saisie);
    }

    private static function reponse(array $erreurs, array $saisie): array
    {
        return [
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => $erreurs ? [] : [['Résultat', 'Demande acceptable']],
                'detail' => [],
                'reservable' => false,
            ],
        ];
    }


    public static function reserver(array $saisie): array
    {
        return [
            'saisie' => $saisie,
            'message' => ['type' => 'erreur', 'texte' => 'Le traitement de la réservation sera ajouté à l’étape correspondante.'],
        ];
    }

    public static function annuler(int $id): array
    {
        return [
            'message' => ['type' => 'erreur', 'texte' => "Le traitement de l’annulation n’est pas défini ici (réservation n°$id)."],
        ];
    }
}
