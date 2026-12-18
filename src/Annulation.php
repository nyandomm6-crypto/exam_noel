<?php

declare(strict_types=1);

namespace Bungalows;

use DomainException;
use InvalidArgumentException;
use PDO;

final class Annulation
{
    public static function calculerPenalite(int $net, string $arrivee, string $jour): array
    {
        if ($net < 0) {
            throw new InvalidArgumentException('Le net ne peut pas être négatif.');
        }

        if (Dates::lire($arrivee) === null || Dates::lire($jour) === null) {
            throw new InvalidArgumentException('La date d’arrivée et le jour d’annulation doivent être de vraies dates au format AAAA-MM-JJ.');
        }

        $joursAvantArrivee = Dates::ecartJours($jour, $arrivee);
        $hauteSaison = Tarification::contientHauteSaison([$arrivee]);
        $seuilSansPenalite = $hauteSaison ? 28 : 14;
        $seuilPenaliteTrente = $hauteSaison ? 14 : 7;
        $seuilPenaliteSoixanteDix = $hauteSaison ? 4 : 2;

        if ($joursAvantArrivee >= $seuilSansPenalite) {
            $pourcentage = 0;
        } elseif ($joursAvantArrivee >= $seuilPenaliteTrente) {
            $pourcentage = 30;
        } elseif ($joursAvantArrivee >= $seuilPenaliteSoixanteDix) {
            $pourcentage = 70;
        } else {
            $pourcentage = 100;
        }

        return [
            'pourcentage' => $pourcentage,
            'penalite' => intdiv($net * $pourcentage + 50, 100),
        ];
    }


     public static function annuler(PDO $db, int $idReservation, string $jour): array
    {
        if ($idReservation <= 0) {
            throw new InvalidArgumentException('Le numéro de réservation doit être positif.');
        }
        if (Dates::lire($jour) === null) {
            throw new InvalidArgumentException('Le jour d’annulation doit être une vraie date au format AAAA-MM-JJ.');
        }

        $requete = $db->prepare('SELECT * FROM reservation WHERE id = :id');
        $requete->execute(['id' => $idReservation]);
        $reservation = $requete->fetch(PDO::FETCH_ASSOC);

        if ($reservation === false) {
            throw new DomainException('Cette réservation est inconnue.');
        }
        if ($reservation['statut'] !== 'CONFIRMEE') {
            throw new DomainException('Cette réservation est déjà annulée.');
        }
        if (Dates::lire((string) $reservation['depart']) === null) {
            throw new InvalidArgumentException('La date de départ enregistrée est invalide.');
        }
        if ($jour >= $reservation['depart']) {
            throw new DomainException('Une réservation ne peut pas être annulée le jour du départ ou après celui-ci.');
        }

        $calcul = self::calculerPenalite((int) $reservation['net'], (string) $reservation['arrivee'], $jour);
        $verse = (int) $reservation['verse'];
        $remboursement = max(0, $verse - $calcul['penalite']);
        $resteDu = max(0, $calcul['penalite'] - $verse);

        $miseAJour = $db->prepare(
            'UPDATE reservation
             SET statut = :statut, penalite = :penalite, remboursement = :remboursement, annulee_le = :annulee_le
             WHERE id = :id AND statut = :statut_confirmee'
        );
        $miseAJour->execute([
            'statut' => 'ANNULEE',
            'penalite' => $calcul['penalite'],
            'remboursement' => $remboursement,
            'annulee_le' => $jour,
            'id' => $idReservation,
            'statut_confirmee' => 'CONFIRMEE',
        ]);

        if ($miseAJour->rowCount() !== 1) {
            throw new DomainException('Cette réservation a déjà été annulée.');
        }

        return [
            'id' => $idReservation,
            'pourcentage' => $calcul['pourcentage'],
            'penalite' => $calcul['penalite'],
            'remboursement' => $remboursement,
            'resteDu' => $resteDu,
        ];
    }

}
