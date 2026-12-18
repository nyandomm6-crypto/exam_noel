<?php

declare(strict_types=1);

namespace Bungalows\Controller;

use Bungalows\Base;
use Bungalows\Annulation;
use Bungalows\DemandeValidator;
use Bungalows\Disponibilite;
use Bungalows\Models\Reservation;
use Bungalows\Tarification;
use DomainException;
use InvalidArgumentException;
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
            $contientHauteSaison = Tarification::contientHauteSaison($devis['nuits']);
            $remiseLongueDuree = Tarification::remiseLongueDuree($devis['sousTotal'], $devis['nbNuits']);
            $remiseFidelite = Tarification::remiseFidelite(
                $this->db,
                $saisie['email'],
                $jour,
                $devis['sousTotal'],
                $contientHauteSaison
            );
            $remise = Tarification::choisirRemise($remiseLongueDuree, $remiseFidelite);
            $net = $devis['sousTotal'] - $remise['montant'];
            $taxe = Tarification::taxeSejour((int) $saisie['adultes'], $devis['nbNuits']);
            $total = $net + $taxe;
            $acompte = Tarification::calculerAcompte($net, $saisie['arrivee'], $jour);

            $nomRemise = match ($remise['type']) {
                'longue duree' => 'longue durée',
                'fidelite' => 'fidélité',
                default => 'aucune',
            };
            $pourcentageRemise = (int) $remise['pourcentage'];
            $libelleRemise = $pourcentageRemise > 0
                ? 'Remise ' . $nomRemise . ' (' . $pourcentageRemise . ' %)'
                : 'Remise (aucune, 0 %)';

            $extra['message'] = ['type' => 'ok', 'texte' => 'Demande acceptable'];
            $extra['resultat'] = [
                'erreurs' => [],
                'lignes' => [
                    ['Nombre de nuits', $devis['nbNuits'] . ' nuits'],
                    ['Sous-total', $devis['sousTotal']],
                    [$libelleRemise, -$remise['montant']],
                    ['Net', $net],
                    ['Taxe de séjour (payable sur place)', $taxe],
                    ['Total (net + taxe)', $total],
                    ['Acompte à verser en ligne', $acompte],
                ],
                'detail' => $devis['detail'],
            ];
        } else {
            $extra['resultat'] = ['erreurs' => $erreurs];
        }

        \page($extra);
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