<?php

declare(strict_types=1);

namespace Bungalows\Controller;

use Bungalows\Base;
use Bungalows\Models\Reservation;
use Bungalows\ReservationService;
use PDO;

class ReservationController
{
    private PDO $db;
    private Reservation $reservationModel;
    private ReservationService $reservationService;

    public function __construct()
    {
        $this->db = Base::ouvrir();
        $this->reservationModel = new Reservation($this->db);
        $this->reservationService = new ReservationService($this->db);
    }

    public function index(): void
    {
        $reservations = $this->reservationModel->getAll();
        echo json_encode($reservations);
    }

    private function lireSaisie(): array
    {
        $donnees = \Flight::request()->data->getData();

        return [
            'id_bungalow' => trim((string) ($donnees['id_bungalow'] ?? '')),
            'nom_client' => trim((string) ($donnees['nom_client'] ?? '')),
            'email' => trim((string) ($donnees['email'] ?? '')),
            'arrivee' => trim((string) ($donnees['arrivee'] ?? '')),
            'depart' => trim((string) ($donnees['depart'] ?? '')),
            'adultes' => trim((string) ($donnees['adultes'] ?? '')),
            'enfants' => trim((string) ($donnees['enfants'] ?? '')),
        ];
    }

    public function devis(): void
    {
        $saisie = $this->lireSaisie();
        $jour = \jourDuFormulaire();
        $preparation = $this->reservationService->calculerDevis($saisie, $jour);

        $extra = ['saisie' => $saisie, 'jour' => $jour];
        if ($preparation['erreurs'] === []) {
            $extra['message'] = ['type' => 'ok', 'texte' => 'Demande acceptable'];
        }
        $extra['resultat'] = $preparation['resultat'];

        \page($extra);
    }

    public function reserver(): void
    {
        $saisie = $this->lireSaisie();
        $jour = \jourDuFormulaire();
        $preparation = $this->reservationService->reserver($saisie, $jour);

        $extra = [
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => $preparation['resultat'],
        ];

        if ($preparation['erreurs'] !== []) {
            $extra['message'] = ['type' => 'erreur', 'texte' => 'La réservation n\'a pas été enregistrée.'];
        } else {
            $extra['message'] = [
                'type' => 'ok',
                'texte' => 'Réservation confirmée (n° ' . $preparation['reservationId'] . ').',
            ];
        }

        \page($extra);
    }
}