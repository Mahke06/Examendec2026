<?php
declare(strict_types=1);

namespace Bungalows;

final class Sejour
{
    public static function devis(array $saisie, string $jour): array
    {
        $arrivee = Dates::lire($saisie['arrivee']);
        $depart = Dates::lire($saisie['depart']);
        $erreurs = [];

        if (!$arrivee || !$depart) {
            $erreurs[] = 'Les deux dates sont de vraies dates au format AAAA-MM-JJ';
        } else {
            if ($saisie['arrivee'] < $jour) {
                $erreurs[] = 'L’arrivée ne peut pas être dans le passé.';
            }
            if ($saisie['depart'] <= $saisie['arrivee']) {
                $erreurs[] = 'Le départ doit être strictement après l’arrivée.';
            }
        }

        return [
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => $erreurs ? [] : [['Résultat', 'Dates valides']],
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
