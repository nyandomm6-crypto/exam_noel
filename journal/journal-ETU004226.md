# Journal de bord individuel

**Nom et prénom :** RAPANOELA Ny Antema Zo Mitia
**Numéro étudiant :** ETU004226
**Binôme avec :** Raherinjato ny Ando Linah ANDRIAMAROSOA (ETU004147)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 12h23 | 1 | Tableau des chevauchements + reponse Q1 dans NOTES | `277a6bf` | Les 4 cas du tableau (10->14/14->16 non, les 3 autres oui) | Il faut utiliser `<` et pas `<=` sinon arrivee = depart est bloque |
| 2 | 18/12 12h43 | 1 | Controle de disponibilite R2 (classe Disponibilite) | `1107eb7` | Cas R2 testes en local (chevauchement reservation + fermeture, arrivee=depart ok) | J'ai fait une seule requete SQL avec parametres lies, et j'ai prevu ignorerReservationId |
| 3 | 18/12 12h50 | 1 | Reponse Q2 dans NOTES | `ef04df0` | Cas Ylang 16->18 (arrivee = jour de depart) accepte | Le depart n'est pas une nuit, donc le bungalow est libre le matin |
| 4 | 18/12 12h50 | 1 | Branchement de la dispo dans POST /devis | `058ec04` | Test rapide local : Ylang 16->18 accepte, demande valide OK | Je verifie la dispo seulement si la demande est deja valide |
| 5 | 18/12 13h01 | 1 | Tests des cas R2 sur le formulaire | `6d5f18b` | Les 7 cas R2 du TP testes en local (date simulee 2026-12-18), tous bons | Les cas R1/R3/R4 c'est la part de A, on doit verifier ensemble |
| 6 | 18/12 13h36 | 2 | Remise de longue duree (R8) | `5fc02c2` | Cas B (7 nuits 10%) et F (14 nuits 15%) OK | J'ai utilise intdiv pour arrondir en ariary, pas de float |
| 7 | 18/12 13h49 | 2 | Notes architecture + remise fidelite (R9) | `80bcdcf` / `63eaad5` | faly=5 sejours, rakoto=2, inconnu=0 ; D donne 8% et D2 5% | Fidelite non applicable si une nuit est en haute saison (R9) |
| 8 | 18/12 13h55 | 2 | Choix de la remise (R10) | `1caf6e7` | Cas C (egalite 10% -> longue duree), D (fidelite gagne), E (fidelite non applicable) | Non applicable (R9) ce n'est pas pareil que non cumulable (R10) |
| 9 | 18/12 14h01 | 2 | Taxe de sejour (R11) | `26a74e3` | Cas A 12000, D 30000, F 28000 (14 nuits mais 7 taxe) | Les enfants ne paient pas, taxe sur 7 premieres nuits seulement |
| 10 | 18/12 14h24 | 2 | Calcul de l'acompte (R12) | `8ec7dbb` | 8 jours : 1198800 -> 360000 ; 6 jours : net entier ; 7 jours : 360000 ; petit net plafonne | Calcul entier, date du jour passe en parametre |
| 11 | 18/12 14h53 | 2 | Branchement du devis complet dans POST /devis | `c52c826` | Cas A-H du TP : montants attendus affiches | Remises, net, taxe, total et acompte affiches avec le detail nuit par nuit |
| 12 | 18/12 15h02 | 2 | Reponses aux questions 3 et 4 dans NOTES | `89d2b58` | Exemples C, E et F du TP | C : remises non cumulables ; E : fidelite non applicable ; F : taxe plafonnee a 7 nuits |
| 13 | 18/12 16h05 | 3 | Verification R9 cote reservation (pas de correction) |  | J'ai teste en local : CONFIRMEE + depart <= jour compte (depart==jour aussi), annule/futur ne compte pas, email majuscules/espaces OK | Pas de modif, nbSejoursTermines() etait deja bon (deja utilise dans devis/reservation) |
| 14 | 18/12 16h20 | 3 | Ecriture de concurrence.php (preuve concurrence) | `6bea58f` | Sans verrou : 2 reservations inserees. Avec BEGIN IMMEDIATE : la 2e est refusee (database is locked), il reste 1 seule | 2 connexions sur le meme data/bungalows.sqlite, j'ai nettoye les donnees de test |
| 15 | 18/12 16h35 | 3 | Tests niveau 3 qui me concernent (3.5) | `6bea58f` | 2e resa du meme sejour refusee ; apres annulation je peux recreer la meme resa ; sejour annule/futur ne compte pas pour R9 | Tests faits en local avec un script PHP |
| 16 | 18/12 16h45 | 3 | Reponses Q6 et Q7 dans NOTES.md | `9ec6b65` | Pas de test code, juste reponses ecrites | DELETE = perte historique + infos argent ; BEGIN IMMEDIATE bloque la 2e connexion pendant la transaction |
| 17 | 18/12 16h55 | 3 | Relecture croisee niveau 3 + mise a jour journal | `2fac5ca` | J'ai relu Annulation.php et la route /annuler de A | Penalite/remboursement OK, cas refuses geres ; rien a corriger |
| 18 | 18/12 17h05 | 4 | Completion de NOTES.md (repartition, architecture, cas limites, table annulation, Q1-Q7, bogue) | `74f813f` | J'ai relu les 7 reponses et les 6 cas limites | Table d'annulation mise au meme endroit, Q5 devient un renvoi |
| 19 | 18/12 17h15 | 4 | Captures d'ecran : devis, refus, reservation, annulation | `74f813f` | 4 pages appelees sur le serveur local, 4 PNG dans captures/ | Une seule serie de captures |
| 20 | 18/12 17h25 | 4 | Verification finale (journaux, status, push, tags) | `74f813f` | Checklist 4.6 passee en revue | Journal IA de A encore au modele, je ne le modifie pas |
| 21 | 18/12 17h30 | 4 | Verification des pushes et des tags | `fee3002` | git status propre, origin/dev a jour, tags deja pousses | Navigation privee : depot public OK |
| 22 | 18/12 17h35 | 4 | Fusion dev -> main et push | `fee3002` | main = dev apres fusion rapide | Le depot public affiche maintenant le travail livre |
| 23 | 18/12 17h45 | 4 | Bonus A : prochaine arrivee libre | `e0f6cc1` | Ylang 3 nuits des 10/01 -> 16/01, Vanille apres fermeture -> 08/03, aucune sur 2 ans | Classe RechercheArrivee + route /prochaine-arrivee + formulaire |
| 24 | 18/12 17h55 | 4 | Bonus B : declencheur SQL CHEVAUCHEMENT | `e0f6cc1` | Base memoire : 1er INSERT OK, 2e refuse avec CHEVAUCHEMENT | Reponse question bonus dans NOTES.md |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `b0bcf18` | Dans DemandeValidator, si la date du jour est invalide il utilise `date('Y-m-d')`. C'est pas bien parce que la date du jour doit rester un parametre (sinon les tests peuvent etre faux). |  |
| 2 | `7467a31` | R5-R7 suivent le TP (saisons, tarifs week-end, détail par nuit et durée minimale) ; aucun problème trouvé. | |
| 3 | `529df35` | J'ai relu l'annulation de A (Annulation.php + route/controleur). Calcul penalite/remboursement clair, cas refuses geres (inconnue, deja annulee, terminee). | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `6d5f18b` |
| 2 | `niveau-2` | `73ccaaf` |
| 3 | `niveau-3` | `1cb0192` |
