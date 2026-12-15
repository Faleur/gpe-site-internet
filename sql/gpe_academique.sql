-- ==========================================================
-- Espace GPE, module académique : années, UE, sessions, cotes,
-- jurys, délibérations, sujets de mémoire, annonces, newsletter.
-- Exécuté automatiquement par espace/inc/schema.php (après gpe_espace.sql).
-- ==========================================================

CREATE TABLE IF NOT EXISTS `parametres` (
  `cle` VARCHAR(60) PRIMARY KEY,
  `valeur` TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `annees` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `libelle` VARCHAR(20) NOT NULL UNIQUE,
  `date_debut` DATE DEFAULT NULL,
  `date_fin` DATE DEFAULT NULL,
  `courante` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ues` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(30) NOT NULL UNIQUE,
  `intitule` VARCHAR(255) NOT NULL,
  `semestre` ENUM('S1','S2','S3','S4') NOT NULL DEFAULT 'S1',
  `parcours_numero` INT DEFAULT NULL,
  `ordre` INT NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sessions_examen` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `annee_id` INT NOT NULL,
  `semestre` ENUM('S1','S2','S3','S4') NOT NULL,
  `type` ENUM('ordinaire','rattrapage') NOT NULL DEFAULT 'ordinaire',
  `date_debut` DATE DEFAULT NULL,
  `date_fin` DATE DEFAULT NULL,
  `date_limite_cotes` DATE DEFAULT NULL,
  `statut` ENUM('planifiee','ouverte','cloturee') NOT NULL DEFAULT 'planifiee',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_session` (`annee_id`, `semestre`, `type`),
  CONSTRAINT `fk_sess_annee` FOREIGN KEY (`annee_id`) REFERENCES `annees`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `feuilles_cotes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `session_id` INT NOT NULL,
  `cours_id` INT NOT NULL,
  `statut` ENUM('brouillon','soumise') NOT NULL DEFAULT 'brouillon',
  `poids_tp` INT NOT NULL DEFAULT 25,
  `poids_td` INT NOT NULL DEFAULT 25,
  `poids_examen` INT NOT NULL DEFAULT 50,
  `soumise_le` DATETIME DEFAULT NULL,
  `soumise_par` INT DEFAULT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_feuille` (`session_id`, `cours_id`),
  CONSTRAINT `fk_feu_session` FOREIGN KEY (`session_id`) REFERENCES `sessions_examen`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_feu_cours` FOREIGN KEY (`cours_id`) REFERENCES `cours`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cotes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `feuille_id` INT NOT NULL,
  `etudiant_id` INT NOT NULL,
  `tp` DECIMAL(4,2) DEFAULT NULL,
  `td` DECIMAL(4,2) DEFAULT NULL,
  `examen` DECIMAL(4,2) DEFAULT NULL,
  `total` DECIMAL(4,2) DEFAULT NULL,
  UNIQUE KEY `uq_cote` (`feuille_id`, `etudiant_id`),
  CONSTRAINT `fk_cote_feuille` FOREIGN KEY (`feuille_id`) REFERENCES `feuilles_cotes`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cote_etud` FOREIGN KEY (`etudiant_id`) REFERENCES `utilisateurs`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jurys` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `session_id` INT NOT NULL,
  `parcours_numero` INT NOT NULL DEFAULT 0 COMMENT '0 = tous les parcours',
  `president_id` INT DEFAULT NULL,
  `secretaire_id` INT DEFAULT NULL,
  `membre_id` INT DEFAULT NULL,
  `statut` ENUM('ouvert','clos') NOT NULL DEFAULT 'ouvert',
  `publie` TINYINT(1) NOT NULL DEFAULT 0,
  `clos_le` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_jury` (`session_id`, `parcours_numero`),
  CONSTRAINT `fk_jury_session` FOREIGN KEY (`session_id`) REFERENCES `sessions_examen`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_jury_pres` FOREIGN KEY (`president_id`) REFERENCES `utilisateurs`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_jury_secr` FOREIGN KEY (`secretaire_id`) REFERENCES `utilisateurs`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_jury_memb` FOREIGN KEY (`membre_id`) REFERENCES `utilisateurs`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `deliberations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `jury_id` INT NOT NULL,
  `etudiant_id` INT NOT NULL,
  `moyenne` DECIMAL(5,2) NOT NULL,
  `pourcentage` DECIMAL(5,2) NOT NULL,
  `credits` INT NOT NULL,
  `credits_total` INT NOT NULL,
  `decision` ENUM('V','NV') NOT NULL,
  `detail` LONGTEXT NOT NULL COMMENT 'Bulletin figé (JSON)',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_delib` (`jury_id`, `etudiant_id`),
  CONSTRAINT `fk_delib_jury` FOREIGN KEY (`jury_id`) REFERENCES `jurys`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_delib_etud` FOREIGN KEY (`etudiant_id`) REFERENCES `utilisateurs`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `etapes_memoire` (
  `code` VARCHAR(20) PRIMARY KEY,
  `ordre` INT NOT NULL,
  `intitule` VARCHAR(120) NOT NULL,
  `activite` VARCHAR(255) NOT NULL,
  `responsable` VARCHAR(120) NOT NULL,
  `date_debut` DATE DEFAULT NULL,
  `date_fin` DATE DEFAULT NULL,
  `ouverte` TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `etapes_memoire` (`code`, `ordre`, `intitule`, `activite`, `responsable`) VALUES
('DEPOT', 1, 'Dépôt des sujets', 'Les étudiants de Master 2 déposent leur sujet de mémoire dans leur espace', 'Étudiants de Master 2'),
('AFFECTATION', 2, 'Affectation des directeurs', 'La direction affecte un directeur selon le laboratoire et le thème, puis publie la liste', 'Direction du GPE'),
('VALIDATION', 3, 'Validation pédagogique', 'Les directeurs valident ou reformulent les sujets', 'Directeurs de mémoire'),
('RECOURS', 4, 'Dépôt des recours', 'Recours en cas d’indisponibilité du directeur', 'Étudiants concernés'),
('LISTE', 5, 'Liste définitive', 'Traitement des recours et publication de la liste définitive', 'Direction du GPE');

CREATE TABLE IF NOT EXISTS `sujets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `annee_id` INT NOT NULL,
  `etudiant_id` INT NOT NULL,
  `numero` VARCHAR(40) DEFAULT NULL UNIQUE,
  `recepisse` VARCHAR(40) NOT NULL UNIQUE,
  `intitule` VARCHAR(500) NOT NULL,
  `laboratoire_id` INT DEFAULT NULL,
  `problematique` TEXT NOT NULL,
  `directeur_souhaite` VARCHAR(255) DEFAULT NULL,
  `statut` ENUM('brouillon','soumis','affecte','valide','modifie','recours','definitif') NOT NULL DEFAULT 'brouillon',
  `origine` ENUM('en_ligne','secretariat') NOT NULL DEFAULT 'en_ligne',
  `directeur_id` INT DEFAULT NULL,
  `encadreur` VARCHAR(255) DEFAULT NULL,
  `intitule_definitif` VARCHAR(500) DEFAULT NULL,
  `observations` TEXT,
  `soumis_le` DATETIME DEFAULT NULL,
  `affecte_le` DATETIME DEFAULT NULL,
  `valide_le` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_sujet` (`annee_id`, `etudiant_id`),
  CONSTRAINT `fk_suj_annee` FOREIGN KEY (`annee_id`) REFERENCES `annees`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_suj_etud` FOREIGN KEY (`etudiant_id`) REFERENCES `utilisateurs`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_suj_dir` FOREIGN KEY (`directeur_id`) REFERENCES `utilisateurs`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sujets_recours` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `sujet_id` INT NOT NULL,
  `directeur_actuel_id` INT DEFAULT NULL,
  `auteur` ENUM('etudiant','directeur') NOT NULL DEFAULT 'etudiant',
  `motif` ENUM('absent','injoignable','refus','autre') NOT NULL,
  `demarches` TEXT,
  `directeur_suggere` VARCHAR(255) DEFAULT NULL,
  `statut` ENUM('attente','accepte','rejete') NOT NULL DEFAULT 'attente',
  `nouveau_directeur_id` INT DEFAULT NULL,
  `motivation` TEXT,
  `decide_le` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_rec_sujet` FOREIGN KEY (`sujet_id`) REFERENCES `sujets`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sujets_messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `sujet_id` INT NOT NULL,
  `auteur_id` INT DEFAULT NULL,
  `contenu` TEXT NOT NULL,
  `lu` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_smsg_sujet` FOREIGN KEY (`sujet_id`) REFERENCES `sujets`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_smsg_auteur` FOREIGN KEY (`auteur_id`) REFERENCES `utilisateurs`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `annonces` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `titre` VARCHAR(255) NOT NULL,
  `contenu` TEXT NOT NULL,
  `cible` ENUM('tous','apprenant','formateur','candidat') NOT NULL DEFAULT 'tous',
  `publiee` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `campagnes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `objet` VARCHAR(255) NOT NULL,
  `contenu` TEXT NOT NULL,
  `statut` ENUM('brouillon','en_cours','envoyee') NOT NULL DEFAULT 'brouillon',
  `envoyee_le` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `campagnes_envois` (
  `campagne_id` INT NOT NULL,
  `abonne_id` INT NOT NULL,
  `envoye_le` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`campagne_id`, `abonne_id`),
  CONSTRAINT `fk_env_camp` FOREIGN KEY (`campagne_id`) REFERENCES `campagnes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `journal` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `auteur_id` INT DEFAULT NULL,
  `auteur` VARCHAR(200) DEFAULT NULL,
  `action` VARCHAR(60) NOT NULL,
  `detail` VARCHAR(500) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_journal_date` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tentatives_connexion` (
  `cle` CHAR(40) PRIMARY KEY,
  `nombre` INT NOT NULL DEFAULT 0,
  `dernier` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
