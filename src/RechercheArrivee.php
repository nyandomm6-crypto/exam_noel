<?php

declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;
use PDO;

/** Bonus A : premiere date d'arrivee ou N nuits consecutives sont libres. */
final class RechercheArrivee
{
    private const HORIZON = 365;

    public static function prochaineArriveeLibre(
        PDO $db,
        int $idBungalow,
        int $nuits,
        string $debutRecherche,
        string $jour
    ): ?string {
        if ($idBungalow <= 0) {
            throw new InvalidArgumentException('Le bungalow doit etre indiqué.');
        }
        if ($nuits < 1) {
            throw new InvalidArgumentException('Le nombre de nuits doit etre au moins 1.');
        }
        if (Dates::lire($debutRecherche) === null || Dates::lire($jour) === null) {
            throw new InvalidArgumentException('Les dates doivent etre au format AAAA-MM-JJ.');
        }
        if ($debutRecherche < $jour) {
            throw new InvalidArgumentException('La recherche ne peut pas commencer avant le jour simulé.');
        }

        $finHorizon = Dates::ajouter($debutRecherche, self::HORIZON);
        for ($date = $debutRecherche; $date < $finHorizon; $date = Dates::ajouter($date, 1)) {
            $depart = Dates::ajouter($date, $nuits);
            if (Disponibilite::estLibre($db, $idBungalow, $date, $depart)) {
                return $date;
            }
        }

        return null;
    }
}
