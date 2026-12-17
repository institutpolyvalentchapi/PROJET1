-- ============================================================
--  AGIEC : Application de gestion des inscriptions de l'UAC
--  Base de données MySQL / MariaDB (utf8mb4)
--  Import : mysql -u root -p < sql/agiec.sql
--           (ou phpMyAdmin > Importer)
-- ============================================================

CREATE DATABASE IF NOT EXISTS agiec
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE agiec;
SET NAMES utf8mb4;   -- indispensable : garantit les accents quel que soit le client d'import

-- ------------------------------------------------------------
-- Comptes utilisateurs (étudiants et personnel) : BF-01, BF-02, BF-10
-- RG-01 : un compte personnel par utilisateur
-- RG-02 : e-mail unique
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS utilisateurs (
  id_utilisateur INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom            VARCHAR(80)  NOT NULL,
  prenom         VARCHAR(80)  NOT NULL,
  email          VARCHAR(150) NOT NULL,
  telephone      VARCHAR(30)  NULL,
  mot_de_passe   VARCHAR(255) NOT NULL COMMENT 'haché avec password_hash()',
  role           ENUM('etudiant','comptable','scolarite','recteur','admin') NOT NULL DEFAULT 'etudiant',
  actif          TINYINT(1)   NOT NULL DEFAULT 1,
  date_creation  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_utilisateur),
  UNIQUE KEY uq_utilisateurs_email (email)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Filières de formation et frais d'inscription : BF-03
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS filieres (
  id_filiere        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code              VARCHAR(20)  NOT NULL,
  nom               VARCHAR(120) NOT NULL,
  frais_inscription DECIMAL(12,0) NOT NULL DEFAULT 0 COMMENT 'en FCFA',
  actif             TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id_filiere),
  UNIQUE KEY uq_filieres_code (code)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Liste des pièces justificatives exigées : BF-04
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS types_pieces (
  id_type     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle     VARCHAR(120) NOT NULL,
  obligatoire TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id_type)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Dossiers d'inscription : BF-03, BF-05, BF-08, BF-09
