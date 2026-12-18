-- Bonus B : protège toute insertion confirmée, y compris hors application.
CREATE TRIGGER IF NOT EXISTS reservation_anti_chevauchement
BEFORE INSERT ON reservation
WHEN NEW.statut = 'CONFIRMEE'
AND EXISTS (
    SELECT 1 FROM reservation AS r
    WHERE r.id_bungalow = NEW.id_bungalow
      AND r.statut = 'CONFIRMEE'
      AND r.arrivee < NEW.depart
      AND r.depart > NEW.arrivee
)
BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT');
END;
