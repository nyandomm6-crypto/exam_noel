<?php

declare(strict_types=1);

namespace Bungalows;

final class DemandeValidator
{
    public function erreurs(array $demande, ?int $capacite, string $jour): array
    {
        $arrivee = Dates::lire((string) ($demande['arrivee'] ?? ''));
        $depart = Dates::lire((string) ($demande['depart'] ?? ''));

        if ($arrivee === null || $depart === null) {
            return ['Les dates doivent être de vraies dates au format AAAA-MM-JJ.'];
        }

        $dateDuJour = Dates::lire($jour);
        if ($dateDuJour === null) {
            return ['La date du jour doit être une vraie date au format AAAA-MM-JJ.'];
        }

        $erreurs = [];

        if ($arrivee < $dateDuJour) {
            $erreurs[] = "L'arrivée ne peut pas être dans le passé.";
        }

        $sejourValide = $depart > $arrivee;
        if (!$sejourValide) {
            $erreurs[] = "Le départ doit être strictement après l'arrivée.";
        } elseif ($arrivee->diff($depart)->days > 30) {
            $erreurs[] = 'Un séjour ne peut pas dépasser 30 nuits.';
        }

        $adultes = $this->entier($demande['adultes'] ?? null);
        $enfants = $this->entier($demande['enfants'] ?? null);

        if ($adultes === null) {
            $erreurs[] = 'Le nombre d’adultes doit être un entier.';
        } elseif ($adultes < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }

        if ($enfants === null) {
            $erreurs[] = 'Le nombre d’enfants doit être un entier.';
        } elseif ($enfants < 0) {
            $erreurs[] = 'Le nombre d’enfants ne peut pas être négatif.';
        }

        if ($capacite === null) {
            $erreurs[] = 'Bungalow inexistant.';
        } elseif ($adultes !== null && $enfants !== null && $adultes >= 0 && $enfants >= 0) {
            $placesOccupees = $adultes + intdiv($enfants + 1, 2);
            if ($placesOccupees > $capacite) {
                $erreurs[] = 'La capacité du bungalow est dépassée.';
            }
        }

        return $erreurs;
    }

    private function entier(mixed $valeur): ?int
    {
        if (\is_int($valeur)) {
            return $valeur;
        }

        if (!\is_string($valeur)) {
            return null;
        }

        $entier = filter_var($valeur, FILTER_VALIDATE_INT);
        return $entier === false ? null : $entier;
    }
}
