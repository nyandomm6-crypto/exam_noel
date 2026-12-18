<?php
declare(strict_types=1);

namespace Bungalows;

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
}
