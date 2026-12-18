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

1. 
2. 

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
