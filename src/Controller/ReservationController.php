<?php

declare(strict_types=1);

namespace Bungalows\Controller;

use Bungalows\Annulation;
use Bungalows\Base;
use Bungalows\Models\Reservation;
use Bungalows\RechercheArrivee;
use Bungalows\ReservationService;
use DomainException;
use InvalidArgumentException;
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

    public function prochaineArrivee(): void
    {
        $donnees = \Flight::request()->data->getData();
        $jour = \jourDuFormulaire();
        $recherche = [
            'id_bungalow' => trim((string) ($donnees['id_bungalow'] ?? '')),
            'nuits' => trim((string) ($donnees['nuits'] ?? '')),
            'debut' => trim((string) ($donnees['debut'] ?? '')),
        ];

        $id = filter_var($recherche['id_bungalow'], FILTER_VALIDATE_INT);
        $nuits = filter_var($recherche['nuits'], FILTER_VALIDATE_INT);

        try {
            $date = RechercheArrivee::prochaineArriveeLibre(
                $this->db,
                $id === false ? 0 : $id,
                $nuits === false ? 0 : $nuits,
                $recherche['debut'],
                $jour
            );

            $texte = $date === null
                ? 'Aucune arrivée libre dans l\'horizon d\'un an.'
                : 'Prochaine arrivée libre : ' . $date . ' pour ' . $nuits . ' nuits.';

            \page([
                'recherche' => $recherche,
                'message' => ['type' => 'ok', 'texte' => $texte],
            ]);
        } catch (InvalidArgumentException $erreur) {
            \page([
                'recherche' => $recherche,
                'message' => ['type' => 'erreur', 'texte' => $erreur->getMessage()],
            ]);
        }
    }

    public function annuler(string $id): void
    {
        $idReservation = filter_var($id, FILTER_VALIDATE_INT);

        try {
            if ($idReservation === false || $idReservation <= 0) {
                throw new InvalidArgumentException('Le numéro de réservation doit être positif.');
            }

            $resultat = Annulation::annuler($this->db, $idReservation, \jourDuFormulaire());
            $texte = \sprintf(
                'Réservation annulée. Pénalité : %s Ar ; remboursement : %s Ar ; reste dû : %s Ar.',
                number_format($resultat['penalite'], 0, ',', ' '),
                number_format($resultat['remboursement'], 0, ',', ' '),
                number_format($resultat['resteDu'], 0, ',', ' ')
            );
            \page(['message' => ['type' => 'ok', 'texte' => $texte]]);
        } catch (DomainException | InvalidArgumentException $erreur) {
            \page(['message' => ['type' => 'erreur', 'texte' => $erreur->getMessage()]]);
        }
    }
}
