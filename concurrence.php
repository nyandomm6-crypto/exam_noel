<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

\Bungalows\Base::ouvrir(); // cree la base si besoin

$chemin = __DIR__ . '/data/bungalows.sqlite';

function ouvrir(string $chemin): PDO
{
    $db = new PDO('sqlite:' . $chemin);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 0');
    return $db;
}

function conflits(PDO $db, int $idBungalow, string $arrivee, string $depart): int
{
    $sql = 'SELECT COUNT(*) AS nb_conflits FROM (
        SELECT id FROM reservation
        WHERE id_bungalow = :id_bungalow_res
          AND statut = :statut
          AND arrivee < :depart_res
          AND depart > :arrivee_res
        UNION ALL
        SELECT id FROM fermeture
        WHERE id_bungalow = :id_bungalow_ferm
          AND debut < :depart_ferm
          AND fin > :arrivee_ferm
    ) AS conflits';

    $stmt = $db->prepare($sql);
    $stmt->execute([
        'id_bungalow_res' => $idBungalow,
        'statut' => 'CONFIRMEE',
        'depart_res' => $depart,
        'arrivee_res' => $arrivee,
        'id_bungalow_ferm' => $idBungalow,
        'depart_ferm' => $depart,
        'arrivee_ferm' => $arrivee,
    ]);

    return (int) $stmt->fetchColumn();
}

function inserer(PDO $db, int $idBungalow, string $arrivee, string $depart, string $nom): void
{
    $stmt = $db->prepare(
        'INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
         VALUES (:id_bungalow, :nom_client, :email, :arrivee, :depart, 2, 0, :statut, 100000, 0, 30000, :cree_le)'
    );
    $stmt->execute([
        'id_bungalow' => $idBungalow,
        'nom_client' => $nom,
        'email' => 'concurrence@exemple.mg',
        'arrivee' => $arrivee,
        'depart' => $depart,
        'statut' => 'CONFIRMEE',
        'cree_le' => '2026-12-18',
    ]);
}

function compterTest(PDO $db, int $idBungalow, string $arrivee, string $depart): int
{
    $stmt = $db->prepare(
        'SELECT COUNT(*) FROM reservation
         WHERE id_bungalow = :id_bungalow AND arrivee = :arrivee AND depart = :depart AND email = :email AND statut = :statut'
    );
    $stmt->execute([
        'id_bungalow' => $idBungalow,
        'arrivee' => $arrivee,
        'depart' => $depart,
        'email' => 'concurrence@exemple.mg',
        'statut' => 'CONFIRMEE',
    ]);

    return (int) $stmt->fetchColumn();
}

function nettoyer(PDO $db, int $idBungalow, string $arrivee, string $depart): void
{
    $stmt = $db->prepare(
        'DELETE FROM reservation WHERE id_bungalow = :id_bungalow AND arrivee = :arrivee AND depart = :depart AND email = :email'
    );
    $stmt->execute([
        'id_bungalow' => $idBungalow,
        'arrivee' => $arrivee,
        'depart' => $depart,
        'email' => 'concurrence@exemple.mg',
    ]);
}

$idBungalow = 2; // Vanille
$arrivee = '2028-05-01';
$depart = '2028-05-03';

// 2 connexions sur le meme fichier SQLite
$conn1 = ouvrir($chemin);
$conn2 = ouvrir($chemin);

nettoyer($conn1, $idBungalow, $arrivee, $depart);

echo "=== (a) SANS verrou : double reservation possible ===\n";
$conflits1 = conflits($conn1, $idBungalow, $arrivee, $depart);
$conflits2 = conflits($conn2, $idBungalow, $arrivee, $depart);
echo "Connexion 1 voit conflits = $conflits1\n";
echo "Connexion 2 voit conflits = $conflits2\n";

if ($conflits1 === 0) {
    inserer($conn1, $idBungalow, $arrivee, $depart, 'Client 1 (sans verrou)');
    echo "Connexion 1 insere la reservation\n";
}
if ($conflits2 === 0) {
    inserer($conn2, $idBungalow, $arrivee, $depart, 'Client 2 (sans verrou)');
    echo "Connexion 2 insere la reservation\n";
}

$totalA = compterTest($conn1, $idBungalow, $arrivee, $depart);
echo "Reservations inserees pour la meme periode : $totalA\n";
echo ($totalA > 1 ? "=> PROBLEME : double reservation\n" : "=> pas de doublon\n");

nettoyer($conn1, $idBungalow, $arrivee, $depart);

echo "\n=== (b) AVEC BEGIN IMMEDIATE : la 2e est refusee ===\n";
$conn1->exec('BEGIN IMMEDIATE');
echo "Connexion 1 : BEGIN IMMEDIATE (verrou pris)\n";

$conflits1 = conflits($conn1, $idBungalow, $arrivee, $depart);
echo "Connexion 1 voit conflits = $conflits1\n";
if ($conflits1 === 0) {
    inserer($conn1, $idBungalow, $arrivee, $depart, 'Client 1 (protege)');
    echo "Connexion 1 insere la reservation (pas encore commit)\n";
}

try {
    echo "Connexion 2 tente BEGIN IMMEDIATE...\n";
    $conn2->exec('BEGIN IMMEDIATE');
    $conflits2 = conflits($conn2, $idBungalow, $arrivee, $depart);
    if ($conflits2 === 0) {
        inserer($conn2, $idBungalow, $arrivee, $depart, 'Client 2 (protege)');
        $conn2->exec('COMMIT');
        echo "Connexion 2 a insere (inattendu)\n";
    } else {
        $conn2->exec('ROLLBACK');
        echo "Connexion 2 refusee : bungalow occupe\n";
    }
} catch (PDOException $e) {
    echo "Connexion 2 refusee : " . $e->getMessage() . "\n";
}

$conn1->exec('COMMIT');
echo "Connexion 1 : COMMIT\n";

$totalB = compterTest($conn1, $idBungalow, $arrivee, $depart);
echo "Reservations inserees pour la meme periode : $totalB\n";
echo ($totalB === 1 ? "=> OK : une seule reservation\n" : "=> resultat inattendu\n");

nettoyer($conn1, $idBungalow, $arrivee, $depart);
echo "\nNettoyage fait.\n";
