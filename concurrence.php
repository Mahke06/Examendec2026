<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Reservation;
use Bungalows\Sejour;

function ouvrirConnexion(string $fichier): PDO
{
    $db = new PDO('sqlite:' . $fichier);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 0');
    return $db;
}

function inserer(PDO $db, array $saisie, array $devis, string $jour): void
{
    $sql = 'INSERT INTO reservation
        (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, cree_le)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
    $requete = $db->prepare($sql);
    $requete->execute([
        $saisie['id_bungalow'], $saisie['nom_client'], $saisie['email'],
        $saisie['arrivee'], $saisie['depart'], $saisie['adultes'], $saisie['enfants'],
        $devis['net'], $devis['taxe'], $devis['acompte'], $jour,
    ]);
}

$fichier = tempnam(sys_get_temp_dir(), 'bungalows-concurrence-');
$connexionA = null;
$connexionB = null;
$verrouA = false;
$echec = false;

try {
    $connexionA = ouvrirConnexion($fichier);
    $connexionA->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $connexionA->exec(file_get_contents(__DIR__ . '/seed.sql'));
    $connexionB = ouvrirConnexion($fichier);

    $jour = date('Y-m-d');
    $demande = [
        'id_bungalow' => 1,
        'nom_client' => 'Test concurrence',
        'email' => 'concurrence@example.mg',
        'arrivee' => '2030-02-10',
        'depart' => '2030-02-12',
        'adultes' => 1,
        'enfants' => 0,
    ];

    // Sans verrou : les deux connexions vérifient avant qu'aucune n'insère.
    $devisA = Sejour::devis($connexionA, $demande, $jour)['resultat'];
    $devisB = Sejour::devis($connexionB, $demande, $jour)['resultat'];
    if ($devisA['erreurs'] || $devisB['erreurs']) {
        throw new RuntimeException('La demande de démonstration devrait être disponible.');
    }

    inserer($connexionA, $demande, $devisA, $jour);
    inserer($connexionB, $demande, $devisB, $jour);
    $nombre = (int) $connexionA->query("SELECT COUNT(*) FROM reservation WHERE email='concurrence@example.mg'")->fetchColumn();
    echo "Sans verrou : les deux vérifications passent et $nombre réservations identiques sont insérées.\n";

    // Avec verrou : A vérifie et insère pendant que B tente de réserver aussi.
    $demande['email'] = 'concurrence-verrou@example.mg';
    $connexionA->exec('BEGIN IMMEDIATE');
    $verrouA = true;
    $devis = Sejour::devis($connexionA, $demande, $jour)['resultat'];
    if ($devis['erreurs']) {
        $connexionA->exec('ROLLBACK');
        $verrouA = false;
        throw new RuntimeException('La seconde demande de démonstration devrait être disponible.');
    }

    inserer($connexionA, $demande, $devis, $jour);
    $reponseB = Reservation::creer($connexionB, $demande, $jour);
    $connexionA->exec('COMMIT');
    $verrouA = false;

    echo 'Avec BEGIN IMMEDIATE : deuxième demande refusée — '
        . ($reponseB['message']['texte'] ?? 'aucun message') . "\n";
} catch (Throwable $e) {
    if ($verrouA) {
        try { $connexionA->exec('ROLLBACK'); } catch (Throwable) { }
    }
    fwrite(STDERR, 'Erreur : ' . $e->getMessage() . "\n");
    $echec = true;
} finally {
    $connexionA = null;
    $connexionB = null;
    if (is_string($fichier) && file_exists($fichier)) unlink($fichier);
}

if ($echec) exit(1);
