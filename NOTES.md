# Notes du binôme

**Binôme :** RAPANOELA Ny Antema Zo Mitia(B) et  Raherinjato ny Ando Linah ANDRIAMAROSOA
(A)
**Groupe / classe :** B et A / S5-P18
## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | | |
| 2 | | |
| 3 | | |

## Architecture choisie

Classes/fichiers dans `src/` et leur role :

- `src/Base.php` (`Base`) : ouvre la base SQLite `data/bungalows.sqlite` (et la cree au premier lancement avec le schema et les donnees). Sert aussi pour une base en memoire pour les tests.
- `src/Dates.php` (`Dates`) : outils pour les dates (verifier une date, calculer l'ecart en jours, ajouter des jours, donner la liste des nuits).
- `src/Models/BaseModel.php` (`BaseModel`) : modele de base avec PDO pour faire les requetes simples (lire, ajouter, modifier, supprimer).
- `src/Models/Reservation.php` (`Reservation`) : modele pour la table `reservation`.
- `src/Controller/ReservationController.php` (`ReservationController`) : controleur des reservations (les routes appellent ses methodes).
- `src/config/routes.php` : fichier ou on met les routes (charge par `public/index.php`).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | | | | |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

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

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
