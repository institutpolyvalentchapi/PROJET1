-- phpMyAdmin SQL Dump
-- version 4.1.14
-- http://www.phpmyadmin.net
--
-- Client :  127.0.0.1
-- Généré le :  Jeu 17 Décembre 2026 à 16:45
-- Version du serveur :  5.6.17
-- Version de PHP :  5.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8 */;

--
-- Base de données :  `agiec`
--

-- --------------------------------------------------------

--
-- Structure de la table `filieres`
--

CREATE TABLE IF NOT EXISTS `filieres` (
  `id_filiere` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `frais_inscription` decimal(12,0) NOT NULL DEFAULT '0' COMMENT 'en FCFA',
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_filiere`),
  UNIQUE KEY `uq_filieres_code` (`code`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=5 ;

--
-- Contenu de la table `filieres`
--

INSERT INTO `filieres` (`id_filiere`, `code`, `nom`, `frais_inscription`, `actif`) VALUES
(1, 'INFO', 'Informatique de gestion', '150000', 1),
(2, 'GEST', 'Gestion des entreprises', '150000', 1),
(3, 'SOIN', 'Sciences infirmières', '200000', 1),
(4, 'THEO', 'Théologie', '120000', 1);

-- --------------------------------------------------------

--
-- Structure de la table `historique_statuts`
--

CREATE TABLE IF NOT EXISTS `historique_statuts` (
  `id_historique` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_inscription` int(10) unsigned NOT NULL,
  `ancien_statut` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nouveau_statut` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_utilisateur` int(10) unsigned NOT NULL,
  `commentaire` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_changement` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_historique`),
  KEY `idx_hist_ins` (`id_inscription`),
  KEY `fk_hist_user` (`id_utilisateur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Structure de la table `inscriptions`
--

CREATE TABLE IF NOT EXISTS `inscriptions` (
  `id_inscription` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_etudiant` int(10) unsigned NOT NULL,
  `id_filiere` int(10) unsigned NOT NULL,
  `annee_academique` varchar(9) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'ex. 2026-2027',
  `date_naissance` date NOT NULL,
  `lieu_naissance` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sexe` enum('M','F') COLLATE utf8mb4_unicode_ci NOT NULL,
  `nationalite` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `adresse` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `statut` enum('brouillon','soumis','paiement_confirme','en_examen','valide','correction_demandee','rejete') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'brouillon',
  `motif_decision` text COLLATE utf8mb4_unicode_ci,
  `id_agent_decision` int(10) unsigned DEFAULT NULL,
  `date_creation` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_soumission` datetime DEFAULT NULL,
  `date_decision` datetime DEFAULT NULL,
  PRIMARY KEY (`id_inscription`),
  UNIQUE KEY `uq_inscription_etudiant_annee` (`id_etudiant`,`annee_academique`),
  KEY `idx_inscriptions_statut` (`statut`),
  KEY `fk_ins_filiere` (`id_filiere`),
  KEY `fk_ins_agent` (`id_agent_decision`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Structure de la table `notifications`
--

CREATE TABLE IF NOT EXISTS `notifications` (
  `id_notification` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_utilisateur` int(10) unsigned NOT NULL,
  `message` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lu` tinyint(1) NOT NULL DEFAULT '0',
  `date_creation` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_notification`),
  KEY `idx_notif_user` (`id_utilisateur`,`lu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Structure de la table `paiements`
--

CREATE TABLE IF NOT EXISTS `paiements` (
  `id_paiement` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_inscription` int(10) unsigned NOT NULL,
  `montant` decimal(12,0) NOT NULL,
  `mode_paiement` enum('mobile_money','virement','especes') COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'référence de la transaction ou du reçu',
  `date_paiement` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `statut` enum('en_attente','confirme','refuse') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente',
  `motif_refus` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_comptable` int(10) unsigned DEFAULT NULL,
  `date_verification` datetime DEFAULT NULL,
  PRIMARY KEY (`id_paiement`),
  UNIQUE KEY `uq_paiement_reference` (`reference`),
  KEY `idx_paiements_statut` (`statut`),
  KEY `fk_pai_ins` (`id_inscription`),
  KEY `fk_pai_cpt` (`id_comptable`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Structure de la table `pieces`
--

CREATE TABLE IF NOT EXISTS `pieces` (
  `id_piece` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_inscription` int(10) unsigned NOT NULL,
  `id_type` int(10) unsigned NOT NULL,
  `nom_original` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom_stocke` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'nom aléatoire sur le disque',
  `conforme` tinyint(1) DEFAULT NULL,
  `commentaire` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_depot` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_piece`),
  UNIQUE KEY `uq_piece_type` (`id_inscription`,`id_type`),
  KEY `fk_piece_type` (`id_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Structure de la table `types_pieces`
--

CREATE TABLE IF NOT EXISTS `types_pieces` (
  `id_type` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `libelle` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `obligatoire` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_type`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=7 ;

--
-- Contenu de la table `types_pieces`
--

INSERT INTO `types_pieces` (`id_type`, `libelle`, `obligatoire`) VALUES
(1, 'Acte de naissance', 1),
(2, 'Diplôme ou attestation (baccalauréat)', 1),
(3, 'Relevé de notes', 1),
(4, 'Pièce d’identité', 1),
(5, 'Photo d’identité', 1),
(6, 'Certificat médical', 0);

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

CREATE TABLE IF NOT EXISTS `utilisateurs` (
  `id_utilisateur` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nom` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telephone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mot_de_passe` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'haché avec password_hash()',
  `role` enum('etudiant','comptable','scolarite','recteur','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'etudiant',
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `date_creation` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_utilisateur`),
  UNIQUE KEY `uq_utilisateurs_email` (`email`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=6 ;

--
-- Contenu de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id_utilisateur`, `nom`, `prenom`, `email`, `telephone`, `mot_de_passe`, `role`, `actif`, `date_creation`) VALUES
(1, 'Administrateur', 'Système', 'admin@uac.test', NULL, '$2y$10$.tLk4lAFDGY7BYjGss0y8uw.mX0H6PqcrCAvFaTroC6JemVaJBGVm', 'admin', 1, '2026-12-17 16:44:20'),
(2, 'Comptable', 'Agent', 'comptable@uac.test', NULL, '$2y$10$.tLk4lAFDGY7BYjGss0y8uw.mX0H6PqcrCAvFaTroC6JemVaJBGVm', 'comptable', 1, '2026-12-17 16:44:20'),
(3, 'Scolarité', 'Agent', 'scolarite@uac.test', NULL, '$2y$10$.tLk4lAFDGY7BYjGss0y8uw.mX0H6PqcrCAvFaTroC6JemVaJBGVm', 'scolarite', 1, '2026-12-17 16:44:20'),
(4, 'Recteur', 'Le', 'recteur@uac.test', NULL, '$2y$10$.tLk4lAFDGY7BYjGss0y8uw.mX0H6PqcrCAvFaTroC6JemVaJBGVm', 'recteur', 1, '2026-12-17 16:44:20'),
(5, 'Étudiant', 'Test', 'etudiant@uac.test', '690000000', '$2y$10$.tLk4lAFDGY7BYjGss0y8uw.mX0H6PqcrCAvFaTroC6JemVaJBGVm', 'etudiant', 1, '2026-12-17 16:44:20');

--
-- Contraintes pour les tables exportées
--

--
-- Contraintes pour la table `historique_statuts`
--
ALTER TABLE `historique_statuts`
  ADD CONSTRAINT `fk_hist_ins` FOREIGN KEY (`id_inscription`) REFERENCES `inscriptions` (`id_inscription`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_hist_user` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs` (`id_utilisateur`);

--
-- Contraintes pour la table `inscriptions`
--
ALTER TABLE `inscriptions`
  ADD CONSTRAINT `fk_ins_etudiant` FOREIGN KEY (`id_etudiant`) REFERENCES `utilisateurs` (`id_utilisateur`),
  ADD CONSTRAINT `fk_ins_filiere` FOREIGN KEY (`id_filiere`) REFERENCES `filieres` (`id_filiere`),
  ADD CONSTRAINT `fk_ins_agent` FOREIGN KEY (`id_agent_decision`) REFERENCES `utilisateurs` (`id_utilisateur`);

--
-- Contraintes pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notif_user` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs` (`id_utilisateur`) ON DELETE CASCADE;

--
-- Contraintes pour la table `paiements`
--
ALTER TABLE `paiements`
  ADD CONSTRAINT `fk_pai_ins` FOREIGN KEY (`id_inscription`) REFERENCES `inscriptions` (`id_inscription`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pai_cpt` FOREIGN KEY (`id_comptable`) REFERENCES `utilisateurs` (`id_utilisateur`);

--
-- Contraintes pour la table `pieces`
--
ALTER TABLE `pieces`
  ADD CONSTRAINT `fk_piece_ins` FOREIGN KEY (`id_inscription`) REFERENCES `inscriptions` (`id_inscription`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_piece_type` FOREIGN KEY (`id_type`) REFERENCES `types_pieces` (`id_type`);

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
