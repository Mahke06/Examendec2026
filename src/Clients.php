<?php
declare(strict_types=1);

namespace Bungalows;

final class Clients
{
    public static function compterSejoursTermines(string $courriel, string $aujourdhui): int
    {
        $db = Base::ouvrir();
        $requete = $db->prepare("SELECT COUNT(*) FROM reservation
        WHERE lower(trim(email)) = lower(trim(:courriel)) AND statut = 'CONFIRMEE'
        AND depart <= :aujourdhui");

        $requete->execute([
            ':courriel'   => trim($courriel),
            ':aujourdhui' => $aujourdhui,
        ]);

        return (int) $requete->fetchColumn();
    }
}
