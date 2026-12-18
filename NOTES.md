# Notes du binôme

**Binôme :** RAPANOELA Ny Antema Zo Mitia(B) et  Raherinjato ny Ando Linah ANDRIAMAROSOA
(A)
**Groupe / classe :** B et A / S5-P18
## Répartition du travail

| Niveau | Personne A — Raherinjato ny Ando Linah ANDRIAMAROSOA | Personne B — RAPANOELA Ny Antema Zo Mitia |
|---|---|---|
| 1 | **R1, R3, R4 — validation de la demande :** vérifier que les deux dates sont réelles et au format AAAA-MM-JJ, que l'arrivée n'est pas passée et que le départ est après l'arrivée ; limiter le séjour à 30 nuits ; exiger au moins un adulte ; vérifier `adultes + ceil(enfants / 2) <= capacité`. Si une date est invalide, afficher seulement ce refus. | **R2 — disponibilité :** vérifier les chevauchements avec les réservations `CONFIRMEE` et les fermetures, par une seule requête SQL paramétrée ; accepter une arrivée le jour d'un départ ; prévoir l'exclusion d'une réservation donnée. |
| 2 | **A — R5–R7, prix des nuits et durée minimale :** implémenter `Tarification::prixNuit(int $prixBase, string $nuit): int`, `Tarification::detailNuits(int $prixBase, string $arrivee, string $depart): array`, `Tarification::contientHauteSaison(array $nuits): bool` et `Tarification::erreurSejourMinimal(string $arrivee, string $depart): ?string`. Le détail retourne `detail` (`[[date, prix], ...]`), `nuits`, `nbNuits` et `sousTotal`. R5 : saisons 150 % (15 juil.–15 sept. et 15 déc.–5 janv.), 120 % (1 mai–14 juil. et 16 sept.–30 nov.), 100 % sinon. R6 : +20 % vendredi/samedi, coefficients multipliés, arrondi à l'ariary. R7 : minimum 5 nuits du 24 déc. au 1 janv., sinon 3 en haute saison, sinon 1. | **B — R8–R12, remises, taxe et acompte :** consommer `detail`, `nuits`, `nbNuits` et `sousTotal` produits par A. Méthodes prévues : `remiseLongueDuree($sousTotal, $nbNuits)`, `nbSejoursTermines($db, $email, $jour)` et `remiseFidelite($db, $email, $jour, $sousTotal, $contientHauteSaison)`, puis calculer taxe et acompte. R8 : 10 % dès 7 nuits, 15 % dès 14. R9 : 5 % dès 2 séjours terminés, 8 % dès 5 ; e-mail normalisé, fidélité exclue en haute saison. R10 : remises non cumulables, plus forte retenue, durée en cas d'égalité. R11 : 2 000 Ar/adulte/nuit sur 7 nuits maximum, enfants exonérés, taxe non remisée. R12 : acompte de 30 % du net arrondi au millier supérieur, plafonné au net ; net entier si arrivée dans moins de 7 jours. |
| 3 | **A — R13–R14, annulation :** calculer la pénalité sur le net : 0 % à partir de 14 jours (28 en haute saison), 30 % de 7 à 13 jours (14 à 27), 70 % de 2 à 6 jours (4 à 13), sinon 100 %. Arrondir à l'ariary ; calculer remboursement et reste dû. La haute saison dépend uniquement de la nuit d'arrivée. Effectuer une annulation logique et refuser une réservation inconnue, déjà annulée ou terminée.<br>**Créer** `src/Annulation.php`, classe `Bungalows\Annulation`, avec `calculerPenalite(int $net, string $arrivee, string $jour): array` (pourcentage et pénalité), puis `annuler(PDO $db, int $idReservation, string $jour): array` (pénalité, remboursement et reste dû calculés depuis le montant versé).<br>**Modifier** `src/Controller/ReservationController.php` : ajouter `annuler(string $id): void` ; modifier `src/config/routes.php` : ajouter `POST /annuler/@id`. Réutiliser `Tarification::contientHauteSaison([$arrivee])` pour R14. | **B — R9, R15, réservation sûre :** réutiliser les contrôles et le devis, enregistrer net, taxe et acompte comme montant versé ; vérifier la disponibilité et insérer dans une transaction démarrée par `BEGIN IMMEDIATE`, avec `COMMIT` au succès et `ROLLBACK` en cas de refus ou d'exception.<br>**Créer** `src/ReservationService.php`, classe `Bungalows\ReservationService`, avec `__construct(PDO $db)` et `reserver(array $demande, string $jour): array`. Réutiliser `Disponibilite::estLibre` et `Tarification::remiseFidelite(...)`.<br>**Modifier** `src/Controller/ReservationController.php` : ajouter `reserver(): void` ; modifier `src/config/routes.php` : ajouter `POST /reserver`.<br>**Créer** `concurrence.php` à la racine pour démontrer la double réservation sans verrou, puis le refus de la seconde demande avec la transaction sûre. |

## Architecture choisie

Classes/fichiers dans `src/` et leur role :

