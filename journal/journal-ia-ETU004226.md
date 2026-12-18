# Journal d'usage de l'IA individuel

**Nom et prénom :** RAPANOELA Ny Antema Zo Mitia
**Numéro étudiant :** ETU004226
**Binôme avec :** Raherinjato ny Ando Linah ANDRIAMAROSOA (ETU004147)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 12h20 | OpenCode, Big Pickle | Comment tester le chevauchement de deux séjours ? | Modifiée | `<=` remplacé par `<` dans la condition et dans la requete R2 | Les 4 cas du tableau Q1, dont 10→14 avec 14→16 accepte | `277a6bf` |
| 2 | 16h20 | OpenCode, Big Pickle | Comment eviter la double reservation en concurrence ? | Gardee | `BEGIN IMMEDIATE` + recontrole de la dispo + insert dans la transaction | 2 connexions sur la base : sans verrou 2 inserts, avec verrou 1 seul | `6bea58f` |
| 3 | 16h45 | OpenCode, Big Pickle | Faut-il supprimer la reservation pour annuler ? | Gardee | Pas de DELETE, statut ANNULEE + penalite et remboursement gardes | Reponse Q6 ecrite dans NOTES.md, relecture de Annulation.php | `9ec6b65` |
| 4 | 17h05 | OpenCode, Big Pickle | Est-ce que NOTES.md est complet pour la livraison ? | Modifiee | Table d'annulation deplacee au bon endroit, Q5 raccourci, bogue en 5 lignes | Relecture des 7 questions et des 6 cas limites | `74f813f` |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré : au début la condition utilisait `<=`. Le tableau Q1 montre que 10→14 et 14→16 ne se chevauchent pas. J'ai corrige avec `<`.
2. Une chose comprise grâce à elle : `BEGIN IMMEDIATE` prend le verrou avant la lecture, donc la 2e connexion voit la reservation de la 1re et refuse.
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle : R9. Seuls les sejours termines avant le jour comptent ; annules et futurs exclus, et fidélité non applicable en haute saison.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
