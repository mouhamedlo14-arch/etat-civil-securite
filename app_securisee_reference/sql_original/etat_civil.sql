-- =====================================================================
--  Projet SIMAC P12 - Bases de données relationnelles (UNCHK 2025-2026)
--  Gestion des états civils d'une commune
--  Script de création de la base de données MySQL / MariaDB
-- =====================================================================

DROP DATABASE IF EXISTS etat_civil;
CREATE DATABASE etat_civil CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE etat_civil;

-- ---------------------------------------------------------------------
-- Découpage administratif
-- ---------------------------------------------------------------------
CREATE TABLE REGION (
    id_region      INT          NOT NULL AUTO_INCREMENT,
    nom_region     VARCHAR(50)  NOT NULL,
    CONSTRAINT pk_region PRIMARY KEY (id_region),
    CONSTRAINT uq_region_nom UNIQUE (nom_region)
) ENGINE = InnoDB;

CREATE TABLE DEPARTEMENT (
    id_departement  INT          NOT NULL AUTO_INCREMENT,
    nom_departement VARCHAR(50)  NOT NULL,
    id_region       INT          NOT NULL,
    CONSTRAINT pk_departement PRIMARY KEY (id_departement),
    CONSTRAINT fk_departement_region FOREIGN KEY (id_region)
        REFERENCES REGION (id_region) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

CREATE TABLE COMMUNE (
    num_commune     INT          NOT NULL,
    nom_commune     VARCHAR(60)  NOT NULL,
    id_departement  INT          NOT NULL,
    CONSTRAINT pk_commune PRIMARY KEY (num_commune),
    CONSTRAINT fk_commune_departement FOREIGN KEY (id_departement)
        REFERENCES DEPARTEMENT (id_departement) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Localisation géographique (y compris l'étranger)
-- ---------------------------------------------------------------------
CREATE TABLE PAYS (
    code_pays   CHAR(3)      NOT NULL,          -- code ISO 3166 alpha-3 (SEN, FRA...)
    nom_pays    VARCHAR(60)  NOT NULL,
    CONSTRAINT pk_pays PRIMARY KEY (code_pays)
) ENGINE = InnoDB;

CREATE TABLE VILLE (
    id_ville    INT          NOT NULL AUTO_INCREMENT,
    nom_ville   VARCHAR(60)  NOT NULL,
    code_pays   CHAR(3)      NOT NULL,
    CONSTRAINT pk_ville PRIMARY KEY (id_ville),
    CONSTRAINT uq_ville UNIQUE (nom_ville, code_pays),
    CONSTRAINT fk_ville_pays FOREIGN KEY (code_pays)
        REFERENCES PAYS (code_pays) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Bureau d'état civil, officiers et registres
-- ---------------------------------------------------------------------
CREATE TABLE BUREAU (
    id_bureau        INT          NOT NULL AUTO_INCREMENT,
    nom_bureau       VARCHAR(80)  NOT NULL,
    adresse_bureau   VARCHAR(120),
    tel_bureau       VARCHAR(20),
    num_commune      INT          NOT NULL,
    id_ville         INT          NOT NULL,
    CONSTRAINT pk_bureau PRIMARY KEY (id_bureau),
    CONSTRAINT fk_bureau_commune FOREIGN KEY (num_commune)
        REFERENCES COMMUNE (num_commune) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_bureau_ville FOREIGN KEY (id_ville)
        REFERENCES VILLE (id_ville) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

CREATE TABLE OFFICIER (
    matricule           VARCHAR(15)  NOT NULL,
    nom_officier        VARCHAR(50)  NOT NULL,
    prenom_officier     VARCHAR(60)  NOT NULL,
    date_prise_service  DATE         NOT NULL,
    id_bureau           INT          NOT NULL,
    CONSTRAINT pk_officier PRIMARY KEY (matricule),
    CONSTRAINT fk_officier_bureau FOREIGN KEY (id_bureau)
        REFERENCES BUREAU (id_bureau) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

CREATE TABLE REGISTRE (
    id_registre     INT          NOT NULL AUTO_INCREMENT,
    num_registre    INT          NOT NULL,
    annee           YEAR         NOT NULL,
    type_registre   ENUM('NAISSANCE','DECES') NOT NULL,
    id_bureau       INT          NOT NULL,
    CONSTRAINT pk_registre PRIMARY KEY (id_registre),
    -- un registre est identifié par son numéro et son année au sein d'un bureau
    CONSTRAINT uq_registre UNIQUE (id_bureau, num_registre, annee),
    CONSTRAINT fk_registre_bureau FOREIGN KEY (id_bureau)
        REFERENCES BUREAU (id_bureau) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Acteurs externes : établissements de santé et déclarants
-- ---------------------------------------------------------------------
CREATE TABLE ETABLISSEMENT_SANTE (
    id_etablissement    INT          NOT NULL AUTO_INCREMENT,
    nom_etablissement   VARCHAR(100) NOT NULL,
    type_etablissement  ENUM('HOPITAL','CLINIQUE','CENTRE_SANTE','POSTE_SANTE','MATERNITE') NOT NULL,
    adresse_etab        VARCHAR(120),
    id_ville            INT          NOT NULL,
    CONSTRAINT pk_etablissement PRIMARY KEY (id_etablissement),
    CONSTRAINT fk_etablissement_ville FOREIGN KEY (id_ville)
        REFERENCES VILLE (id_ville) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

CREATE TABLE DECLARANT (
    id_declarant        INT          NOT NULL AUTO_INCREMENT,
    num_piece_identite  VARCHAR(20)  NOT NULL,       -- CNI ou passeport
    nom_declarant       VARCHAR(50)  NOT NULL,
    prenom_declarant    VARCHAR(60)  NOT NULL,
    adresse_declarant   VARCHAR(120),
    tel_declarant       VARCHAR(20),
    CONSTRAINT pk_declarant PRIMARY KEY (id_declarant),
    CONSTRAINT uq_declarant_piece UNIQUE (num_piece_identite)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Actes d'état civil
-- ---------------------------------------------------------------------
CREATE TABLE ACTE_NAISSANCE (
    num_acte_naissance      INT          NOT NULL AUTO_INCREMENT,   -- numéro d'enregistrement
    date_enregistrement     DATE         NOT NULL,
    nom_enfant              VARCHAR(50)  NOT NULL,
    prenom_enfant           VARCHAR(60)  NOT NULL,
    sexe                    ENUM('M','F') NOT NULL,
    date_naissance          DATE         NOT NULL,
    heure_naissance         TIME,
    nom_pere                VARCHAR(50),
    prenom_pere             VARCHAR(60),
    nom_mere                VARCHAR(50)  NOT NULL,
    prenom_mere             VARCHAR(60)  NOT NULL,
    prenom_gp_paternel      VARCHAR(60),   -- grand-père paternel
    prenom_gm_paternelle    VARCHAR(60),   -- grand-mère paternelle
    prenom_gp_maternel      VARCHAR(60),   -- grand-père maternel
    prenom_gm_maternelle    VARCHAR(60),   -- grand-mère maternelle
    num_certificat_naiss    VARCHAR(30)  NOT NULL,
    date_certificat_naiss   DATE         NOT NULL,
    qualite_declarant       ENUM('PERE','MERE','TUTEUR') NOT NULL,
    id_registre             INT          NOT NULL,
    matricule               VARCHAR(15)  NOT NULL,
    id_declarant            INT          NOT NULL,
    id_ville_naissance      INT          NOT NULL,
    id_etablissement        INT          NOT NULL,
    CONSTRAINT pk_acte_naissance PRIMARY KEY (num_acte_naissance),
    CONSTRAINT uq_certificat_naiss UNIQUE (num_certificat_naiss),
    CONSTRAINT ck_dates_naiss CHECK (date_naissance <= date_enregistrement),
    CONSTRAINT fk_an_registre FOREIGN KEY (id_registre)
        REFERENCES REGISTRE (id_registre) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_an_officier FOREIGN KEY (matricule)
        REFERENCES OFFICIER (matricule) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_an_declarant FOREIGN KEY (id_declarant)
        REFERENCES DECLARANT (id_declarant) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_an_ville FOREIGN KEY (id_ville_naissance)
        REFERENCES VILLE (id_ville) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_an_etablissement FOREIGN KEY (id_etablissement)
        REFERENCES ETABLISSEMENT_SANTE (id_etablissement) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

CREATE TABLE ACTE_DECES (
    num_acte_deces          INT          NOT NULL AUTO_INCREMENT,
    date_enregistrement     DATE         NOT NULL,
    date_deces              DATE         NOT NULL,
    heure_deces             TIME,
    lieu_deces              VARCHAR(120) NOT NULL,   -- précision : domicile, hôpital, adresse...
    num_certificat_deces    VARCHAR(30)  NOT NULL,
    date_certificat_deces   DATE         NOT NULL,
    nom_medecin_legiste     VARCHAR(100) NOT NULL,
    qualite_declarant       VARCHAR(30)  NOT NULL,   -- lien de parenté avec le défunt
    num_acte_naissance      INT          NOT NULL,   -- acte de naissance du défunt
    id_registre             INT          NOT NULL,
    matricule               VARCHAR(15)  NOT NULL,
    id_declarant            INT          NOT NULL,
    id_ville_deces          INT          NOT NULL,
    CONSTRAINT pk_acte_deces PRIMARY KEY (num_acte_deces),
    CONSTRAINT uq_certificat_deces UNIQUE (num_certificat_deces),
    CONSTRAINT uq_deces_naissance UNIQUE (num_acte_naissance),  -- une personne ne décède qu'une fois
    CONSTRAINT ck_dates_deces CHECK (date_deces <= date_enregistrement),
    CONSTRAINT fk_ad_naissance FOREIGN KEY (num_acte_naissance)
        REFERENCES ACTE_NAISSANCE (num_acte_naissance) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ad_registre FOREIGN KEY (id_registre)
        REFERENCES REGISTRE (id_registre) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ad_officier FOREIGN KEY (matricule)
        REFERENCES OFFICIER (matricule) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ad_declarant FOREIGN KEY (id_declarant)
        REFERENCES DECLARANT (id_declarant) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ad_ville FOREIGN KEY (id_ville_deces)
        REFERENCES VILLE (id_ville) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Règles de gestion non exprimables par une simple contrainte
-- ---------------------------------------------------------------------
DELIMITER //

-- Une naissance doit être inscrite dans un registre de NAISSANCE,
-- par un officier du même bureau que le registre.
CREATE TRIGGER trg_an_controle BEFORE INSERT ON ACTE_NAISSANCE
FOR EACH ROW
BEGIN
    DECLARE v_type VARCHAR(10);
    DECLARE v_bureau_reg INT;
    DECLARE v_bureau_off INT;
    SELECT type_registre, id_bureau INTO v_type, v_bureau_reg
      FROM REGISTRE WHERE id_registre = NEW.id_registre;
    SELECT id_bureau INTO v_bureau_off FROM OFFICIER WHERE matricule = NEW.matricule;
    IF v_type <> 'NAISSANCE' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le registre choisi n''est pas un registre de naissances';
    END IF;
    IF v_bureau_reg <> v_bureau_off THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'L''officier n''appartient pas au bureau du registre';
    END IF;
END //

-- Un décès doit être inscrit dans un registre de DECES, par un officier du même
-- bureau, et la date de décès ne peut précéder la date de naissance.
CREATE TRIGGER trg_ad_controle BEFORE INSERT ON ACTE_DECES
FOR EACH ROW
BEGIN
    DECLARE v_type VARCHAR(10);
    DECLARE v_bureau_reg INT;
    DECLARE v_bureau_off INT;
    DECLARE v_date_naiss DATE;
    SELECT type_registre, id_bureau INTO v_type, v_bureau_reg
      FROM REGISTRE WHERE id_registre = NEW.id_registre;
    SELECT id_bureau INTO v_bureau_off FROM OFFICIER WHERE matricule = NEW.matricule;
    SELECT date_naissance INTO v_date_naiss
      FROM ACTE_NAISSANCE WHERE num_acte_naissance = NEW.num_acte_naissance;
    IF v_type <> 'DECES' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le registre choisi n''est pas un registre de décès';
    END IF;
    IF v_bureau_reg <> v_bureau_off THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'L''officier n''appartient pas au bureau du registre';
    END IF;
    IF NEW.date_deces < v_date_naiss THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La date de décès précède la date de naissance';
    END IF;
END //

DELIMITER ;

-- ---------------------------------------------------------------------
-- Vue utilisée par l'interface : liste des déclarations
-- ---------------------------------------------------------------------
CREATE VIEW V_DECLARATIONS AS
SELECT 'NAISSANCE' AS type_acte, an.num_acte_naissance AS num_acte,
       an.date_enregistrement, an.nom_enfant AS nom, an.prenom_enfant AS prenom,
       an.date_naissance AS date_evenement, r.annee, r.num_registre, r.id_bureau,
       CONCAT(d.prenom_declarant, ' ', d.nom_declarant) AS declarant,
       CONCAT(o.prenom_officier, ' ', o.nom_officier) AS officier
  FROM ACTE_NAISSANCE an
  JOIN REGISTRE r  ON r.id_registre = an.id_registre
  JOIN DECLARANT d ON d.id_declarant = an.id_declarant
  JOIN OFFICIER o  ON o.matricule = an.matricule
UNION ALL
SELECT 'DECES', ad.num_acte_deces, ad.date_enregistrement, an.nom_enfant, an.prenom_enfant,
       ad.date_deces, r.annee, r.num_registre, r.id_bureau,
       CONCAT(d.prenom_declarant, ' ', d.nom_declarant),
       CONCAT(o.prenom_officier, ' ', o.nom_officier)
  FROM ACTE_DECES ad
  JOIN ACTE_NAISSANCE an ON an.num_acte_naissance = ad.num_acte_naissance
  JOIN REGISTRE r  ON r.id_registre = ad.id_registre
  JOIN DECLARANT d ON d.id_declarant = ad.id_declarant
  JOIN OFFICIER o  ON o.matricule = ad.matricule;

-- =====================================================================
--  Jeu de données de test
-- =====================================================================
INSERT INTO REGION (id_region, nom_region) VALUES
 (1,'Dakar'), (2,'Thiès'), (3,'Saint-Louis');

INSERT INTO DEPARTEMENT (id_departement, nom_departement, id_region) VALUES
 (1,'Dakar',1), (2,'Pikine',1), (3,'Guédiawaye',1), (4,'Rufisque',1),
 (5,'Thiès',2), (6,'Mbour',2), (7,'Saint-Louis',3);

INSERT INTO COMMUNE (num_commune, nom_commune, id_departement) VALUES
 (101,'Dakar-Plateau',1), (102,'Médina',1), (103,'Grand-Yoff',1), (104,'Parcelles Assainies',1),
 (201,'Pikine Nord',2), (301,'Golf Sud',3), (401,'Rufisque Est',4),
 (501,'Thiès Nord',5), (601,'Mbour',6), (701,'Saint-Louis',7);

INSERT INTO PAYS (code_pays, nom_pays) VALUES
 ('SEN','Sénégal'), ('FRA','France'), ('MLI','Mali'), ('GMB','Gambie'),
 ('CIV','Côte d''Ivoire'), ('MAR','Maroc'), ('ESP','Espagne'), ('ITA','Italie'), ('USA','États-Unis');

INSERT INTO VILLE (id_ville, nom_ville, code_pays) VALUES
 (1,'Dakar','SEN'), (2,'Pikine','SEN'), (3,'Guédiawaye','SEN'), (4,'Rufisque','SEN'),
 (5,'Thiès','SEN'), (6,'Mbour','SEN'), (7,'Saint-Louis','SEN'),
 (8,'Paris','FRA'), (9,'Bamako','MLI'), (10,'Banjul','GMB'), (11,'Abidjan','CIV'),
 (12,'Casablanca','MAR'), (13,'Madrid','ESP'), (14,'Milan','ITA'), (15,'New York','USA');

INSERT INTO BUREAU (id_bureau, nom_bureau, adresse_bureau, tel_bureau, num_commune, id_ville) VALUES
 (1,'Centre principal d''état civil de Dakar-Plateau','Place de l''Indépendance','33 821 00 01',101,1),
 (2,'Centre d''état civil de Grand-Yoff','Avenue Cheikh A. Diop','33 827 00 02',103,1),
 (3,'Centre d''état civil de Thiès Nord','Rue de la Mairie','33 951 00 03',501,5);

INSERT INTO OFFICIER (matricule, nom_officier, prenom_officier, date_prise_service, id_bureau) VALUES
 ('OEC-1001','DIOP','Aminata','2019-03-01',1),
 ('OEC-1002','NDIAYE','Moussa','2021-09-15',1),
 ('OEC-2001','FALL','Ibrahima','2020-01-10',2),
 ('OEC-3001','SARR','Fatou','2022-06-01',3),
 ('OEC-0501','NIANG','Abdoulaye','1948-01-05',1);

INSERT INTO REGISTRE (id_registre, num_registre, annee, type_registre, id_bureau) VALUES
 (1,1,2025,'NAISSANCE',1), (2,2,2025,'DECES',1),
 (3,1,2026,'NAISSANCE',1), (4,2,2026,'DECES',1),
 (5,1,2026,'NAISSANCE',2), (6,2,2026,'DECES',2),
 (7,1,2026,'NAISSANCE',3), (8,2,2026,'DECES',3),
 (9,1,1950,'NAISSANCE',1);

INSERT INTO ETABLISSEMENT_SANTE (id_etablissement, nom_etablissement, type_etablissement, adresse_etab, id_ville) VALUES
 (1,'Hôpital Principal de Dakar','HOPITAL','Avenue Nelson Mandela',1),
 (2,'Hôpital Aristide Le Dantec','HOPITAL','Avenue Pasteur',1),
 (3,'Clinique de la Madeleine','CLINIQUE','Avenue des Jambaars',1),
 (4,'Centre de santé de Grand-Yoff','CENTRE_SANTE','Grand-Yoff',1),
 (5,'Hôpital régional de Thiès','HOPITAL','Route de Dakar',5),
 (6,'Hôpital Necker','HOPITAL','Rue de Sèvres',8),
 (7,'Hôpital Gabriel Touré','HOPITAL','Centre-ville',9);

INSERT INTO DECLARANT (id_declarant, num_piece_identite, nom_declarant, prenom_declarant, adresse_declarant, tel_declarant) VALUES
 (1,'1751199000123','SECK','Mamadou','Grand-Yoff, Dakar','77 123 45 67'),
 (2,'2751199000456','BA','Awa','Médina, Dakar','76 234 56 78'),
 (3,'1751199000789','GUEYE','Ousmane','Thiès Nord','78 345 67 89'),
 (4,'1201192000999','SECK','Modou','Médina, Dakar',NULL);

INSERT INTO ACTE_NAISSANCE (num_acte_naissance, date_enregistrement, nom_enfant, prenom_enfant, sexe,
    date_naissance, heure_naissance, nom_pere, prenom_pere, nom_mere, prenom_mere,
    prenom_gp_paternel, prenom_gm_paternelle, prenom_gp_maternel, prenom_gm_maternelle,
    num_certificat_naiss, date_certificat_naiss, qualite_declarant,
    id_registre, matricule, id_declarant, id_ville_naissance, id_etablissement) VALUES
 (1,'1950-05-15','SECK','Abdou','M','1950-05-12','10:00:00','SECK','Modou','DIALLO','Coumba',
   'Massamba','Yacine','Samba','Penda','LDT-1950-0087','1950-05-12','PERE',9,'OEC-0501',4,1,2),
 (2,'2025-11-03','SECK','Aïcha','F','2025-10-28','08:45:00','SECK','Mamadou','BA','Awa',
   'Abdou','Khady','Alioune','Mariama','HPD-2025-1187','2025-10-28','PERE',1,'OEC-1001',1,1,1),
 (3,'2026-01-14','BA','Cheikh','M','2026-01-09','14:20:00','BA','Ibrahima','NDOUR','Ndèye',
   'Lamine','Astou','Babacar','Seynabou','CLM-2026-0042','2026-01-09','MERE',3,'OEC-1002',2,1,3),
 (4,'2026-03-02','GUEYE','Mariama','F','2026-02-20','23:05:00','GUEYE','Ousmane','KANE','Rokhaya',
   'Moustapha','Fatou','Demba','Aïssatou','HRT-2026-0310','2026-02-20','PERE',7,'OEC-3001',3,5,5),
 (5,'2026-04-18','SECK','Youssou','M','2026-03-30','06:10:00','SECK','Mamadou','BA','Awa',
   'Abdou','Khady','Alioune','Mariama','NCK-2026-7781','2026-03-31','PERE',5,'OEC-2001',1,8,6);

INSERT INTO ACTE_DECES (num_acte_deces, date_enregistrement, date_deces, heure_deces, lieu_deces,
    num_certificat_deces, date_certificat_deces, nom_medecin_legiste, qualite_declarant,
    num_acte_naissance, id_registre, matricule, id_declarant, id_ville_deces) VALUES
 (1,'2026-05-06','2026-05-04','17:30:00','Hôpital Principal de Dakar',
  'CML-2026-0215','2026-05-04','Dr Pape Ndiaye','Fils',1,4,'OEC-1002',1,1);

-- Les AUTO_INCREMENT repartent après les données de test
ALTER TABLE ACTE_NAISSANCE AUTO_INCREMENT = 6;
ALTER TABLE ACTE_DECES     AUTO_INCREMENT = 2;

-- Comptes d'accès à l'application (voir aussi sql/utilisateurs.sql)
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
