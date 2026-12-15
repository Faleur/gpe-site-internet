<?php
/**
 * Cours proposés à la première installation : les dix certificats exécutifs du GPE.
 * Intitulés, durées et descriptions viennent de la table « certificats ».
 * Les prix et les niveaux sont des EXEMPLES (prix_exemple = 1) : ils ne sont pas vendables
 * en production tant que l'administrateur ne les a pas confirmés dans la fiche du cours.
 *   titre du certificat => [slug, catégorie, niveau, prix, image, points du programme]
 */
return [
    'Passation des marchés publics : procédures et outils électroniques' => ['passation-des-marches-publics', 'Marchés publics et PPP', 'Intermédiaire', 120, 'p3', ['Code des marchés publics', 'Passation dématérialisée', 'Passation accélérée', 'Conformité aux standards internationaux']],
    'Structurer et négocier un PPP' => ['structurer-et-negocier-un-ppp', 'Marchés publics et PPP', 'Avancé', 150, 'p4', ['Structuration financière', 'Structuration juridique', 'Partage des risques', 'Contrats de concession']],
    'Budget-programme et PAP-CDMT' => ['budget-programme-et-pap-cdmt', 'Finances publiques', 'Intermédiaire', 110, 'p2', ['Passage au budget par objectifs', 'Cadres de dépenses à moyen terme', 'Plans annuels de performance']],
    'IA générative et productivité de l\'administration' => ['ia-generative-et-administration', 'Numérique et IA', 'Débutant', 80, 'p7', ['Rédaction administrative', 'Synthèse de dossiers', 'Analyse prédictive']],
    'Programmation financière et cadrage macroéconomique' => ['programmation-financiere-et-cadrage', 'Politique économique', 'Avancé', 180, 'p1', ['Tableaux de bord macroéconomiques', 'Cadrage budgétaire', 'Cadrage monétaire coordonné']],
    'Économie et gouvernance des corridors' => ['economie-et-gouvernance-des-corridors', 'Infrastructures et énergie', 'Intermédiaire', 120, 'p6', ['Gestion des flux transfrontaliers', 'Partenariats logistiques multimodaux', 'Facilitation douanière']],
    'Financement des projets énergétiques' => ['financement-des-projets-energetiques', 'Infrastructures et énergie', 'Avancé', 150, 'p5', ['Montage financier des centrales', 'Mix énergétique', 'Régulation tarifaire', 'Contrats d\'achat d\'électricité']],
    'Leadership et conduite du changement dans le secteur public' => ['leadership-et-conduite-du-changement', 'Management public', 'Débutant', 90, 'cadres', ['Pilotage des transformations organisationnelles', 'Communication publique', 'Management par les résultats']],
    'Sauvegardes environnementales et finance climatique' => ['sauvegardes-environnementales-et-finance-climatique', 'Environnement et climat', 'Intermédiaire', 120, 'p9', ['Fonds verts mondiaux', 'Obligations climatiques', 'Conformité aux critères ESG']],
    'Intelligence économique et ingénierie financière' => ['intelligence-economique-et-ingenierie-financiere', 'Politique économique', 'Avancé', 150, 'p10', ['Sécurisation des investissements stratégiques', 'Cartographie d\'acteurs', 'Montages financiers souverains']],
];
