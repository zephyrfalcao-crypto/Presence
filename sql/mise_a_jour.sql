-- =====================================================
-- MISE À JOUR de la base gestion_presence
-- À exécuter UNE SEULE FOIS dans phpMyAdmin (onglet SQL).
-- Tes données actuelles (étudiants, matières, appels) sont conservées.
-- =====================================================
USE gestion_presence;

-- 1) Nouveau statut « retard »
ALTER TABLE presences
  MODIFY statut ENUM('present','retard','absent') NOT NULL DEFAULT 'present';

-- 2) Comptes : rôle, couleur et disposition choisies
ALTER TABLE utilisateurs
  ADD COLUMN role ENUM('admin','chef') NOT NULL DEFAULT 'chef',
  ADD COLUMN theme ENUM('bleu','rose','vert') NOT NULL DEFAULT 'bleu',
  ADD COLUMN disposition ENUM('haut','cote') NOT NULL DEFAULT 'haut';

-- Ton compte actuel (le plus ancien) devient administrateur
UPDATE utilisateurs SET role = 'admin' ORDER BY id LIMIT 1;

-- 3) Qui a fait l'appel
ALTER TABLE seances
  ADD COLUMN id_utilisateur INT NULL,
  ADD CONSTRAINT fk_seance_utilisateur
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id) ON DELETE SET NULL;

-- 4) Inscriptions : quel étudiant suit quelle matière
CREATE TABLE IF NOT EXISTS inscriptions (
  id_etudiant INT NOT NULL,
  id_cours    INT NOT NULL,
  PRIMARY KEY (id_etudiant, id_cours),
  FOREIGN KEY (id_etudiant) REFERENCES etudiants(id) ON DELETE CASCADE,
  FOREIGN KEY (id_cours)    REFERENCES cours(id)     ON DELETE CASCADE
) ENGINE=InnoDB;

-- Au départ, tous les étudiants sont inscrits à toutes les matières.
-- Tu retireras ensuite les inscriptions en trop dans la page « Inscriptions ».
INSERT IGNORE INTO inscriptions (id_etudiant, id_cours)
SELECT e.id, c.id FROM etudiants e CROSS JOIN cours c;
