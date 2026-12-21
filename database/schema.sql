-- ============================================================================
-- Touche pas au klaxon - Script de création de la base de données
-- SGBD : MySQL 8 / MariaDB 10.5+
-- Usage : mysql -u root -p < database/schema.sql
-- ============================================================================

CREATE DATABASE IF NOT EXISTS touche_pas_au_klaxon
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE touche_pas_au_klaxon;

-- On supprime d'abord les tables « filles » (clés étrangères)
DROP TABLE IF EXISTS trajets;
DROP TABLE IF EXISTS utilisateurs;
DROP TABLE IF EXISTS agences;

-- ----------------------------------------------------------------------------
-- Agences (villes). Seul l'administrateur peut les modifier.
-- ----------------------------------------------------------------------------
CREATE TABLE agences (
    id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_agences_nom (nom)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- Utilisateurs (employés issus du SI RH + comptes administrateur).
-- L'adresse email sert d'identifiant de connexion.
-- mot_de_passe : hash bcrypt (password_hash), jamais le mot de passe en clair.
-- ----------------------------------------------------------------------------
CREATE TABLE utilisateurs (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom          VARCHAR(100) NOT NULL,
    prenom       VARCHAR(100) NOT NULL,
    telephone    VARCHAR(20)  NOT NULL,
    email        VARCHAR(190) NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    role         ENUM('USER', 'ADMIN') NOT NULL DEFAULT 'USER',
    PRIMARY KEY (id),
    UNIQUE KEY uq_utilisateurs_email (email)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- Trajets. L'auteur est la « personne à contacter ».
-- Les agences ne peuvent pas être supprimées tant qu'un trajet les utilise
-- (ON DELETE RESTRICT).
-- ----------------------------------------------------------------------------
CREATE TABLE trajets (
    id                INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    agence_depart_id  INT UNSIGNED     NOT NULL,
    agence_arrivee_id INT UNSIGNED     NOT NULL,
    date_depart       DATETIME         NOT NULL,
    date_arrivee      DATETIME         NOT NULL,
    places_total      TINYINT UNSIGNED NOT NULL,
    places_dispo      TINYINT UNSIGNED NOT NULL,
    auteur_id         INT UNSIGNED     NOT NULL,
    PRIMARY KEY (id),
    KEY idx_trajets_date_depart (date_depart),
    CONSTRAINT fk_trajets_agence_depart  FOREIGN KEY (agence_depart_id)  REFERENCES agences (id)      ON DELETE RESTRICT,
    CONSTRAINT fk_trajets_agence_arrivee FOREIGN KEY (agence_arrivee_id) REFERENCES agences (id)      ON DELETE RESTRICT,
    CONSTRAINT fk_trajets_auteur         FOREIGN KEY (auteur_id)         REFERENCES utilisateurs (id) ON DELETE CASCADE,
    CONSTRAINT ck_trajets_agences  CHECK (agence_depart_id <> agence_arrivee_id),
    CONSTRAINT ck_trajets_dates    CHECK (date_arrivee > date_depart),
    CONSTRAINT ck_trajets_places   CHECK (places_total >= 1 AND places_dispo <= places_total)
) ENGINE=InnoDB;
