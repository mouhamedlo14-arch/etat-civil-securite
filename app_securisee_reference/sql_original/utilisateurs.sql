-- =====================================================================
-- Comptes d'accès à l'application (authentification de l'espace admin)
-- À exécuter sur une base etat_civil déjà créée : ce script n'efface
-- aucune donnée (phpMyAdmin > base etat_civil > Importer).
-- Il est aussi inclus à la fin de etat_civil.sql.
-- =====================================================================
USE etat_civil;

CREATE TABLE IF NOT EXISTS UTILISATEUR (
    id_utilisateur    INT           NOT NULL AUTO_INCREMENT,
    login             VARCHAR(30)   NOT NULL,
    mot_de_passe      VARCHAR(255)  NOT NULL,          -- hash password_hash() (bcrypt), jamais en clair
    nom_complet       VARCHAR(100)  NOT NULL,
    role              ENUM('ADMIN','OFFICIER') NOT NULL DEFAULT 'OFFICIER',
    matricule         VARCHAR(15)   NULL,              -- officier d'état civil associé (facultatif)
    actif             BOOLEAN       NOT NULL DEFAULT TRUE,
    derniere_connexion DATETIME     NULL,
    CONSTRAINT pk_utilisateur PRIMARY KEY (id_utilisateur),
    CONSTRAINT uq_utilisateur_login UNIQUE (login),
    CONSTRAINT fk_utilisateur_officier FOREIGN KEY (matricule)
        REFERENCES OFFICIER (matricule) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE = InnoDB;

-- Comptes de démonstration (mots de passe indiqués dans le README)
INSERT IGNORE INTO UTILISATEUR (login, mot_de_passe, nom_complet, role, matricule) VALUES
 ('admin',   '$2y$10$dOQ8eGxTerR3YE8xi7ftIOHOB5HYUd5SU4qnxFU9StMQY16qZccV6', 'Administrateur', 'ADMIN', NULL),
 ('oec1001', '$2y$10$R7dQGkwmekHsHcEGN.1sVugAKm2EMS058T2y86vq4FTtClUOTTP/y', 'Aminata DIOP', 'OFFICIER', 'OEC-1001');
