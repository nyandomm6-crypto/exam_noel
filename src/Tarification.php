<?php
declare(strict_types=1);

namespace Bungalows;

use DateTimeImmutable;
use InvalidArgumentException;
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

    public static function prixNuit(int $prixBase, string $nuit): int
    {
        if ($prixBase < 0) {
            throw new InvalidArgumentException('Le prix de base ne peut pas être négatif.');
        }

        $date = self::dateNuit($nuit);
        $coefficientSaison = self::coefficientSaison($date);
        $jourSemaine = (int) $date->format('N');
        $coefficientWeekEnd = $jourSemaine === 5 || $jourSemaine === 6 ? 120 : 100;

        return intdiv(($prixBase * $coefficientSaison * $coefficientWeekEnd) + 5000, 10000);
    }

    public static function detailNuits(int $prixBase, string $arrivee, string $depart): array
    {
        $dateArrivee = self::dateNuit($arrivee);
        $dateDepart = self::dateNuit($depart);
        if ($dateDepart <= $dateArrivee) {
            throw new InvalidArgumentException('Le départ doit être après l’arrivée.');
        }

        $nuits = Dates::nuits($arrivee, $depart);
        $detail = [];
        $sousTotal = 0;

        foreach ($nuits as $nuit) {
            $prix = self::prixNuit($prixBase, $nuit);
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
        }

        return [
            'detail' => $detail,
            'nuits' => $nuits,
            'nbNuits' => \count($nuits),
            'sousTotal' => $sousTotal,
        ];
    }

    private static function dateNuit(string $nuit): DateTimeImmutable
    {
        $date = Dates::lire($nuit);
        if ($date === null) {
            throw new InvalidArgumentException('La date doit être une vraie date au format AAAA-MM-JJ.');
        }

        return $date;
    }

    private static function coefficientSaison(DateTimeImmutable $date): int
    {
        $mois = (int) $date->format('n');
        $jour = (int) $date->format('j');

        if (
            ($mois === 7 && $jour >= 15)
            || $mois === 8
            || ($mois === 9 && $jour <= 15)
            || ($mois === 12 && $jour >= 15)
            || ($mois === 1 && $jour <= 5)
        ) {
            return 150;
        }

        if (
            $mois === 5
            || $mois === 6
            || ($mois === 7 && $jour <= 14)
            || ($mois === 9 && $jour >= 16)
            || $mois === 10
            || $mois === 11
        ) {
            return 120;
        }

        return 100;
    }

    public static function contientHauteSaison(array $nuits): bool
    {
        foreach ($nuits as $nuit) {
            if (!\is_string($nuit)) {
                throw new InvalidArgumentException('Chaque nuit doit être une date au format AAAA-MM-JJ.');
            }

            if (self::coefficientSaison(self::dateNuit($nuit)) === 150) {
                return true;
            }
        }

        return false;
    }

    public static function erreurSejourMinimal(string $arrivee, string $depart): ?string
    {
        $dateArrivee = self::dateNuit($arrivee);
        $dateDepart = self::dateNuit($depart);
        if ($dateDepart <= $dateArrivee) {
            throw new InvalidArgumentException('Le départ doit être après l’arrivée.');
        }

        $nuits = Dates::nuits($arrivee, $depart);
        $sejourNoel = false;
        foreach ($nuits as $nuit) {
            $date = self::dateNuit($nuit);
            $mois = (int) $date->format('n');
            $jour = (int) $date->format('j');
            if (($mois === 12 && $jour >= 24) || ($mois === 1 && $jour === 1)) {
                $sejourNoel = true;
                break;
            }
        }

        if ($sejourNoel) {
            return \count($nuits) < 5
                ? 'Le séjour doit durer au moins 5 nuits entre le 24 décembre et le 1er janvier.'
                : null;
        }

        if (self::contientHauteSaison($nuits) && \count($nuits) < 3) {
            return 'Le séjour doit durer au moins 3 nuits en haute saison.';
        }

        return null;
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
