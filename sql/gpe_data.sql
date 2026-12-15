-- ==========================================================
-- Base de données : gpe_data
-- Système : Programme GPE Kinshasa - Université de Kinshasa
-- Guide d'intégration & Renaissance GPE New Look
-- ==========================================================

CREATE DATABASE IF NOT EXISTS `gpe_data` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `gpe_data`;

-- --------------------------------------------------------
-- Table des Laboratoires thématiques (7 Laboratoires)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `laboratoires`;
CREATE TABLE `laboratoires` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `numero` INT NOT NULL,
  `nom_fr` VARCHAR(255) NOT NULL,
  `nom_en` VARCHAR(255) NOT NULL,
  `description_fr` TEXT NOT NULL,
  `description_en` TEXT NOT NULL,
  `partenaire_referent` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `laboratoires` (`numero`, `nom_fr`, `nom_en`, `description_fr`, `description_en`, `partenaire_referent`) VALUES
(1, 'Modélisation macroéconomique', 'Macroeconomic Modelling', 'Prévision, cadrage macroéconomique, tableaux de bord.', 'Forecasting, macroeconomic frameworks, executive dashboards.', 'Partenaire en cours de convention'),
(2, 'IA et données publiques', 'AI and Public Data', 'L\'IA au service des recettes, de la statistique et des politiques sociales.', 'AI applied to revenue mobilization, statistics, and social policy.', 'Partenaire en cours de convention'),
(3, 'PPP et infrastructures', 'PPPs and Infrastructure', 'Évaluation, structuration et négociation de projets.', 'Evaluation, structuring, and negotiation of public-private projects.', 'Partenaire en cours de convention'),
(4, 'Commande publique', 'Public Procurement', 'Observatoire des marchés publics, audits, e-procurement.', 'Public procurement observatory, auditing, e-procurement systems.', 'Partenaire en cours de convention'),
(5, 'Observatoire des corridors', 'Corridor Observatory', 'Flux, coûts et délais logistiques ; retombées.', 'Logistics flows, costs, transit times and regional economic impacts.', 'Partenaire en cours de convention'),
(6, 'Énergie et transition', 'Energy and Transition', 'Électricité, Grand Inga, énergies renouvelables.', 'Power markets, Grand Inga mega-dam, renewable energy deployment.', 'Partenaire en cours de convention'),
(7, 'Évaluation et ressources naturelles', 'Evaluation and Natural Resources', 'Évaluations d\'impact, fiscalité minière, finance climatique.', 'Impact assessments, mining taxation, carbon markets and climate finance.', 'Partenaire en cours de convention');

-- --------------------------------------------------------
-- Table des 10 Parcours du Master GPE
-- --------------------------------------------------------
DROP TABLE IF EXISTS `parcours`;
CREATE TABLE `parcours` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `numero` INT NOT NULL UNIQUE,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `nom_court_fr` VARCHAR(255) NOT NULL,
  `nom_court_en` VARCHAR(255) NOT NULL,
  `nom_complet_fr` VARCHAR(255) NOT NULL,
  `nom_complet_en` VARCHAR(255) NOT NULL,
  `accroche_fr` TEXT NOT NULL,
  `accroche_en` TEXT NOT NULL,
  `laboratoire_id` INT,
  `competences_json` JSON NOT NULL,
  `modules_s3_json` JSON NOT NULL,
  `debouches_fr` TEXT NOT NULL,
  `debouches_en` TEXT NOT NULL,
  `est_coeur_historique` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`laboratoire_id`) REFERENCES `laboratoires`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `parcours` (`numero`, `slug`, `nom_court_fr`, `nom_court_en`, `nom_complet_fr`, `nom_complet_en`, `accroche_fr`, `accroche_en`, `laboratoire_id`, `competences_json`, `modules_s3_json`, `debouches_fr`, `debouches_en`, `est_coeur_historique`) VALUES
(1, 'gestion-de-la-politique-economique', 'Gestion de la politique économique', 'Economic Policy Management', 'Gestion de la politique économique', 'Economic Policy Management', 
 'Analyse macroéconomique, programmation financière, stratégies de développement et négociation avec les institutions financières internationales.',
 'Macroeconomic analysis, financial programming, development strategies, and negotiation with international financial institutions.',
 1,
 '["Construire un cadrage macroéconomique et une programmation financière", "Concevoir une stratégie nationale et des politiques sectorielles", "Analyser la dette et sa soutenabilité", "Négocier avec les institutions financières internationales"]',
 '[{"nom": "Programmation financière avancée et cadrage macroéconomique", "credits": 6}, {"nom": "Politiques monétaire, de change et stabilité financière", "credits": 5}, {"nom": "Politiques sectorielles et stratégies nationales de développement", "credits": 5}, {"nom": "Économie politique des réformes et négociation avec les partenaires", "credits": 4}, {"nom": "Modélisation macroéconomique assistée (Python et R)", "credits": 4}, {"nom": "Analyse de la dette et soutenabilité", "credits": 3}, {"nom": "Séminaire de cas : programmes économiques de la RDC et de la région", "credits": 3}]',
 'Ministère de l\'Économie | Ministère du Plan | Banque centrale | Institutions régionales',
 'Ministry of Economy | Ministry of Planning | Central Bank | Regional institutions',
 1),

