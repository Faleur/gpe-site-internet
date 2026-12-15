-- ==========================================================
-- Espace GPE : comptes, cours, devoirs et notes
-- À exécuter sur la base gpe_data (créée par gpe_data.sql).
-- Exécuté automatiquement au premier accès à /espace/.
-- ==========================================================

CREATE TABLE IF NOT EXISTS `utilisateurs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nom` VARCHAR(100) NOT NULL,
  `prenom` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `telephone` VARCHAR(50) DEFAULT NULL,
  `mot_de_passe` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','formateur','apprenant','candidat') NOT NULL DEFAULT 'candidat',
  `parcours_numero` INT DEFAULT NULL,
  `promotion` VARCHAR(50) DEFAULT NULL,
  `fonction` VARCHAR(255) DEFAULT NULL,
  `candidature_id` INT DEFAULT NULL,
  `actif` TINYINT(1) NOT NULL DEFAULT 1,
  `derniere_connexion` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cours` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(30) NOT NULL,
  `titre` VARCHAR(255) NOT NULL,
  `parcours_numero` INT DEFAULT NULL,
  `semestre` VARCHAR(20) DEFAULT 'S1',
  `credits` INT DEFAULT 3,
  `formateur_id` INT DEFAULT NULL,
  `description` TEXT,
  `actif` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_cours_formateur` FOREIGN KEY (`formateur_id`) REFERENCES `utilisateurs`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inscriptions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `cours_id` INT NOT NULL,
  `apprenant_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_inscription` (`cours_id`, `apprenant_id`),
  CONSTRAINT `fk_insc_cours` FOREIGN KEY (`cours_id`) REFERENCES `cours`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_insc_user` FOREIGN KEY (`apprenant_id`) REFERENCES `utilisateurs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ressources` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `cours_id` INT NOT NULL,
  `auteur_id` INT DEFAULT NULL,
  `type` ENUM('annonce','document','lien','video') NOT NULL DEFAULT 'annonce',
  `titre` VARCHAR(255) NOT NULL,
  `contenu` TEXT,
  `url` VARCHAR(500) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_res_cours` FOREIGN KEY (`cours_id`) REFERENCES `cours`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_res_auteur` FOREIGN KEY (`auteur_id`) REFERENCES `utilisateurs`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `devoirs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `cours_id` INT NOT NULL,
  `type` ENUM('devoir','examen') NOT NULL DEFAULT 'devoir',
  `titre` VARCHAR(255) NOT NULL,
  `consigne` TEXT,
  `date_limite` DATETIME DEFAULT NULL,
  `bareme` DECIMAL(5,2) NOT NULL DEFAULT 20,
  `coefficient` DECIMAL(4,2) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_dev_cours` FOREIGN KEY (`cours_id`) REFERENCES `cours`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `remises` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `devoir_id` INT NOT NULL,
  `apprenant_id` INT NOT NULL,
  `texte` TEXT,
  `lien` VARCHAR(500) DEFAULT NULL,
  `note` DECIMAL(5,2) DEFAULT NULL,
  `commentaire` TEXT,
  `remis_le` DATETIME DEFAULT NULL,
  `corrige_le` DATETIME DEFAULT NULL,
  UNIQUE KEY `uq_remise` (`devoir_id`, `apprenant_id`),
  CONSTRAINT `fk_rem_devoir` FOREIGN KEY (`devoir_id`) REFERENCES `devoirs`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rem_user` FOREIGN KEY (`apprenant_id`) REFERENCES `utilisateurs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notes_internes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `entite` VARCHAR(40) NOT NULL,
  `entite_id` INT NOT NULL,
  `auteur_id` INT DEFAULT NULL,
  `texte` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_entite` (`entite`, `entite_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
