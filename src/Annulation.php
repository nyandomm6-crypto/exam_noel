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

}