(2, 'finances-publiques', 'Finances publiques et budget-programme', 'Public Finance and Program Budgeting', 'Finances publiques et gestion budgétaire par programme', 'Public Finance and Program-Based Budget Management',
 'Budget-programme, PAP-CDMT, exécution et contrôle budgétaires, fiscalité et gestion de la dette.',
 'Programme-based budgeting, MTEF, budget execution and auditing, taxation, and public debt management.',
 1,
 '["Préparer un budget-programme et un PAP-CDMT", "Piloter l\'exécution et le contrôle budgétaires", "Mobiliser les recettes fiscales et douanières", "Gérer la dette et la trésorerie publiques"]',
 '[{"nom": "Budget-programme, PAP et CDMT", "credits": 6}, {"nom": "Exécution, comptabilité et contrôle budgétaires", "credits": 5}, {"nom": "Fiscalité, douanes et mobilisation des recettes", "credits": 5}, {"nom": "Gestion de la dette et de la trésorerie publiques", "credits": 4}, {"nom": "Finances des provinces et des entités territoriales décentralisées", "credits": 4}, {"nom": "Systèmes d\'information de gestion des finances publiques", "credits": 3}, {"nom": "Séminaire de cas : chaîne de la dépense en RDC", "credits": 3}]',
 'Ministère des Finances | Ministère du Budget | Régies financières | Cour des comptes | IGF | Provinces',
 'Ministry of Finance | Ministry of Budget | Revenue Authorities | Court of Auditors | General Inspectorate of Finance | Provinces',
 0),

(3, 'passation-des-marches-publics', 'Passation des marchés publics', 'Public Procurement', 'Passation des marchés publics', 'Public Procurement',
 'Cadre légal, procédures, évaluation des offres, e-procurement, audit et lutte contre la corruption.',
 'Legal framework, procedures, bid evaluation, e-procurement, auditing, and anti-corruption compliance.',
 4,
 '["Planifier et conduire une procédure de passation", "Évaluer les offres et attribuer un marché", "Déployer l\'e-procurement", "Auditer un marché et prévenir la corruption"]',
 '[{"nom": "Cadre légal et institutionnel des marchés publics", "credits": 5}, {"nom": "Planification, procédures et dossiers d\'appel d\'offres", "credits": 6}, {"nom": "Évaluation des offres, attribution et exécution des marchés", "credits": 5}, {"nom": "E-procurement et systèmes d\'information", "credits": 4}, {"nom": "Audit, contrôle, recours et intégrité", "credits": 4}, {"nom": "Marchés des bailleurs (Banque mondiale, BAD, UE)", "credits": 3}, {"nom": "Séminaire de cas : marchés des grands projets", "credits": 3}]',
 'ARMP | Cellules de gestion des projets et des marchés | Entreprises publiques | Bailleurs de fonds',
 'Public Procurement Regulatory Authority | Project & procurement management units | SOEs | Development donors',
 0),

(4, 'ppp-et-infrastructures', 'PPP et financement des infrastructures', 'PPP and Infrastructure Financing', 'Partenariats public-privé et financement des infrastructures', 'Public-Private Partnerships and Infrastructure Financing',
 'Structuration et évaluation de projets, financement, gestion des risques et contrats de concession.',
 'Project structuring and evaluation, financing mechanisms, risk allocation, and concession contracts.',
 3,
 '["Structurer un projet en PPP et mener sa faisabilité", "Monter un financement de projet", "Partager les risques et mesurer la soutenabilité budgétaire", "Négocier et suivre un contrat de concession"]',
 '[{"nom": "Cadre juridique et institutionnel des PPP", "credits": 5}, {"nom": "Structuration, faisabilité et comparateur public-privé", "credits": 6}, {"nom": "Financement de projet : dette, fonds propres, garanties", "credits": 5}, {"nom": "Analyse et partage des risques ; soutenabilité budgétaire des PPP", "credits": 4}, {"nom": "Négociation, rédaction et suivi des contrats de concession", "credits": 4}, {"nom": "Régulation des infrastructures et tarification", "credits": 3}, {"nom": "Séminaire de cas : Lobito, Banana, Inga", "credits": 3}]',
 'Unité PPP | ANAPI | Ministères sectoriels | Banques | Concessionnaires | Cabinets de conseil',
 'PPP Unit | ANAPI | Sector ministries | Commercial and development banks | Concessionaires | Advisory firms',
 0),

