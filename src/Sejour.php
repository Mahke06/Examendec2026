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

    public static function annuler(PDO $db, int $id, string $jour): array
    {
        $select = $db->prepare('SELECT * FROM reservation WHERE id = ?');
        $select->execute([$id]);
        $reservation = $select->fetch();

        $hauteSaison = Tarif::saison($reservation['arrivee']) === 150;
        $joursAvant = Dates::ecartJours($jour, $reservation['arrivee']);
        if ($hauteSaison) {
            $taux = $joursAvant >= 28 ? 0 : ($joursAvant >= 14 ? 30 : ($joursAvant >= 4 ? 70 : 100));
        } else {
            $taux = $joursAvant >= 14 ? 0 : ($joursAvant >= 7 ? 30 : ($joursAvant >= 2 ? 70 : 100));
        }

        $penalite = intdiv((int) $reservation['net'] * $taux + 50, 100);
        $remboursement = max(0, (int) $reservation['verse'] - $penalite);
        $resteDu = max(0, $penalite - (int) $reservation['verse']);

        $update = $db->prepare("UPDATE reservation
            SET statut='ANNULEE', penalite=?, remboursement=?, annulee_le=?
            WHERE id=? AND statut='CONFIRMEE'");
        $update->execute([$penalite, $remboursement, $jour, $id]);

        return [
            'message' => [
                'type' => 'ok',
                'texte' => 'Annulation enregistrée. Pénalité : ' . number_format($penalite, 0, ',', ' ')
                    . ' Ar, remboursement : ' . number_format($remboursement, 0, ',', ' ')
                    . ' Ar, reste dû : ' . number_format($resteDu, 0, ',', ' ') . ' Ar.',
            ],
        ];
    }

    private static function messageErreur(string $texte): array
    {
        return ['message' => ['type' => 'erreur', 'texte' => $texte]];
    }
}
