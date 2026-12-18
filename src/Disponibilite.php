<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{

    public static function estLibre(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorerReservationId = null
    ): bool {
        $sql = 'SELECT COUNT(*) AS nb_conflits FROM (
            SELECT id
            FROM reservation
            WHERE id_bungalow = :id_bungalow_res
              AND statut = :statut
              AND arrivee < :depart_res
              AND depart > :arrivee_res
              AND (:ignorer_id_1 IS NULL OR id != :ignorer_id_2)

            UNION ALL

            SELECT id
            FROM fermeture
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
            'ignorer_id_1' => $ignorerReservationId,
            'ignorer_id_2' => $ignorerReservationId,
            'id_bungalow_ferm' => $idBungalow,
            'depart_ferm' => $depart,
            'arrivee_ferm' => $arrivee,
        ]);

        $ligne = $stmt->fetch();

        return ((int) $ligne['nb_conflits']) === 0;
    }
}