-- Un étudiant a un seul dossier par année académique.
-- statut : cycle de vie du dossier (voir historique_statuts)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS inscriptions (
  id_inscription   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_etudiant      INT UNSIGNED NOT NULL,
  id_filiere       INT UNSIGNED NOT NULL,
  annee_academique VARCHAR(9)   NOT NULL COMMENT 'ex. 2026-2027',
  date_naissance   DATE         NOT NULL,
  lieu_naissance   VARCHAR(100) NOT NULL,
  sexe             ENUM('M','F') NOT NULL,
  nationalite      VARCHAR(60)  NOT NULL,
  adresse          VARCHAR(255) NOT NULL,
  statut           ENUM('brouillon','soumis','paiement_confirme','en_examen',
                        'valide','correction_demandee','rejete') NOT NULL DEFAULT 'brouillon',
  motif_decision   TEXT         NULL,
  id_agent_decision INT UNSIGNED NULL,
  date_creation    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_soumission  DATETIME     NULL,
  date_decision    DATETIME     NULL,
  PRIMARY KEY (id_inscription),
  UNIQUE KEY uq_inscription_etudiant_annee (id_etudiant, annee_academique),
  KEY idx_inscriptions_statut (statut),
  CONSTRAINT fk_ins_etudiant FOREIGN KEY (id_etudiant) REFERENCES utilisateurs (id_utilisateur),
  CONSTRAINT fk_ins_filiere  FOREIGN KEY (id_filiere)  REFERENCES filieres (id_filiere),
  CONSTRAINT fk_ins_agent    FOREIGN KEY (id_agent_decision) REFERENCES utilisateurs (id_utilisateur)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Pièces justificatives déposées : BF-04, BF-05
-- conforme : NULL = pas encore examinée, 1 = conforme, 0 = non conforme
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pieces (
  id_piece       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_inscription INT UNSIGNED NOT NULL,
  id_type        INT UNSIGNED NOT NULL,
  nom_original   VARCHAR(255) NOT NULL,
  nom_stocke     VARCHAR(80)  NOT NULL COMMENT 'nom aléatoire sur le disque',
  conforme       TINYINT(1)   NULL,
  commentaire    VARCHAR(255) NULL,
  date_depot     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_piece),
  UNIQUE KEY uq_piece_type (id_inscription, id_type),
  CONSTRAINT fk_piece_ins  FOREIGN KEY (id_inscription) REFERENCES inscriptions (id_inscription) ON DELETE CASCADE,
  CONSTRAINT fk_piece_type FOREIGN KEY (id_type) REFERENCES types_pieces (id_type)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Paiements des frais d'inscription : BF-07
-- RG-06 : paiement vérifié par la comptabilité avant la scolarité
-- RG-07 : seul un comptable confirme (id_comptable)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS paiements (
  id_paiement       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_inscription    INT UNSIGNED NOT NULL,
  montant           DECIMAL(12,0) NOT NULL,
  mode_paiement     ENUM('mobile_money','virement','especes') NOT NULL,
  reference         VARCHAR(80)  NOT NULL COMMENT 'référence de la transaction ou du reçu',
  date_paiement     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  statut            ENUM('en_attente','confirme','refuse') NOT NULL DEFAULT 'en_attente',
  motif_refus       VARCHAR(255) NULL,
  id_comptable      INT UNSIGNED NULL,
  date_verification DATETIME     NULL,
  PRIMARY KEY (id_paiement),
  UNIQUE KEY uq_paiement_reference (reference),
  KEY idx_paiements_statut (statut),
  CONSTRAINT fk_pai_ins FOREIGN KEY (id_inscription) REFERENCES inscriptions (id_inscription) ON DELETE CASCADE,
  CONSTRAINT fk_pai_cpt FOREIGN KEY (id_comptable)   REFERENCES utilisateurs (id_utilisateur)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Historique des changements de statut : BF-06, BNF-09, RG-11
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS historique_statuts (
  id_historique   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_inscription  INT UNSIGNED NOT NULL,
  ancien_statut   VARCHAR(30)  NULL,
  nouveau_statut  VARCHAR(30)  NOT NULL,
  id_utilisateur  INT UNSIGNED NOT NULL,
  commentaire     VARCHAR(255) NULL,
  date_changement DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_historique),
  KEY idx_hist_ins (id_inscription),
  CONSTRAINT fk_hist_ins  FOREIGN KEY (id_inscription) REFERENCES inscriptions (id_inscription) ON DELETE CASCADE,
  CONSTRAINT fk_hist_user FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs (id_utilisateur)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Notifications envoyées aux étudiants : BF-06
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
  id_notification INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_utilisateur  INT UNSIGNED NOT NULL,
  message         VARCHAR(255) NOT NULL,
  lu              TINYINT(1)   NOT NULL DEFAULT 0,
  date_creation   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_notification),
  KEY idx_notif_user (id_utilisateur, lu),
  CONSTRAINT fk_notif_user FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs (id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
--  DONNÉES DE DÉMONSTRATION
--  Tous les comptes ci-dessous ont le mot de passe : Uac@2026
--  À CHANGER avant toute mise en service réelle.
-- ============================================================
INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, role) VALUES
 ('Administrateur', 'Système', 'admin@uac.test',     NULL, '$2y$10$.tLk4lAFDGY7BYjGss0y8uw.mX0H6PqcrCAvFaTroC6JemVaJBGVm', 'admin'),
 ('Comptable',      'Agent',   'comptable@uac.test', NULL, '$2y$10$.tLk4lAFDGY7BYjGss0y8uw.mX0H6PqcrCAvFaTroC6JemVaJBGVm', 'comptable'),
 ('Scolarité',      'Agent',   'scolarite@uac.test', NULL, '$2y$10$.tLk4lAFDGY7BYjGss0y8uw.mX0H6PqcrCAvFaTroC6JemVaJBGVm', 'scolarite'),
 ('Recteur',        'Le',      'recteur@uac.test',   NULL, '$2y$10$.tLk4lAFDGY7BYjGss0y8uw.mX0H6PqcrCAvFaTroC6JemVaJBGVm', 'recteur'),
 ('Étudiant',       'Test',    'etudiant@uac.test',  '690000000', '$2y$10$.tLk4lAFDGY7BYjGss0y8uw.mX0H6PqcrCAvFaTroC6JemVaJBGVm', 'etudiant');

-- Filières d'exemple et frais fictifs : à remplacer par les vraies données de l'UAC
INSERT INTO filieres (code, nom, frais_inscription) VALUES
 ('INFO', 'Informatique de gestion',   150000),
 ('GEST', 'Gestion des entreprises',   150000),
 ('SOIN', 'Sciences infirmières',      200000),
 ('THEO', 'Théologie',                 120000);

INSERT INTO types_pieces (libelle, obligatoire) VALUES
 ('Acte de naissance',                         1),
 ('Diplôme ou attestation (baccalauréat)',     1),
 ('Relevé de notes',                           1),
 ('Pièce d’identité',                          1),
 ('Photo d’identité',                          1),
 ('Certificat médical',                        0);
