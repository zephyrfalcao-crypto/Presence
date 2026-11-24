-- =====================================================
-- INSTALLATION COMPLÈTE (nouvel ordinateur, base vide)
-- À coller dans phpMyAdmin > onglet SQL, puis « Go ».
-- Si tu as déjà une base gestion_presence à conserver,
-- utilise plutôt mise_a_jour.sql.
-- =====================================================
CREATE DATABASE IF NOT EXISTS gestion_presence
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE gestion_presence;

-- Comptes de connexion
CREATE TABLE IF NOT EXISTS utilisateurs (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  nom           VARCHAR(50)  NOT NULL UNIQUE,
  mot_de_passe  VARCHAR(255) NOT NULL,
  role          ENUM('admin','chef') NOT NULL DEFAULT 'chef',
  theme         ENUM('bleu','rose','vert') NOT NULL DEFAULT 'bleu',
  disposition   ENUM('haut','cote') NOT NULL DEFAULT 'haut'
) ENGINE=InnoDB;

-- Étudiants
CREATE TABLE IF NOT EXISTS etudiants (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  matricule  VARCHAR(20) NOT NULL UNIQUE,
  nom        VARCHAR(60) NOT NULL,
  prenom     VARCHAR(60) NOT NULL
) ENGINE=InnoDB;

-- Matières
CREATE TABLE IF NOT EXISTS cours (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  intitule    VARCHAR(100) NOT NULL UNIQUE,
  enseignant  VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- Inscriptions : quel étudiant suit quelle matière
CREATE TABLE IF NOT EXISTS inscriptions (
  id_etudiant INT NOT NULL,
  id_cours    INT NOT NULL,
  PRIMARY KEY (id_etudiant, id_cours),
  FOREIGN KEY (id_etudiant) REFERENCES etudiants(id) ON DELETE CASCADE,
  FOREIGN KEY (id_cours)    REFERENCES cours(id)     ON DELETE CASCADE
) ENGINE=InnoDB;

-- Séances (une matière à une date donnée)
CREATE TABLE IF NOT EXISTS seances (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  id_cours        INT  NOT NULL,
  date_seance     DATE NOT NULL,
  id_utilisateur  INT  NULL,
  UNIQUE KEY uq_cours_date (id_cours, date_seance),
  FOREIGN KEY (id_cours)       REFERENCES cours(id)        ON DELETE CASCADE,
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Présences : un étudiant n'est enregistré qu'une fois par séance
CREATE TABLE IF NOT EXISTS presences (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  id_seance    INT NOT NULL,
  id_etudiant  INT NOT NULL,
  statut       ENUM('present','retard','absent') NOT NULL DEFAULT 'present',
  UNIQUE KEY uq_seance_etudiant (id_seance, id_etudiant),
  FOREIGN KEY (id_seance)   REFERENCES seances(id)   ON DELETE CASCADE,
  FOREIGN KEY (id_etudiant) REFERENCES etudiants(id) ON DELETE CASCADE
) ENGINE=InnoDB;
