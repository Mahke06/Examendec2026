<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Règles R13 et R14 : pénalités d'annulation. */
final class Annulation
{
    public static function traiter(PDO $db, int $id, string $jour): array
    {
        $requete = $db->prepare('SELECT * FROM reservation WHERE id = ?');
        $requete->execute([$id]);
        $reservation = $requete->fetch();

        if (!$reservation) return self::erreur('Réservation inconnue.');
        if ($reservation['statut'] !== 'CONFIRMEE') return self::erreur('Cette réservation est déjà annulée.');
        if (!Dates::lire($jour)) return self::erreur('La date d’annulation est invalide.');
        if ($jour >= $reservation['depart']) return self::erreur('Le séjour est déjà terminé.');

        $joursAvant = Dates::ecartJours($jour, $reservation['arrivee']);
        $hauteSaison = Tarif::saison($reservation['arrivee']) === 150;
        $taux = self::taux($joursAvant, $hauteSaison);

        $penalite = intdiv((int) $reservation['net'] * $taux + 50, 100);
        $remboursement = max(0, (int) $reservation['verse'] - $penalite);
        $resteDu = max(0, $penalite - (int) $reservation['verse']);

        $update = $db->prepare("UPDATE reservation
            SET statut = 'ANNULEE', penalite = ?, remboursement = ?, annulee_le = ?
            WHERE id = ? AND statut = 'CONFIRMEE'");
        $update->execute([$penalite, $remboursement, $jour, $id]);

        return ['message' => [
            'type' => 'ok',
            'texte' => 'Annulation enregistrée. Pénalité : ' . self::argent($penalite)
                . ', remboursement : ' . self::argent($remboursement)
                . ', reste dû : ' . self::argent($resteDu) . '.',
        ]];
    }

    private static function taux(int $joursAvant, bool $hauteSaison): int
    {
        if ($hauteSaison) {
            if ($joursAvant >= 28) return 0;
            if ($joursAvant >= 14) return 30;
            if ($joursAvant >= 4) return 70;
            return 100;
        }

        if ($joursAvant >= 14) return 0;
        if ($joursAvant >= 7) return 30;
        if ($joursAvant >= 2) return 70;
        return 100;
    }

    private static function erreur(string $texte): array
    {
        return ['message' => ['type' => 'erreur', 'texte' => $texte]];
    }

    private static function argent(int $montant): string
    {
        return number_format($montant, 0, ',', ' ') . ' Ar';
    }
}