(5, 'energie-et-grands-projets', 'Énergie et grands projets', 'Energy and Major Projects', 'Économie de l\'énergie et des grands projets', 'Economics of Energy and Mega Projects',
 'Économie de l\'électricité, régulation, tarification, financement des barrages et énergies renouvelables.',
 'Electricity economics, sector regulation, tariff design, financing hydro dams and renewable energies.',
 6,
 '["Analyser un marché de l\'électricité et sa régulation", "Fixer des tarifs et négocier des contrats d\'achat d\'électricité", "Évaluer le financement d\'un grand barrage", "Développer l\'électrification décentralisée"]',
 '[{"nom": "Économie de l\'électricité et des marchés de l\'énergie", "credits": 6}, {"nom": "Financement des grands barrages et Grand Inga", "credits": 5}, {"nom": "Régulation, tarification et contrats d\'achat d\'électricité", "credits": 5}, {"nom": "Énergies renouvelables et électrification décentralisée", "credits": 4}, {"nom": "Impacts sociaux, environnementaux et réinstallation", "credits": 4}, {"nom": "Marchés régionaux de l\'énergie (SAPP, CAPP) et exportation", "credits": 3}, {"nom": "Séminaire de cas : stratégie énergétique de la RDC", "credits": 3}]',
 'SNEL | Agence du Grand Inga | Régulateur | ANSER | Producteurs indépendants | Bailleurs de fonds',
 'National Power Utility (SNEL) | Grand Inga Agency | Energy Regulator | Rural Electrification Agency (ANSER) | IPPs | Donors',
 0),

(6, 'transports-logistique-corridors', 'Transports, logistique et corridors', 'Transport, Logistics and Corridors', 'Économie des transports, logistique et corridors', 'Transport Economics, Logistics and Regional Corridors',
 'Corridors et ports, facilitation du commerce, douanes, logistique minière et ZLECAf.',
 'Corridors and deep-sea ports, trade facilitation, modern customs, mining logistics, and AfCFTA integration.',
 5,
 '["Évaluer l\'économie d\'un corridor et d\'un port", "Faciliter le commerce : douanes et guichet unique", "Organiser les chaînes logistiques minières", "Suivre une concession ferroviaire ou portuaire"]',
 '[{"nom": "Économie des transports et des corridors", "credits": 6}, {"nom": "Économie portuaire et concessions ferroviaires", "credits": 5}, {"nom": "Facilitation du commerce, douanes et guichet unique", "credits": 5}, {"nom": "Chaînes logistiques minières et industrielles", "credits": 4}, {"nom": "Intégration régionale, ZLECAf et corridors concurrents", "credits": 4}, {"nom": "Aménagement des territoires traversés", "credits": 3}, {"nom": "Séminaire de cas : corridors de Lobito et de Banana", "credits": 3}]',
 'Ministère des Transports | Autorités des corridors | SNCC | SCTP | OGEFREM | DGDA',
 'Ministry of Transport | Corridor Authorities | Railway & Port Authorities (SNCC, SCTP) | Shippers Council | Customs Authority',
 0),

(7, 'numerique-ia-administration', 'Numérique, IA et administration publique', 'Digital, AI and Public Administration', 'Numérique, IA et transformation de l\'administration publique', 'Digital Technologies, AI and Public Sector Transformation',
 'Science des données, IA appliquée aux politiques publiques, e-gouvernement, cybersécurité et conduite du changement.',
 'Data science, AI applied to public policies, e-government platforms, cybersecurity, and agile change management.',
 2,
 '["Exploiter les données publiques pour prévoir et décider", "Concevoir un service public numérique", "Protéger les données et les systèmes de l\'État", "Conduire le changement dans une administration"]',
 '[{"nom": "IA et science des données pour les politiques publiques", "credits": 6}, {"nom": "E-gouvernement et transformation numérique de l\'administration", "credits": 5}, {"nom": "Gouvernance, protection des données et cybersécurité", "credits": 4}, {"nom": "IA générative et productivité de l\'administration", "credits": 3}, {"nom": "Économie des plateformes, fiscalité et régulation du numérique", "credits": 4}, {"nom": "Gestion de projet numérique et conduite du changement", "credits": 4}, {"nom": "Séminaire de cas : chantiers numériques de l\'État congolais", "credits": 4}]',
 'Ministère du Numérique | Ministère de la Fonction publique | Agences numériques | Opérateurs télécoms | Banques | Startups',
 'Ministry of Digital Economy | Ministry of Public Service | Digital Agencies | Telecom Operators | FinTech & Startups',
 0),

