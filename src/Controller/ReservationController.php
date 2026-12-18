<?php

declare(strict_types=1);

namespace Bungalows\Controller;

use Bungalows\Base;
use Bungalows\DemandeValidator;
use Bungalows\Models\Reservation;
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
        if ($idBungalow !== false && $idBungalow > 0) {
            $requete = $this->db->prepare('SELECT capacite FROM bungalow WHERE id = :id');
            $requete->execute(['id' => $idBungalow]);
            $bungalow = $requete->fetch(PDO::FETCH_ASSOC);
            if ($bungalow !== false) {
                $capacite = (int) $bungalow['capacite'];
            }
        }

        $erreurs = (new DemandeValidator())->erreurs($saisie, $capacite, $jour);
        $extra = ['saisie' => $saisie, 'jour' => $jour];

        if ($erreurs === []) {
            $extra['message'] = ['type' => 'ok', 'texte' => 'Demande acceptable'];
        } else {
            $extra['resultat'] = ['erreurs' => $erreurs];
        }

        \page($extra);
    }
}