-- ==========================================================
-- Cours en ligne payants : catalogue, leçons, commandes,
-- paiements, accès, avis. Exécuté par espace/inc/schema.php.
-- ==========================================================

CREATE TABLE IF NOT EXISTS `cours_ligne` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(120) NOT NULL UNIQUE,
  `titre` VARCHAR(255) NOT NULL,
  `resume` VARCHAR(400) NOT NULL,
  `description` TEXT,
  `objectifs` TEXT,
  `prerequis` TEXT,
  `inclus` TEXT,
  `mots_cles` VARCHAR(255) DEFAULT NULL,
  `categorie` VARCHAR(80) NOT NULL,
  `niveau` ENUM('Débutant','Intermédiaire','Avancé') NOT NULL DEFAULT 'Débutant',
  `duree` VARCHAR(50) DEFAULT NULL,
  `prix` DECIMAL(10,2) DEFAULT NULL,
  `prix_exemple` TINYINT(1) NOT NULL DEFAULT 0,
  `image` VARCHAR(255) DEFAULT NULL,
  `formateur_id` INT DEFAULT NULL,
  `certificat` TINYINT(1) NOT NULL DEFAULT 0,
  `publiee` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_cl_formateur` FOREIGN KEY (`formateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lecons` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `cours_id` INT NOT NULL,
  `module` VARCHAR(255) NOT NULL,
  `titre` VARCHAR(255) NOT NULL,
  `type` ENUM('texte','video','document') NOT NULL DEFAULT 'texte',
  `contenu` MEDIUMTEXT,
  `lien` VARCHAR(500) DEFAULT NULL,
  `apercu` TINYINT(1) NOT NULL DEFAULT 0,
  `ordre` INT NOT NULL DEFAULT 1,
  CONSTRAINT `fk_lecon_cours` FOREIGN KEY (`cours_id`) REFERENCES `cours_ligne` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `commandes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `reference` VARCHAR(24) NOT NULL UNIQUE,
  `utilisateur_id` INT DEFAULT NULL,
  `client` VARCHAR(255) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `total` DECIMAL(10,2) NOT NULL,
  `devise` CHAR(3) NOT NULL DEFAULT 'USD',
  `statut` ENUM('En attente','À vérifier','Payée','Échouée','Annulée','Remboursée') NOT NULL DEFAULT 'En attente',
  `moyen` VARCHAR(20) DEFAULT NULL,
  `test` TINYINT(1) NOT NULL DEFAULT 0,
  `payee_le` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_cmd_user` (`utilisateur_id`),
  CONSTRAINT `fk_cmd_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `commande_lignes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `commande_id` INT NOT NULL,
  `cours_id` INT NOT NULL,
  `titre` VARCHAR(255) NOT NULL,
  `prix` DECIMAL(10,2) NOT NULL,
  UNIQUE KEY `uq_ligne` (`commande_id`, `cours_id`),
  CONSTRAINT `fk_lig_cmd` FOREIGN KEY (`commande_id`) REFERENCES `commandes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lig_cours` FOREIGN KEY (`cours_id`) REFERENCES `cours_ligne` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `paiements` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `commande_id` INT NOT NULL,
  `ref_marchand` VARCHAR(30) NOT NULL UNIQUE,
  `prestataire` VARCHAR(20) NOT NULL,
  `test` TINYINT(1) NOT NULL DEFAULT 1,
  `montant` DECIMAL(14,2) NOT NULL,
  `devise` CHAR(3) NOT NULL,
  `transaction_id` VARCHAR(120) DEFAULT NULL,
  `jeton` VARCHAR(255) DEFAULT NULL,
  `statut` VARCHAR(30) NOT NULL DEFAULT 'initié',
  `detail` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pai_cmd` FOREIGN KEY (`commande_id`) REFERENCES `commandes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lecons_vues` (
  `lecon_id` INT NOT NULL,
  `utilisateur_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`lecon_id`, `utilisateur_id`),
  CONSTRAINT `fk_vue_lecon` FOREIGN KEY (`lecon_id`) REFERENCES `lecons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_vue_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `avis_cours` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `cours_id` INT NOT NULL,
  `utilisateur_id` INT NOT NULL,
  `note` TINYINT NOT NULL,
  `commentaire` TEXT,
  `statut` ENUM('En attente','Publié','Refusé') NOT NULL DEFAULT 'En attente',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_avis` (`cours_id`, `utilisateur_id`),
  CONSTRAINT `fk_avis_cours` FOREIGN KEY (`cours_id`) REFERENCES `cours_ligne` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_avis_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