(8, 'mines-et-minerais-critiques', 'Mines et minerais critiques', 'Mining and Critical Minerals', 'Économie minière, minerais critiques et industrialisation', 'Mining Economics, Critical Minerals and Local Industrialization',
 'Fiscalité et contrats miniers, contenu local, zones économiques spéciales et chaînes de valeur des batteries.',
 'Mining contracts, mineral taxation, local content legislation, special economic zones (SEZ), and battery supply chains.',
 7,
 '["Analyser la rente et la fiscalité minières", "Négocier et suivre un contrat minier", "Développer le contenu local et la transformation sur place", "Comprendre les chaînes de valeur des batteries"]',
 '[{"nom": "Économie des ressources naturelles et rente minière", "credits": 5}, {"nom": "Fiscalité, contrats et transparence du secteur minier", "credits": 6}, {"nom": "Minerais critiques et chaînes de valeur des batteries", "credits": 5}, {"nom": "Contenu local, zones économiques spéciales et industrialisation", "credits": 4}, {"nom": "Finance climatique, capital naturel et RDC pays-solution", "credits": 4}, {"nom": "Négociation avec les investisseurs et diplomatie économique", "credits": 3}, {"nom": "Séminaire de cas : accord sur les minerais critiques et réserves stratégiques", "credits": 3}]',
 'Ministère des Mines | Gécamines | Sociétés minières | CTCPM | ITIE | Banques d\'affaires',
 'Ministry of Mines | Gécamines | Global Mining Corporates | Technical Mining Committee (CTCPM) | EITI | Investment Banks',
 0),

(9, 'gouvernance-environnementale', 'Gouvernance économique environnementale', 'Environmental Economic Governance', 'Gouvernance économique environnementale', 'Environmental Economic Governance',
 'Capital naturel, évaluation environnementale et sociale, finance climatique et marchés du carbone.',
 'Natural capital valuation, environmental and social impact assessment (ESIA), climate finance, and carbon credits.',
 7,
 '["Évaluer les impacts environnementaux et sociaux d\'un projet", "Monter un projet de finance climatique ou carbone", "Gouverner les forêts, l\'eau et la biodiversité", "Concevoir une fiscalité verte"]',
 '[{"nom": "Économie de l\'environnement et du capital naturel", "credits": 5}, {"nom": "Évaluation environnementale et sociale des grands projets", "credits": 5}, {"nom": "Finance climatique et marchés du carbone", "credits": 4}, {"nom": "Gouvernance des forêts, de l\'eau et de la biodiversité", "credits": 4}, {"nom": "Fiscalité verte et instruments économiques", "credits": 3}, {"nom": "Gouvernance environnementale des mines et de l\'énergie", "credits": 3}, {"nom": "Séminaire de cas : RDC pays-solution", "credits": 3}, {"nom": "Atelier : montage d\'un projet de finance climatique", "credits": 3}]',
 'Ministère de l\'Environnement | Agence congolaise de l\'environnement | Fonds climatiques | Bailleurs de fonds | ONG | Entreprises',
 'Ministry of Environment | Congolese Environmental Agency | Green & Climate Funds | Donors | Global NGOs | Compliance Corporates',
 0),

(10, 'intelligence-economique-ingenierie-financiere', 'Intelligence économique et ingénierie financière', 'Economic Intelligence & Financial Engineering', 'Intelligence économique et ingénierie financière', 'Economic Intelligence and Financial Engineering',
 'Veille stratégique, sécurité économique, due diligence et montages financiers complexes.',
 'Strategic monitoring, economic security, investor due diligence, and sovereign / complex financial structuring.',
 3,
 '["Organiser une veille stratégique", "Mener une due diligence sur un investisseur", "Concevoir un montage financier structuré", "Gérer les risques financiers et négocier avec les investisseurs"]',
 '[{"nom": "Intelligence économique et veille stratégique", "credits": 5}, {"nom": "Sécurité économique et protection du patrimoine", "credits": 3}, {"nom": "Due diligence et analyse des investisseurs", "credits": 4}, {"nom": "Ingénierie financière et montages structurés", "credits": 5}, {"nom": "Marchés de capitaux et gestion des risques financiers", "credits": 4}, {"nom": "Modélisation financière et valorisation", "credits": 4}, {"nom": "Négociation financière et stratégie d\'investissement", "credits": 3}, {"nom": "Séminaire de cas : intelligence économique au service des grands chantiers", "credits": 2}]',
 'Présidence et Primature | Ministères des Finances et de l\'Économie | Banque centrale | Banques et assurances | Fonds souverains',
 'Presidency and Prime Minister\'s Office | Ministries of Finance & Economy | Central Bank | Sovereign Wealth & Guarantee Funds | Corporates',
 0);

