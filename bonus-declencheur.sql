-- Bonus B : la base se défend elle-même.
-- À exécuter sur une copie de la base (le déclencheur reste actif ensuite).
-- Seules les réservations CONFIRMEE bloquent : une ANNULEE ne bloque plus.

CREATE TRIGGER IF NOT EXISTS refus_chevauchement
BEFORE INSERT ON reservation
FOR EACH ROW
WHEN NEW.statut = 'CONFIRMEE'
BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT')
    WHERE EXISTS (
        SELECT 1
        FROM reservation r
        WHERE r.id_bungalow = NEW.id_bungalow
          AND r.statut = 'CONFIRMEE'
          AND r.arrivee < NEW.depart
          AND r.depart > NEW.arrivee
    );
END;

-- Démonstration avec deux INSERT directs sur le bungalow 2 (aucune réservation en 2028) :
-- 1) INSERT INTO reservation
--      (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
--    VALUES (2, 'Essai un', 'essai1@exemple.mg', '2028-01-10', '2028-01-13', 2, 0, 'CONFIRMEE', 100000, 0, 30000, '2026-12-18');
--    -> accepté.
-- 2) INSERT INTO reservation
--      (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
--    VALUES (2, 'Essai deux', 'essai2@exemple.mg', '2028-01-12', '2028-01-15', 2, 0, 'CONFIRMEE', 100000, 0, 30000, '2026-12-18');
--    -> refusé : CHEVAUCHEMENT (la nuit du 12 est déjà prise).

-- Vérifié sur une base en mémoire : 1er INSERT OK, 2e INSERT refusé avec CHEVAUCHEMENT.
-- Le déclencheur ne remplace pas BEGIN IMMEDIATE (voir NOTES.md, question bonus).