- `src/Base.php` (`Base`) : ouvre la base SQLite `data/bungalows.sqlite` (et la cree au premier lancement avec le schema et les donnees). Sert aussi pour une base en memoire pour les tests.
- `src/Dates.php` (`Dates`) : outils pour les dates (verifier une date, calculer l'ecart en jours, ajouter des jours, donner la liste des nuits).
- `src/Models/BaseModel.php` (`BaseModel`) : modele de base avec PDO pour faire les requetes simples (lire, ajouter, modifier, supprimer).
- `src/Models/Reservation.php` (`Reservation`) : modele pour la table `reservation`.
- `src/Controller/ReservationController.php` (`ReservationController`) : controleur des reservations (les routes appellent ses methodes).
- `src/config/routes.php` : fichier ou on met les routes (charge par `public/index.php`).
- `src/Disponibilite.php` (`Disponibilite`) : regarde si le bungalow est libre ou pas (R2). J'utilise une seule requete SQL qui compte les conflits.
- `src/DemandeValidator.php` (`DemandeValidator`) : verifie la demande (dates, adultes, capacite, duree) et renvoie les erreurs.
- `src/Tarification.php` (`Tarification`) : pour calculer le devis (niveau 2). On s'est mis d'accord avec A sur les methodes :
  - A fait (R5-R7) : `prixNuit(int $prixBase, string $nuit): int`, `detailNuits(int $prixBase, string $arrivee, string $depart): array` (forme : `['detail' => [[date, prix], ...], 'nuits' => [date, ...], 'nbNuits' => int, 'sousTotal' => int]`), `contientHauteSaison(array $nuits): bool`, `erreurSejourMinimal(string $arrivee, string $depart): ?string`.
  - moi (B) je fais (R8-R12) : `remiseLongueDuree($sousTotal, $nbNuits)`, `nbSejoursTermines($db, $email, $jour)`, `remiseFidelite($db, $email, $jour, $sousTotal, $contientHauteSaison)`, `taxeSejour(int $adultes, int $nbNuits): int` et `calculerAcompte(int $net, string $arrivee, string $jour): int`.
- `src/Annulation.php` (`Annulation`) : calcule la penalite, le remboursement et le reste du. Fait l'annulation logique (statut ANNULEE, pas de DELETE).
- `src/ReservationService.php` (`ReservationService`) : refait les controles et le devis. Fait la reservation sure avec `BEGIN IMMEDIATE`, `COMMIT` et `ROLLBACK`.
- `concurrence.php` (racine) : montre la double reservation sans verrou, puis le refus de la 2e demande avec `BEGIN IMMEDIATE`.
- `public/index.php` : demarre Flight, definit `page()` et `jourDuFormulaire()`.
- `app/views/accueil.php` : formulaire, devis, bouton reserver, bouton annuler et liste des reservations.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | Arrivée le 30 février | Refuser la demande et n'afficher que le refus de date invalide. | POST `/devis` avec `arrivee=2027-02-30`, même avec d'autres erreurs. |
| 2 | R1 | Arrivée la veille du jour simulé | Refuser une arrivée passée. | POST `/devis` avec `jour=2026-12-18` et `arrivee=2026-12-17`. |
| 3 | R1 | Départ le même jour que l'arrivée | Refuser : le départ doit être strictement après l'arrivée. | POST `/devis` avec `arrivee=depart=2027-02-10`. |
| 4 | R4 | Séjour de 30 nuits puis de 31 nuits | Accepter 30 nuits ; refuser 31 nuits. | POST `/devis` avec les dates du 10 février au 12 mars 2027, puis au 13 mars. |
| 5 | R3 | 2 adultes et 4 ou 5 enfants dans un bungalow de capacité 4 | 4 enfants occupent 2 places et passent ; 5 enfants occupent 3 places et dépassent la capacité. | Tests de `DemandeValidator` avec capacité 4 et 4 puis 5 enfants. |
| 6 | R4 | Aucun adulte, même avec un enfant | Refuser : au moins un adulte est requis. | POST `/devis` avec `adultes=0` et `enfants=1`. |

## Table de décision de l'annulation

| Jours avant l'arrivée (hors haute saison) | Jours avant l'arrivée (haute saison) | Pénalité sur le net |
|---:|---:|---:|
| >= 14 | >= 28 | 0 % |
| 7 à 13 | 14 à 27 | 30 % |
| 2 à 6 | 4 à 13 | 70 % |
| 0 ou 1 | 0 à 3 | 100 % |

La haute saison est regardée seulement sur la nuit d'arrivée.
Remboursement = versé − pénalité (minimum 0). Reste dû = pénalité − versé (minimum 0).

## Réponses aux questions

1. Tableau des 4 cas :

| Période 1 | Période 2 | Chevauchement ? |
|---|---|---|
| 10 → 14 janvier | 14 → 16 janvier | Non |
| 10 → 14 janvier | 13 → 15 janvier | Oui (nuit du 13 en commun) |
| 10 → 20 janvier | 12 → 13 janvier | Oui (nuit du 12 en commun) |
| 10 → 12 janvier | 10 → 12 janvier | Oui (mêmes nuits) |

Condition unique (2 comparaisons) :
`arrivee_1 < depart_2` ET `arrivee_2 < depart_1`.

Si c'est vrai, les deux sejours ont au moins une nuit en commun, donc ca se chevauche.
On utilise `<` (pas `<=`) parce que le jour du depart n'est pas une nuit. C'est pour ca que "depart le jour J / arrivee le jour J" ne se chevauche pas (exemple 10->14 et 14->16).

2. Parce que le jour du depart n'est pas une nuit. Le client qui part quitte le bungalow le matin, donc la chambre est libre pour un nouveau client qui arrive le meme jour.
Exemple : Rakoto part du bungalow Ylang le 16 janvier au matin, Rasoa peut arriver le 16 janvier.

3. Dans C, la remise de fidelite est applicable, mais R10 interdit de la cumuler avec la remise de longue duree : on applique seulement la plus avantageuse (la longue duree en cas d'egalite). Dans E, le sejour comprend une nuit de haute saison, donc R9 rend la remise de fidelite non applicable.

4. La taxe est limitee aux 7 premieres nuits : 2 adultes x 7 nuits x 2 000 Ar = 28 000 Ar. Les enfants ne paient pas cette taxe.

5. La table de décision de l'annulation est donnée plus haut (R13/R14). La pénalité est calculée sur le net, pas sur le montant versé. La haute saison dépend seulement de la nuit d'arrivée.

6. Si on supprime la ligne avec DELETE, on perd des infos importantes.
On perd l'historique de la reservation (on ne voit plus qu'elle a existe).
On perd aussi les infos d'argent : net, taxe, montant verse, penalite, remboursement, date d'annulation.
Du coup on ne peut plus prouver ce qui s'est passe.

7. Sequence qui peut donner une double reservation (sans verrou) :
- connexion A verifie la dispo -> libre
- connexion B verifie la dispo -> libre aussi (A n'a pas encore insere)
- connexion A insere la reservation
- connexion B insere aussi -> double reservation

Avec `BEGIN IMMEDIATE`, la connexion A prend le verrou ecriture au debut.
La connexion B doit attendre (ou echoue si base locked) tant que A n'a pas fait COMMIT ou ROLLBACK.
Quand A a COMMIT, B voit la reservation deja inseree, donc la dispo n'est plus libre et B refuse.

## Bonus

### Bonus A — prochaine arrivée libre

- `src/RechercheArrivee.php` : `prochaineArriveeLibre($db, $idBungalow, $nuits, $debutRecherche, $jour)`.
- Elle teste chaque date sur un horizon de 365 jours avec `Disponibilite::estLibre`. Elle renvoie la 1re date libre, ou `null` si aucune.
- Route `POST /prochaine-arrivee` et formulaire ajouté sur la page (bungalow, nuits, date de début, jour simulé).
- Vérifié : Ylang 3 nuits dès 2027-01-10 → 2027-01-16 (10→14 et 14→16 pris) ; Vanille 3 nuits dès 2027-02-28 → 2027-03-08 (fermeture) ; aucune sur une fermeture de 2 ans ; début avant le jour refusé.

### Bonus B — la base se défend elle-même

- `bonus-declencheur.sql` : trigger `BEFORE INSERT` sur `reservation`. Refus `CHEVAUCHEMENT` si une autre réservation `CONFIRMEE` chevauche, avec `arrivee < depart` et `depart > arrivee`.
- Vérifié sur une base en mémoire : 1er INSERT accepté (10→13), 2e refusé (12→15) avec `CHEVAUCHEMENT`.
- Le trigger ne vérifie pas les fermetures : il protège contre les réservations qui se chevauchent, même écrites à la main.

**Question bonus.** Le déclencheur rend-il `BEGIN IMMEDIATE` inutile ?

Non. Le trigger agit seulement au moment de l'INSERT. Sans verrou, deux clients peuvent vérifier la disponibilité en même temps et la croire libre ; le 2e INSERT est alors refusé par la base, avec une erreur SQL brute au lieu d'un refus propre.
`BEGIN IMMEDIATE` prend le verrou avant la vérification : le 2e client attend ou échoue (database locked), et l'application peut refuser avec `ROLLBACK` et un message clair.
Les deux se complètent : le trigger protège même les INSERT écrits hors de l'application ; `BEGIN IMMEDIATE` garde le devis et la réservation cohérents sous concurrence.

## Bogue le plus instructif

Symptôme : une arrivée le 14 était refusée alors qu'un autre client partait le 14. Le devis disait « pas disponible ».
Cause : la requête R2 utilisait `arrivee <= depart`. Le jour du départ comptait comme une nuit.
Correction : j'ai mis `arrivee < depart` des deux côtés dans `Disponibilite.php`.
Vérification : les 4 cas du tableau Q1 (10→14 avec 14→16 accepté, 10→14 avec 13→15 refusé).
Leçon : le jour du départ n'est pas une nuit. Un `<=` passe les cas simples mais casse ce cas limite.