-- --------------------------------------------------------
-- Table des Certificats Exécutifs (10 Certificats)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `certificats`;
CREATE TABLE `certificats` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `titre_fr` VARCHAR(255) NOT NULL,
  `titre_en` VARCHAR(255) NOT NULL,
  `duree` VARCHAR(50) DEFAULT '3 à 10 jours',
  `badge` VARCHAR(50) DEFAULT NULL,
  `description_fr` TEXT,
  `description_en` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `certificats` (`titre_fr`, `titre_en`, `duree`, `badge`, `description_fr`, `description_en`) VALUES
('Passation des marchés publics : procédures et outils électroniques', 'Public Procurement: Procedures and Electronic Tools', '5 jours', 'Premières sessions', 'Maîtrise du code des marchés, passation dématérialisée, passation accélérée et conformité aux standards internationaux.', 'Mastery of procurement codes, e-procurement systems, and compliance with donor requirements.'),
('Structurer et négocier un PPP', 'Structuring and Negotiating PPPs', '5 jours', NULL, 'Techniques de structuration financière, juridique et partage des risques pour les contrats de concession.', 'Financial modeling, legal framework, and risk allocation for large-scale concession contracts.'),
('Budget-programme et PAP-CDMT', 'Programme-Based Budgeting and MTEF', '5 jours', NULL, 'Passage au budget par objectifs, construction des cadres de dépenses à moyen terme et des plans annuels de performance.', 'Transition to performance-based budgeting, multi-year expenditure frameworks, and annual performance plans.'),
('IA générative et productivité de l\'administration', 'Generative AI and Administrative Productivity', '3 jours', 'Premières sessions', 'Utilisation concrète des LLM pour la rédaction administrative, la synthèse de dossiers et l\'analyse prédictive.', 'Hands-on adoption of LLMs for administrative drafting, file summarization, and policy workflow acceleration.'),
('Programmation financière et cadrage macroéconomique', 'Financial Programming and Macroeconomic Frameworks', '10 jours', NULL, 'Construction de tableaux de bord macroéconomiques, cadrage budgétaire et monétaire coordonné.', 'Design of integrated macroeconomic frameworks, coordinated monetary and fiscal policy frameworks.'),
('Économie et gouvernance des corridors', 'Corridor Economics and Governance', '5 jours', NULL, 'Gestion des flux transfrontaliers, partenariats logistiques multimodaux et facilitation douanière.', 'Cross-border logistics governance, multimodal transport corridors, and customs facilitation.'),
('Financement des projets énergétiques', 'Energy Project Financing', '5 jours', NULL, 'Montage financier des centrales, mix énergétique, régulation tarifaire et contrats d\'achat d\'électricité.', 'Power purchase agreements (PPAs), project finance for dams, solar plants, and off-grid electrification.'),
('Leadership et conduite du changement dans le secteur public', 'Public Sector Leadership and Change Management', '3 jours', NULL, 'Pilotage des transformations organisationnelles, communication publique et management par les résultats.', 'Steering administrative modernization, public organizational psychology, and results-based management.'),
('Sauvegardes environnementales et finance climatique', 'Environmental Safeguards and Climate Finance', '5 jours', NULL, 'Mobilisation des fonds verts mondiaux, obligations climatiques et conformité aux critères ESG.', 'Accessing multilateral green funds, green bond issuance, and ESG compliance for national projects.'),
('Intelligence économique et ingénierie financière', 'Economic Intelligence and Financial Engineering', '5 jours', NULL, 'Sécurisation des investissements stratégiques, cartographie d\'acteurs, montages financiers souverains.', 'Securing strategic national assets, foreign investor due diligence, and sovereign fund instruments.');

-- --------------------------------------------------------
-- Table des Actualités & Événements
-- --------------------------------------------------------
DROP TABLE IF EXISTS `actualites`;
CREATE TABLE `actualites` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `titre_fr` VARCHAR(255) NOT NULL,
  `titre_en` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(150) NOT NULL UNIQUE,
  `date_affichage` VARCHAR(50) NOT NULL,
  `date_pub` DATE NOT NULL,
  `resume_fr` TEXT NOT NULL,
  `resume_en` TEXT NOT NULL,
  `contenu_fr` LONGTEXT NOT NULL,
  `contenu_en` LONGTEXT NOT NULL,
  `badge` VARCHAR(50) DEFAULT NULL,
  `a_la_une` TINYINT(1) DEFAULT 0,
  `image` VARCHAR(255) DEFAULT 'assets/news-default.webp',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `actualites` (`titre_fr`, `titre_en`, `slug`, `date_affichage`, `date_pub`, `resume_fr`, `resume_en`, `contenu_fr`, `contenu_en`, `badge`, `a_la_une`, `image`) VALUES
