<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

final class Reservation
{
    public static function creer(PDO $db, array $saisie, string $jour): array
    {
        $transactionOuverte = false;

        try {
            $db->exec('BEGIN IMMEDIATE');
            $transactionOuverte = true;

            $reponse = Sejour::devis($db, $saisie, $jour);
            $devis = $reponse['resultat'];

            if ($devis['erreurs']) {
                $db->exec('ROLLBACK');
                $transactionOuverte = false;
                return $reponse;
            }

            $requete = $db->prepare('INSERT INTO reservation
                (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                 net, taxe, verse, cree_le)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $requete->execute([
                $saisie['id_bungalow'], $saisie['nom_client'], $saisie['email'],
                $saisie['arrivee'], $saisie['depart'], $saisie['adultes'], $saisie['enfants'],
                $devis['net'], $devis['taxe'], $devis['acompte'], $jour,
            ]);

            $id = (int) $db->lastInsertId();
            $db->exec('COMMIT');
            $transactionOuverte = false;

            return ['message' => [
                'type' => 'ok',
                'texte' => 'Réservation n°' . $id . ' confirmée. Acompte versé : '
                    . number_format($devis['acompte'], 0, ',', ' ') . ' Ar.',
            ]];
        } catch (Throwable) {
            if ($transactionOuverte) {
                try { $db->exec('ROLLBACK'); } catch (Throwable) { }
            }

            return ['saisie' => $saisie, 'message' => [
                'type' => 'erreur',
                'texte' => 'Réservation impossible : le bungalow est occupé ou une erreur est survenue.',
            ]];
        }
    }
}
