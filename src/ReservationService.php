<?php
declare(strict_types=1);

namespace Bungalows;

use Bungalows\Models\Reservation;
use PDO;

final class ReservationService
{
    private Reservation $reservationModel;

    public function __construct(private PDO $db)
    {
        $this->reservationModel = new Reservation($db);
    }

    public function calculerDevis(array $demande, string $jour): array
    {
        $demande = $this->normaliserDemande($demande);
        $idBungalow = filter_var($demande['id_bungalow'] ?? '', FILTER_VALIDATE_INT);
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

        $erreurs = (new DemandeValidator())->erreurs($demande, $capacite, $jour);
        if ($erreurs === []) {
            $erreurSejourMinimal = Tarification::erreurSejourMinimal($demande['arrivee'], $demande['depart']);
            if ($erreurSejourMinimal !== null) {
                $erreurs[] = $erreurSejourMinimal;
            }

            if (!Disponibilite::estLibre($this->db, (int) $idBungalow, $demande['arrivee'], $demande['depart'])) {
                $erreurs[] = 'Le bungalow n\'est pas disponible pour cette période.';
            }
        }

        if ($erreurs !== []) {
            return [
                'erreurs' => $erreurs,
                'resultat' => ['erreurs' => $erreurs],
                'reservation' => null,
            ];
        }

        if ($prixBase === null) {
            throw new \LogicException('Le bungalow accepté doit avoir un prix de base.');
        }

        $devis = Tarification::detailNuits($prixBase, $demande['arrivee'], $demande['depart']);
        $contientHauteSaison = Tarification::contientHauteSaison($devis['nuits']);
        $remiseLongueDuree = Tarification::remiseLongueDuree($devis['sousTotal'], $devis['nbNuits']);
        $remiseFidelite = Tarification::remiseFidelite(
            $this->db,
            $demande['email'],
            $jour,
            $devis['sousTotal'],
            $contientHauteSaison
        );
        $remise = Tarification::choisirRemise($remiseLongueDuree, $remiseFidelite);
        $net = $devis['sousTotal'] - $remise['montant'];
        $taxe = Tarification::taxeSejour((int) $demande['adultes'], $devis['nbNuits']);
        $acompte = Tarification::calculerAcompte($net, $demande['arrivee'], $jour);

        $nomRemise = match ($remise['type']) {
            'longue duree' => 'longue durée',
            'fidelite' => 'fidélité',
            default => 'aucune',
        };
        $pourcentageRemise = (int) $remise['pourcentage'];
        $libelleRemise = $pourcentageRemise > 0
            ? 'Remise ' . $nomRemise . ' (' . $pourcentageRemise . ' %)'
            : 'Remise (aucune, 0 %)';

        return [
            'erreurs' => [],
            'resultat' => [
                'erreurs' => [],
                'lignes' => [
                    ['Nombre de nuits', $devis['nbNuits'] . ' nuits'],
                    ['Sous-total', $devis['sousTotal']],
                    [$libelleRemise, -$remise['montant']],
                    ['Net', $net],
                    ['Taxe de séjour (payable sur place)', $taxe],
                    ['Total (net + taxe)', $net + $taxe],
                    ['Acompte à verser en ligne', $acompte],
                ],
                'detail' => $devis['detail'],
                'reservable' => true,
            ],
            'reservation' => [
                'id_bungalow' => (int) $idBungalow,
                'nom_client' => $demande['nom_client'],
                'email' => $demande['email'],
                'arrivee' => $demande['arrivee'],
                'depart' => $demande['depart'],
                'adultes' => (int) $demande['adultes'],
                'enfants' => (int) $demande['enfants'],
                'statut' => 'CONFIRMEE',
                'net' => $net,
                'taxe' => $taxe,
                'verse' => $acompte,
                'cree_le' => $jour,
            ],
        ];
    }

    public function reserver(array $demande, string $jour): array
    {
        $transactionActive = false;

        try {
            $this->db->exec('BEGIN IMMEDIATE');
            $transactionActive = true;

            $preparation = $this->calculerDevis($demande, $jour);
            if ($preparation['erreurs'] !== []) {
                $this->db->exec('ROLLBACK');
                $transactionActive = false;
                return $preparation;
            }

            $reservationId = $this->reservationModel->create($preparation['reservation']);
            $this->db->exec('COMMIT');
            $transactionActive = false;

            $preparation['reservationId'] = $reservationId;
            unset($preparation['resultat']['reservable']);
            foreach ($preparation['resultat']['lignes'] as $index => $ligne) {
                if ($ligne[0] === 'Acompte à verser en ligne') {
                    $preparation['resultat']['lignes'][$index][0] = 'Acompte versé en ligne';
                }
            }

            return $preparation;
        } catch (\Throwable $exception) {
            if ($transactionActive) {
                $this->db->exec('ROLLBACK');
            }
            throw $exception;
        }
    }

    private function normaliserDemande(array $demande): array
    {
        $normalisee = [];
        foreach (['id_bungalow', 'nom_client', 'email', 'arrivee', 'depart', 'adultes', 'enfants'] as $champ) {
            $valeur = $demande[$champ] ?? '';
            $normalisee[$champ] = is_string($valeur) || is_int($valeur)
                ? trim((string) $valeur)
                : '';
        }

        return $normalisee;
    }
}