('Installation de la nouvelle Direction du GPE', 'Inauguration of the New GPE Directorate', 'installation-nouvelle-direction-gpe', '21 septembre 2026', '2026-09-21', 
 'La cérémonie de remise et reprise s\'est tenue au siège du GPE, sur le campus de Mont-Amba, sous la présidence du Doyen de la FASEG.',
 'The official handover ceremony took place at GPE headquarters on the Mont-Amba campus, chaired by the Dean of FASEG.',
 'La cérémonie officielle d\'installation de la nouvelle Direction du Programme de formation en Gestion de la Politique Économique s\'est déroulée dans une atmosphère d\'enthousiasme académique et patriotique. Le nouveau Directeur, le Professeur André BONA KABAMBA, a décliné les grandes orientations stratégiques du GPE New Look, réaffirmant la volonté de faire de Kinshasa le pôle de référence panafricain pour la formation des bâtisseurs de politiques publiques.',
 'The official installation ceremony of the new Directorate of the Economic Policy Management Program took place in an atmosphere of academic rigor and strategic ambition. The new Director, Professor André BONA KABAMBA, outlined the key axes of the GPE New Look, reasserting Kinshasa as a leading pan-African hub for public policy training.',
 'À la une', 1, 'assets/news-installation.webp'),

('GPE New Look : le plan de renaissance est présenté', 'GPE New Look: The Renaissance Plan Unveiled', 'plan-de-renaissance-gpe-new-look', 'Septembre 2026', '2026-09-15',
 'Le plan directeur quinquennal 2026-2031 a été présenté aux autorités académiques et aux partenaires bilatéraux.',
 'The 2026-2031 strategic plan has been presented to university authorities and development partners.',
 'Fondé sur cinq ruptures majeures, le plan de renaissance GPE New Look repense le modèle économique, déploie 10 parcours de Master LMD de pointe, crée 7 laboratoires adossés aux grands chantiers du pays et engage la rénovation complète du campus.',
 'Built upon five major shifts, the GPE New Look master plan reimagines the business model, launches 10 specialized LMD tracks, establishes 7 research laboratories aligned with national priorities, and refurbishes the campus facilities.',
 'Plan stratégique', 0, 'assets/news-plan.webp'),

('Premiers certificats exécutifs : marchés publics et IA générative', 'First Executive Certificates: Public Procurement & Generative AI', 'premiers-certificats-executifs', 'À venir', '2026-10-01',
 'Ouverture des inscriptions pour les deux premiers certificats courts destinés aux directeurs d\'administration et cadres d\'entreprises.',
 'Registrations open for the first two short executive certificates designed for public administrators and corporate executives.',
 'Ces sessions immersives de 3 à 5 jours combinent études de cas pratiques et outils opérationnels immédiatement transférables en milieu professionnel.',
 'These intensive 3-to-5-day executive sessions blend case studies and hands-on tools directly applicable in governmental and corporate workflows.',
 'Inscriptions ouvertes', 0, 'assets/news-certificats.webp'),

('Table ronde des partenaires du GPE', 'GPE Partners\' Roundtable', 'table-ronde-des-partenaires', '2027', '2027-02-01',
 'Réunion des bailleurs de fonds, entreprises du secteur minier et banques pour le cofinancement des chaires et des laboratoires.',
 'A landmark gathering of international financial institutions, mining giants, and banks to co-finance academic chairs and laboratories.',
 'Sous le patronage du Gouvernement, cet événement scellera les accords de partenariats stratégiques pour doter le GPE des meilleurs outils d\'analyse économique.',
 'Held under government patronage, this summit will formalize multi-year partnership conventions for state-of-the-art analytical labs.',
 'Partenaires', 0, 'assets/news-partenaires.webp'),

('Assises GPE de l\'économie des infrastructures', 'GPE Infrastructure Economics Forum', 'assises-gpe-economie-infrastructures', 'À venir', '2027-05-15',
 'Grand rendez-vous annuel réunissant ministères, constructeurs et bailleurs autour de Lobito, Inga et Banana.',
 'Annual high-level symposium bringing together government ministers, builders, and investors around key infrastructure corridors.',
 'Trois jours de débats et de masterclass pour accélérer la structuration et la soutenabilité financière des grands projets congolais.',
 'Three days of in-depth panels and masterclasses accelerating the financial viability and governance of major national projects.',
 'Colloque', 0, 'assets/news-infrastructures.webp'),

('Rentrée de la première promotion du master', 'First Intake of the Master\'s Programme', 'rentree-premiere-promotion-master', 'Octobre 2027', '2027-10-01',
 'Accueil des 150 auditeurs sélectionnés pour les dix parcours de spécialisation du nouveau master professionnel.',
 'Welcoming 150 selected participants across the ten specialization tracks of the new professional master\'s degree.',
 'Une formation d\'excellence alliant socle commun rigoureux en première année et immersion dans les laboratoires thématiques en seconde année.',
 'A rigorous curriculum offering a solid core foundation in year one followed by intensive lab specialization in year two.',
 'Rentrée 2027', 0, 'assets/news-rentree.webp'),

