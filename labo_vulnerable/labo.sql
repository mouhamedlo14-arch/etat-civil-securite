-- =====================================================================
-- LABORATOIRE VOLONTAIREMENT VULNÉRABLE — usage pédagogique, en local uniquement
-- Base séparée : etat_civil_labo (copie de etat_civil). Ne jamais déployer.
-- Faille simulée : mots de passe stockés EN CLAIR, mot de passe par défaut.
-- =====================================================================
USE etat_civil_labo;

DROP TABLE IF EXISTS COMPTE;
CREATE TABLE COMPTE (
    id_compte    INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    login        VARCHAR(30)  NOT NULL,
    mot_de_passe VARCHAR(50)  NOT NULL,      -- VULNÉRABLE : en clair
    nom_complet  VARCHAR(100) NOT NULL,
    role         VARCHAR(20)  NOT NULL
) ENGINE = InnoDB;

INSERT INTO COMPTE (login, mot_de_passe, nom_complet, role) VALUES
 ('admin',   'admin',      'Administrateur', 'ADMIN'),     -- identifiants par défaut
 ('aminata', 'diop1990',   'Aminata DIOP',   'OFFICIER'),
 ('moussa',  'azerty',     'Moussa NDIAYE',  'OFFICIER');
