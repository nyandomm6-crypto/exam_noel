<?php

declare(strict_types=1);

namespace Bungalows\Controller;

use Bungalows\Base;
use Bungalows\DemandeValidator;
use Bungalows\Disponibilite;
use Bungalows\Models\Reservation;
use Bungalows\Tarification;
use PDO;

class ReservationController
{
    private PDO $db;
    private Reservation $reservationModel;

    public function __construct()
    {
        $this->db = Base::ouvrir();
        $this->reservationModel = new Reservation($this->db);
    }

    public function index(): void
    {
        $reservations = $this->reservationModel->getAll();
        echo json_encode($reservations);
    }

    public function devis(): void
    {
        $donnees = \Flight::request()->data->getData();
        $saisie = [
            'id_bungalow' => trim((string) ($donnees['id_bungalow'] ?? '')),
            'nom_client' => trim((string) ($donnees['nom_client'] ?? '')),
            'email' => trim((string) ($donnees['email'] ?? '')),
            'arrivee' => trim((string) ($donnees['arrivee'] ?? '')),
            'depart' => trim((string) ($donnees['depart'] ?? '')),
            'adultes' => trim((string) ($donnees['adultes'] ?? '')),
            'enfants' => trim((string) ($donnees['enfants'] ?? '')),
        ];
        $jour = \jourDuFormulaire();

        $idBungalow = filter_var($saisie['id_bungalow'], FILTER_VALIDATE_INT);
        $capacite = null;
        $prixBase = null;
        if ($idBungalow !== false && $idBungalow > 0) {
            $requete = $this->db->prepare('SELECT capacite, prix_base FROM bungalow WHERE id = :id');
            $requete->execute(['id' => $idBungalow]);
            $bungalow = $requete->fetch(PDO::FETCH_ASSOC);
            if ($bungalow !== false) {
                $capacite = (int) $bungalow['capacite'];
                $prixBase = (int) $bungalow['prix_base'];
            }
        }

        $erreurs = (new DemandeValidator())->erreurs($saisie, $capacite, $jour);

        if ($erreurs === []) {
            $erreurSejourMinimal = Tarification::erreurSejourMinimal($saisie['arrivee'], $saisie['depart']);
            if ($erreurSejourMinimal !== null) {
                $erreurs[] = $erreurSejourMinimal;
            }

            $disponible = Disponibilite::estLibre($this->db, (int) $idBungalow, $saisie['arrivee'], $saisie['depart']);
            if (!$disponible) {
                $erreurs[] = 'Le bungalow n\'est pas disponible pour cette période.';
            }
        }

        $extra = ['saisie' => $saisie, 'jour' => $jour];

        if ($erreurs === []) {
            if ($prixBase === null) {
                throw new \LogicException('Le bungalow accepté doit avoir un prix de base.');
            }

            $devis = Tarification::detailNuits($prixBase, $saisie['arrivee'], $saisie['depart']);
            $extra['message'] = ['type' => 'ok', 'texte' => 'Demande acceptable'];
            $extra['resultat'] = [
                'erreurs' => [],
                'lignes' => [
                    ['Nombre de nuits', $devis['nbNuits'] . ' nuits'],
                    ['Sous-total', $devis['sousTotal']],
                ],
                'detail' => $devis['detail'],
            ];
        } else {
            $extra['resultat'] = ['erreurs' => $erreurs];
        }

        \page($extra);
    }
}