('Lancement de l\'association des anciens', 'Launch of the GPE Alumni Association', 'lancement-association-anciens', 'À venir', '2027-11-20',
 'Fédération du réseau des centaines d\'experts formés depuis 1994 à travers plus de 15 pays africains.',
 'Connecting the vast network of hundreds of alumni trained since 1994 across more than 15 African nations.',
 'Plateforme de mentorat, fonds de dotation pour bourses et rencontres thématiques annuelles.',
 'Mentorship programs, endowment fund for student scholarships, and annual regional conferences.',
 'Réseau', 0, 'assets/news-alumni.webp');

-- --------------------------------------------------------
-- Table des Candidatures (Enregistrement en ligne)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `candidatures`;
CREATE TABLE `candidatures` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nom` VARCHAR(100) NOT NULL,
  `prenom` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `telephone` VARCHAR(50) NOT NULL,
  `pays` VARCHAR(100) NOT NULL,
  `parcours_numero` INT NOT NULL,
  `parcours_nom` VARCHAR(255) NOT NULL,
  `profil` VARCHAR(100) NOT NULL, -- Cadre administration, secteur privé, international, autre
  `niveau_etudes` VARCHAR(100) NOT NULL,
  `experience_annees` INT DEFAULT 0,
  `organisme_employeur` VARCHAR(255) DEFAULT NULL,
  `demande_bourse` VARCHAR(50) DEFAULT 'Non',
  `message` TEXT,
  `statut` VARCHAR(50) DEFAULT 'En attente', -- En attente, Étude du dossier, Admis, Entretien, Refusé
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table des Alumni (Réseau des anciens)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `alumni`;
CREATE TABLE `alumni` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nom_prenom` VARCHAR(150) NOT NULL,
  `promotion` VARCHAR(50) NOT NULL, -- Ex: 2005, 2012, DESS 2008
  `pays` VARCHAR(100) NOT NULL,
  `fonction_actuelle` VARCHAR(255) NOT NULL,
  `organisation` VARCHAR(255) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `telephone` VARCHAR(50) DEFAULT NULL,
  `souhaite_mentorat` TINYINT(1) DEFAULT 0,
  `souhaite_parrainage` TINYINT(1) DEFAULT 0,
  `message` TEXT,
  `consentement` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Données échantillons Alumni pour démonstration
INSERT INTO `alumni` (`nom_prenom`, `promotion`, `pays`, `fonction_actuelle`, `organisation`, `email`, `souhaite_mentorat`) VALUES
('Jean-Paul Mulamba', 'Promotion 2004', 'RDC', 'Directeur Général Adjoint', 'Ministère des Finances', 'jp.mulamba@alumni.gpe.cd', 1),
('Aïssatou Camara', 'Promotion 2011', 'Guinée', 'Conseillère Économique Principale', 'Banque Centrale de la République de Guinée', 'a.camara@alumni.gpe.cd', 1),
('Godefroid Ngandu', 'Promotion 2015', 'RDC', 'Directeur des Études et Prévisions', 'DGDA', 'g.ngandu@alumni.gpe.cd', 0),
('Marcelle Biyogo', 'Promotion 2018', 'Gabon', 'Analyste Macroéconomique Senior', 'BEAC', 'm.biyogo@alumni.gpe.cd', 1);

-- --------------------------------------------------------
-- Table des Contacts & Demandes vers les services
-- --------------------------------------------------------
DROP TABLE IF EXISTS `contacts`;
CREATE TABLE `contacts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nom_prenom` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `telephone` VARCHAR(50) DEFAULT NULL,
  `service_destinataire` VARCHAR(100) NOT NULL, -- admission@, direction@, secretariat@, communication@
  `objet` VARCHAR(100) NOT NULL, -- Candidature, Partenariat, Formation sur mesure, Étude ou conseil, Autre
  `message` TEXT NOT NULL,
  `statut` VARCHAR(50) DEFAULT 'Nouveau',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table de la Lettre d'information (Newsletter)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `newsletter`;
