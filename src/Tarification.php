<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Tarification
{


    public static function remiseLongueDuree(int $sousTotal, int $nbNuits): array
    {
        $pourcentage = 0;
        if ($nbNuits >= 14) {
            $pourcentage = 15;
        } elseif ($nbNuits >= 7) {
            $pourcentage = 10;
        }

        // arrondi a l'ariary le plus proche (0,5 vers le haut)
        $montant = intdiv(($sousTotal * $pourcentage) + 50, 100);

        return [
            'type' => $pourcentage > 0 ? 'longue duree' : 'aucune',
            'pourcentage' => $pourcentage,
            'montant' => $montant,
        ];
    }

    /**
     * R9 : nombre de sejours termines du client.
     * Sejour termine = reservation CONFIRMEE dont le depart <= jour.
     * Le client est identifie par son email (majuscules/espaces ignores).
     */
    public static function nbSejoursTermines(PDO $db, string $email, string $jour): int
    {
        $sql = 'SELECT COUNT(*) AS nb
                FROM reservation
                WHERE statut = :statut
                  AND depart <= :jour
                  AND LOWER(TRIM(email)) = LOWER(TRIM(:email))';

        $stmt = $db->prepare($sql);
        $stmt->execute([
            'statut' => 'CONFIRMEE',
            'jour' => $jour,
            'email' => $email,
        ]);

        $ligne = $stmt->fetch();

        return (int) $ligne['nb'];
    }

    /**
     * R9 : remise de fidelite.
     * 5% si >= 2 sejours termines, 8% si >= 5.
     * Non applicable si au moins une nuit du sejour est en haute saison.
     */
    public static function remiseFidelite(PDO $db, string $email, string $jour, int $sousTotal, bool $contientHauteSaison): array
    {
        // R9 : non applicable si au moins une nuit est en haute saison
        if ($contientHauteSaison) {
            return [
                'type' => 'fidelite (non applicable)',
                'pourcentage' => 0,
                'montant' => 0,
                'applicable' => false,
            ];
        }

        $nb = self::nbSejoursTermines($db, $email, $jour);

        $pourcentage = 0;
        if ($nb >= 5) {
            $pourcentage = 8;
        } elseif ($nb >= 2) {
            $pourcentage = 5;
        }

        $montant = intdiv(($sousTotal * $pourcentage) + 50, 100);

        return [
            'type' => $pourcentage > 0 ? 'fidelite' : 'aucune',
            'pourcentage' => $pourcentage,
            'montant' => $montant,
            'applicable' => true,
            'nbSejoursTermines' => $nb,
        ];
    }


    public static function choisirRemise(array $longueDuree, array $fidelite): array
    {
        $pctLongue = (int) ($longueDuree['pourcentage'] ?? 0);
        $pctFidelite = (int) ($fidelite['pourcentage'] ?? 0);

        // si la fidelite est plus forte, on la prend
        // sinon on garde la longue duree (meme en cas d'egalite)
        if ($pctFidelite > $pctLongue) {
            return $fidelite;
        }

        return $longueDuree;
    }


    public static function taxeSejour(int $adultes, int $nbNuits): int
    {
        $nuitsTaxees = $nbNuits;
        if ($nuitsTaxees > 7) {
            $nuitsTaxees = 7;
        }

        return $adultes * 2000 * $nuitsTaxees;
    }


    public static function calculerAcompte(int $net, string $arrivee, string $jour): int
    {
        if (Dates::ecartJours($jour, $arrivee) < 7) {
            return $net;
        }

        $acompte = intdiv(($net * 30) + 99_999, 100_000) * 1000;

        return min($acompte, $net);
    }
}
