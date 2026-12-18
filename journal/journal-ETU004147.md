# Journal de bord individuel

  

**Nom et prénom :** ANDRIAMAROSOA Raherinjato Ny Ando Linah

**Numéro étudiant :** ETU004147

**Binôme avec :** RAPANOELA Ny Antema Zo Mitia (ETU004226)

  

## Mode d'emploi

  

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

  

## Journal

  

  

| N°  | Date et heure | Niveau | Tâche réalisée       | Hash du commit                           | Jeu d'essai vérifié                                 | Remarque |
| --- | ------------- | ------ | -------------------- | ---------------------------------------- | --------------------------------------------------- | -------- |
| 0   | 18/12 12h00   | 0      | configuration flight | 88d75cf | appelle methode index qui return en json via /devis |          |
| 1   | 18/12 12h19   | 1      | Validation R1, R3 et R4 sur POST /devis | b0bcf18 | dates invalides ou passées, départ incorrect, limite de 30 nuits, adulte et capacité | |
| 2   | 18/12 14h19   | 2      | `Tarification::prixNuit` (R5/R6) | cef5f03 | bornes saisonnières, nuits du vendredi/samedi et arrondi à l'ariary | |
| 3   | 18/12 14h20   | 2      | `Tarification::detailNuits` | 0ff8487 | du 4 au 7 février 2027 : 3 nuits, détail correct et sous-total de 612 000 Ar | |
| 4   | 18/12 14h21   | 2      | `Tarification::dateNuit` | 500a1a8 | date réelle acceptée, 30 février refusé | |
| 5   | 18/12 14h22   | 2      | `Tarification::coefficientSaison` | 3991ad1 | vérification des bornes de chaque saison (R5) | |
| 6   | 18/12 14h38   | 2      | `Tarification::contientHauteSaison` (R9) | 7e775c5 | vrai avec la nuit du 15 juillet, faux avec celles du 14 juillet et du 6 janvier | |
| 7   | 18/12 14h39   | 2      | `Tarification::erreurSejourMinimal` (R7) | 7467a31 | Noël : 4 nuits refusées, 5 acceptées ; haute saison : 2 refusées, 3 acceptées ; basse saison : 1 nuit acceptée | |
| 8   | 18/12 15h46   | 3      | `Annulation::calculerPenalite` (R13/R14) | ad8818c | seuils hors et en haute saison, taux de pénalité et arrondi à l'ariary | |
| 9   | 18/12 15h47   | 3      | `Annulation::annuler` (R13) | 529df35 | annulation logique, remboursement et reste dû ; refus si inconnue, déjà annulée ou au départ | |

  

## Relectures croisées

  

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

  

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 0 |277a6bf | egalitee date depart et date arrivee si on utilise <= |1107eb7 |
| 1 | b0bcf18 | Retour reçu de ETU004226 : si le jour simulé est invalide, `DemandeValidator` utilise `date('Y-m-d')`, ce qui peut fausser les tests ; conserver le jour comme paramètre. | |
| 2 |1107eb7 |R2 validee |ef04df0 |
| 3 |ef04df0 | Cas Ylang 16->18 (arrivee = jour de depart) accepte| |
| 4 |058ec04 | Test rapide local : Ylang 16->18 accepte, demande valide OK| |
| 5 |6d5f18b | donnee testee| |
| 6 |5fc02c2 | Remise de longue duree| |
| 7 |80bcdcf/63eaad5 | Fidelite non applicable si une nuit est en haute saison (R9)| |
| 8 |1caf6e7 | | |
| 9 |26a74e3 | | |
| 10 |8ec7dbb | | |
| 11 |c52c826 | | |
| 12 |89d2b58 | | |


  

## Étiquettes de fin de niveau posées par moi

  

| Niveau | Étiquette Git | Hash |

|---|---|---|

| 1 | `niveau-1` | b0bcf18|

| 2 | `niveau-2` | 84dda51|

| 3 | `niveau-3` |529df35|