CREATE TABLE `newsletter` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `consentement` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table du Chatbot : Base de connaissances (FAQ)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `chatbot_faq`;
CREATE TABLE `chatbot_faq` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `categorie` VARCHAR(50) NOT NULL,
  `mots_cles` TEXT NOT NULL,
  `question_fr` VARCHAR(255) NOT NULL,
  `reponse_fr` TEXT NOT NULL,
  `question_en` VARCHAR(255) NOT NULL,
  `reponse_en` TEXT NOT NULL,
  `action_type` VARCHAR(50) DEFAULT NULL, -- 'link', 'contact', 'track'
  `action_cible` VARCHAR(100) DEFAULT NULL,
  `action_label_fr` VARCHAR(100) DEFAULT NULL,
  `action_label_en` VARCHAR(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `chatbot_faq` (`categorie`, `mots_cles`, `question_fr`, `reponse_fr`, `question_en`, `reponse_en`, `action_type`, `action_cible`, `action_label_fr`, `action_label_en`) VALUES
('Budget/Parcours', 'budget, dépense, finances publiques, quel parcours, ministère du budget', 'Je travaille au ministère du Budget. Quel parcours me conviendrait ?', 
 'Le parcours 2, Finances publiques et gestion budgétaire par programme, correspond exactement à votre métier : budget-programme, PAP-CDMT, exécution et contrôle budgétaires. Le parcours 3, Passation des marchés publics, peut aussi vous intéresser selon vos attributions.',
 'I work at the Ministry of Budget. Which track suits me best?',
 'Track 2, Public Finance and Programme-based Budgeting, fits your daily career: MTEF, annual performance plans, and expenditure controls. Track 3 (Public Procurement) might also be relevant.',
 'track', '2', 'Voir le parcours 2', 'View track 2'),

('DESS/Passerelle', 'dess, ancien, passerelle, diplome, équivalence, master', 'J\'ai un DESS du GPE. Puis-je obtenir le master ?',
 'Oui. Les titulaires du DESS peuvent obtenir le grade de master par une passerelle : un complément de crédits, notamment en IA et numérique, ou une validation des acquis de l\'expérience.',
 'I hold a DESS from GPE. Can I obtain the Master\'s degree?',
 'Yes. DESS holders can obtain the Master\'s degree through an academic bridge: credit top-ups, specifically in AI and digital skills, or prior learning recognition.',
 'contact', 'admission@gpekinshasa.cd', 'Voir la passerelle', 'View bridge programme'),

('Frais/Coût', 'prix, cout, coût, frais, tarif, combien, minerval', 'Combien coûte le master ?',
 'La grille des frais sera publiée à l\'ouverture des candidatures, avec des tarifs différenciés pour le secteur public, le secteur privé et les candidats internationaux. Des bourses de partenaires et ministérielles sont également prévues.',
 'How much does the master cost?',
 'The fee schedule will be published at the opening of applications, featuring differentiated rates for the public sector, corporate applicants, and international participants. Scholarships will also be offered.',
 'link', '#admissions-frais', 'Oui, me prévenir', 'Notify me'),

('Entreprise/Marchés', 'entreprise, acheter, acheteurs, marchés publics, formation groupe, personnel', 'Nous voulons former nos acheteurs aux marchés publics.',
 'Le certificat exécutif « Passation des marchés publics : procédures et outils électroniques » répond directement à ce besoin. Le GPE conçoit également des programmes de formation sur mesure pour vos équipes.',
 'We want to train our corporate procurement officers.',
 'The executive certificate in "Public Procurement: Procedures and Electronic Tools" is tailor-made for this need. GPE also designs custom training modules for your corporate staff.',
 'link', '#formations-certificats', 'Voir les certificats', 'View certificates'),

('Langue/Anglais', 'anglais, english, cours en anglais, bilingue, teach in english', 'Do you teach in English? / Enseignez-vous en anglais ?',
 'Courses are taught mainly in French, with English modules every semester and a progressive move to bilingual teaching. All programme details are available in English.',
 'Do you teach in English?',
 'Courses are taught mainly in French, with English modules every semester and a progressive move to bilingual teaching. All programme details are available in English.',
 'link', '#formations', 'Programmes in English', 'Programmes in English'),

('Humain/Contact', 'parler, conseiller, personne, humain, secrétariat, téléphone, appeler', 'Je veux parler à quelqu\'un.',
 'Bien sûr. Le secrétariat répond du lundi au vendredi, aux heures de bureau, au +243 816 920 221 ou à secretariat@gpekinshasa.cd. Vous pouvez aussi nous envoyer un message via le formulaire.',
 'I want to speak with a human advisor.',
 'Certainly. Our secretariat is available Monday through Friday during office hours at +243 816 920 221 or via secretariat@gpekinshasa.cd. You can also leave a message directly.',
 'contact', 'secretariat@gpekinshasa.cd', 'Transmettre mon message', 'Send message');

-- --------------------------------------------------------
-- Table des Logs du Chatbot
-- --------------------------------------------------------
DROP TABLE IF EXISTS `chatbot_logs`;
CREATE TABLE `chatbot_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `session_id` VARCHAR(100) NOT NULL,
  `question_utilisateur` TEXT NOT NULL,
  `reponse_donnee` TEXT NOT NULL,
  `langue` VARCHAR(10) DEFAULT 'fr',
  `satisfaction` VARCHAR(20) DEFAULT NULL, -- 'up', 'down'
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
