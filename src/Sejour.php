<?php
declare(strict_types=1);

namespace Bungalows;

final class Sejour
{
    public static function devis(array $saisie): array
    {
        return [
            'saisie' => $saisie,
            'resultat' => ['erreurs' => [], 'lignes' => [], 'detail' => [], 'reservable' => false],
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
