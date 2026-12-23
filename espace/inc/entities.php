<?php
/**
 * Description des modules du back-office administrateur.
 * Seules les tables et colonnes déclarées ici sont accessibles (liste blanche).
 */

function entities(): array
{
    $statutsCand = ['En attente', 'Étude du dossier', 'Entretien', 'Admis', 'Refusé'];
    $statutsMsg  = ['Nouveau', 'En cours', 'Traité', 'Archivé'];
    $objets      = ['Candidature', 'Partenariat', 'Formation sur mesure', 'Étude ou conseil', 'Presse', 'Autre'];
    $parcours    = parcours_list();
    $parcoursOpt = ['' => '—'];
    foreach ($parcours as $n => $nom) $parcoursOpt[$n] = "P{$n} · {$nom}";
    $profs = ['' => '— Non attribué —'];
    foreach (all("SELECT id, prenom, nom, grade FROM utilisateurs WHERE role = 'formateur' ORDER BY nom") as $f) $profs[$f['id']] = trim($f['grade'] . ' ' . fullname($f));
    $annees = [];
    foreach (all('SELECT id, libelle FROM annees ORDER BY libelle DESC') as $x) $annees[$x['id']] = $x['libelle'];
    $uesOpt = ['' => '— Aucune : le cours forme sa propre UE —'];
    foreach (all('SELECT id, code, intitule FROM ues ORDER BY semestre, ordre, code') as $x) $uesOpt[$x['id']] = $x['code'] . ' · ' . $x['intitule'];
    $semestres = ['S1' => 'Semestre 1', 'S2' => 'Semestre 2', 'S3' => 'Semestre 3', 'S4' => 'Semestre 4'];
    $niveaux = ['M1' => 'Master 1', 'M2' => 'Master 2'];
    $labos = ['' => '—'];
    foreach (all('SELECT id, numero, nom_fr FROM laboratoires ORDER BY numero') as $l) $labos[$l['id']] = "L{$l['numero']} · {$l['nom_fr']}";

    return [
        /* ---------------- Formulaires du site ---------------- */
        'candidatures' => [
            'title' => 'Candidatures', 'one' => 'la candidature', 'icon' => 'fa-file-signature',
            'table' => 'candidatures', 'order' => 'created_at DESC', 'notes' => true,
            'intro' => 'Pré-candidatures déposées sur le site ou saisies au secrétariat.',
            'vide' => 'Aucune candidature pour ces critères.', 'init' => ['pays' => 'RDC', 'statut' => 'En attente'],
            'check' => function (array &$d, ?int $id) { $d['experience_annees'] = (int)$d['experience_annees']; $d['parcours_nom'] = parcours_list()[(int)$d['parcours_numero']] ?? ''; return $d['parcours_numero'] ? [] : ['Parcours souhaité : obligatoire.']; },
            'list' => ['id' => 'Dossier', 'nom' => 'Nom', 'prenom' => 'Prénom', 'email' => 'Email', 'parcours_numero' => 'Parcours', 'demande_bourse' => 'Bourse', 'statut' => 'Statut', 'created_at' => 'Reçue le'],
            'search' => ['nom', 'prenom', 'email', 'telephone', 'organisme_employeur'],
            'filters' => ['statut' => $statutsCand, 'parcours_numero' => $parcoursOpt, 'demande_bourse' => ['Oui', 'Non']],
            'fmt' => ['id' => 'dossier', 'statut' => 'badge', 'created_at' => 'date', 'parcours_numero' => 'parcours'],
            'fields' => [
                'statut' => ['Statut', 'select', $statutsCand],
                'nom' => ['Nom', 'text', 'req'], 'prenom' => ['Prénom', 'text', 'req'],
                'email' => ['Adresse électronique', 'email', 'req'], 'telephone' => ['Téléphone', 'tel', 'req'],
                'pays' => ['Pays', 'text', 'req'],
                'parcours_numero' => ['Parcours souhaité', 'select', $parcoursOpt],
                'profil' => ['Profil', 'select', ['Cadre administration', 'Cadre secteur privé', 'Candidat de la région']],
                'niveau_etudes' => ['Niveau d\'études', 'text'],
                'experience_annees' => ['Années d\'expérience', 'number'],
                'organisme_employeur' => ['Employeur', 'text'],
                'demande_bourse' => ['Demande de bourse', 'select', ['Non', 'Oui']],
                'message' => ['Message du candidat', 'textarea'],
                'created_at' => ['Reçue le', 'readonly'],
            ],
            'quick' => ['statut' => $statutsCand],
        ],
        'contacts' => [
            'title' => 'Messages', 'one' => 'le message', 'icon' => 'fa-envelope-open-text',
            'table' => 'contacts', 'order' => 'created_at DESC', 'create' => false, 'notes' => true,
            'intro' => 'Messages reçus par le formulaire de contact. Répondez directement depuis la fiche.',
            'list' => ['nom_prenom' => 'Expéditeur', 'email' => 'Email', 'objet' => 'Objet', 'service_destinataire' => 'Service', 'statut' => 'Statut', 'created_at' => 'Reçu le'],
            'search' => ['nom_prenom', 'email', 'message', 'telephone'],
            'filters' => ['statut' => $statutsMsg, 'objet' => $objets],
            'fmt' => ['statut' => 'badge', 'created_at' => 'datetime'],
            'fields' => [
                'statut' => ['Statut', 'select', $statutsMsg],
                'nom_prenom' => ['Nom et prénom', 'text', 'req'], 'email' => ['Adresse électronique', 'email', 'req'],
                'telephone' => ['Téléphone', 'tel'], 'objet' => ['Objet', 'select', $objets],
                'service_destinataire' => ['Service destinataire', 'text'],
                'message' => ['Message', 'textarea', 'req'], 'created_at' => ['Reçu le', 'readonly'],
            ],
            'quick' => ['statut' => $statutsMsg],
        ],
        'newsletter' => [
            'title' => 'Abonnés à la newsletter', 'one' => 'l\'abonné', 'icon' => 'fa-paper-plane',
            'table' => 'newsletter', 'order' => 'created_at DESC',
            'intro' => 'Adresses inscrites depuis le site. Seules celles qui ont donné leur consentement reçoivent les newsletters.',
            'list' => ['email' => 'Email', 'consentement' => 'Consentement', 'created_at' => 'Inscrit le'],
            'search' => ['email'], 'fmt' => ['consentement' => 'bool', 'created_at' => 'date'],
            'fields' => ['email' => ['Adresse électronique', 'email', 'req', 'unique'], 'consentement' => ['Consentement donné', 'bool']],
        ],
        'alumni' => [
            'title' => 'Alumni', 'one' => 'l\'ancien du GPE', 'icon' => 'fa-user-graduate',
            'table' => 'alumni', 'order' => 'created_at DESC',
            'intro' => 'Inscriptions au réseau des anciens, reçues depuis la page Alumni.',
            'list' => ['nom_prenom' => 'Nom', 'promotion' => 'Promotion', 'fonction_actuelle' => 'Fonction', 'organisation' => 'Organisation', 'pays' => 'Pays', 'souhaite_mentorat' => 'Mentorat'],
            'search' => ['nom_prenom', 'email', 'organisation', 'fonction_actuelle', 'promotion'],
            'filters' => ['souhaite_mentorat' => ['1' => 'Oui', '0' => 'Non']],
            'fmt' => ['souhaite_mentorat' => 'bool'],
            'fields' => [
                'nom_prenom' => ['Nom et prénom', 'text', 'req'], 'promotion' => ['Promotion', 'text', 'req'],
                'pays' => ['Pays', 'text', 'req'], 'fonction_actuelle' => ['Fonction actuelle', 'text', 'req'],
                'organisation' => ['Organisation', 'text', 'req'], 'email' => ['Adresse électronique', 'email', 'req'],
                'telephone' => ['Téléphone', 'tel'], 'souhaite_mentorat' => ['Souhaite être mentor', 'bool'],
                'souhaite_parrainage' => ['Souhaite parrainer', 'bool'], 'consentement' => ['Consentement donné', 'bool'],
                'message' => ['Message', 'textarea'],
            ],
        ],

        'campagnes' => [
            'title' => 'Newsletters', 'one' => 'la newsletter', 'table' => 'campagnes', 'order' => 'created_at DESC',
            'intro' => 'Rédigez une lettre, envoyez-vous un essai, puis envoyez-la aux abonnés.',
            'vide' => 'Aucune newsletter. Cliquez sur « Ajouter » pour écrire la première.',
            'list' => ['objet' => 'Objet', 'statut' => 'Statut', 'envoyee_le' => 'Envoyée le', 'created_at' => 'Créée le'],
            'search' => ['objet', 'contenu'], 'filters' => ['statut' => ['brouillon' => 'Brouillon', 'en_cours' => 'Envoi en cours', 'envoyee' => 'Envoyée']],
            'fmt' => ['statut' => 'badge', 'envoyee_le' => 'datetime', 'created_at' => 'date'],
            'locked' => fn($r) => $r['statut'] !== 'brouillon',
            'fields' => ['objet' => ['Objet', 'text', 'req'], 'contenu' => ['Texte de la lettre', 'textarea', 'req'], 'envoyee_le' => ['Envoyée le', 'readonly']],
        ],
        'annonces' => [
            'title' => 'Annonces', 'one' => 'l\'annonce', 'table' => 'annonces', 'order' => 'created_at DESC',
            'intro' => 'Elles s\'affichent en tête de l\'espace des personnes concernées.', 'vide' => 'Aucune annonce.',
            'list' => ['titre' => 'Titre', 'cible' => 'Destinataires', 'publiee' => 'Publiée', 'created_at' => 'Créée le'],
            'search' => ['titre', 'contenu'], 'fmt' => ['publiee' => 'bool', 'created_at' => 'date'],
            'fields' => ['titre' => ['Titre', 'text', 'req'], 'cible' => ['Destinataires', 'select', ['tous' => 'Tout le monde', 'apprenant' => 'Étudiants', 'formateur' => 'Professeurs', 'candidat' => 'Candidats']],
                'contenu' => ['Texte', 'textarea', 'req'], 'publiee' => ['Publiée', 'bool']],
        ],

        /* ---------------- Pédagogie ---------------- */
        'etudiants' => [
            'title' => 'Étudiants', 'one' => 'l\'étudiant', 'table' => 'utilisateurs', 'where' => "utilisateurs.role = 'apprenant'", 'defaults' => ['role' => 'apprenant'],
            'order' => 'nom, postnom, prenom', 'notes' => true, 'tools' => btn('admin.php?m=etudiants&a=import', 'Importer CSV', 'fa-file-import', 'btn btn-line'),
            'intro' => 'Étudiants du Master, leur parcours et leur inscription annuelle.', 'vide' => 'Aucun étudiant pour ces critères.',
            'list' => ['matricule' => 'Matricule', 'nom' => 'Nom', 'postnom' => 'Postnom', 'prenom' => 'Prénom', 'niveau' => 'Niveau', 'parcours_numero' => 'Parcours', 'annee_id' => 'Année', 'actif' => 'Actif'],
            'search' => ['matricule', 'nom', 'postnom', 'prenom', 'email', 'telephone'],
            'filters' => ['niveau' => $niveaux, 'parcours_numero' => $parcoursOpt, 'annee_id' => $annees, 'actif' => ['1' => 'Actif', '0' => 'Désactivé']],
            'fmt' => ['actif' => 'bool', 'parcours_numero' => 'parcours', 'niveau' => 'niveau'],
            'init' => ['annee_id' => annee()['id'], 'niveau' => 'M1'],
            'fields' => [
                'nom' => ['Nom', 'text', 'req'], 'postnom' => ['Postnom', 'text'], 'prenom' => ['Prénom', 'text', 'req'],
                'matricule' => ['Matricule (créé automatiquement si vide)', 'text', 'unique'],
                'email' => ['Adresse électronique', 'email', 'req', 'unique'], 'telephone' => ['Téléphone', 'tel'],
                'niveau' => ['Niveau', 'select', $niveaux], 'parcours_numero' => ['Parcours', 'select', $parcoursOpt],
                'annee_id' => ['Année d\'inscription', 'select', $annees], 'promotion' => ['Promotion', 'text'],
                'fonction' => ['Fonction / employeur', 'text'], 'actif' => ['Compte actif', 'bool'],
            ],
        ],
        'professeurs' => [
            'title' => 'Professeurs', 'one' => 'le professeur', 'table' => 'utilisateurs', 'where' => "utilisateurs.role = 'formateur'", 'defaults' => ['role' => 'formateur'],
            'order' => 'nom, prenom', 'notes' => true, 'intro' => 'Corps enseignant : cours, jurys et direction de mémoires.', 'vide' => 'Aucun professeur pour ces critères.',
            'list' => ['grade' => 'Grade', 'nom' => 'Nom', 'postnom' => 'Postnom', 'prenom' => 'Prénom', 'specialite' => 'Spécialité', 'email' => 'Email', 'actif' => 'Actif'],
            'search' => ['nom', 'postnom', 'prenom', 'email', 'specialite'], 'filters' => ['actif' => ['1' => 'Actif', '0' => 'Désactivé']], 'fmt' => ['actif' => 'bool'],
            'fields' => [
                'grade' => ['Grade', 'select', ['', 'Professeur ordinaire', 'Professeur', 'Professeur associé', 'Chef de travaux', 'Assistant', 'Expert']],
                'nom' => ['Nom', 'text', 'req'], 'postnom' => ['Postnom', 'text'], 'prenom' => ['Prénom', 'text', 'req'],
                'email' => ['Adresse électronique', 'email', 'req', 'unique'], 'telephone' => ['Téléphone', 'tel'],
                'specialite' => ['Spécialité', 'text'], 'fonction' => ['Fonction', 'text'], 'actif' => ['Compte actif', 'bool'],
            ],
        ],
        'ues' => [
            'title' => 'Unités d\'enseignement', 'one' => 'l\'UE', 'table' => 'ues', 'order' => 'semestre, ordre, code',
            'intro' => 'Une UE regroupe plusieurs cours : les notes se compensent à l\'intérieur de l\'UE.', 'vide' => 'Aucune UE. Un cours sans UE compte seul.',
            'list' => ['code' => 'Code', 'intitule' => 'Intitulé', 'semestre' => 'Semestre', 'parcours_numero' => 'Parcours'],
            'search' => ['code', 'intitule'], 'filters' => ['semestre' => $semestres, 'parcours_numero' => $parcoursOpt], 'fmt' => ['parcours_numero' => 'parcours'],
            'nodelete' => fn($id) => val('SELECT COUNT(*) FROM cours WHERE ue_id = ?', [$id]) ? 'Retirez d\'abord les cours rattachés à cette UE.' : '',
            'fields' => ['code' => ['Code', 'text', 'req', 'unique'], 'intitule' => ['Intitulé', 'text', 'req'], 'semestre' => ['Semestre', 'select', $semestres], 'parcours_numero' => ['Parcours', 'select', $parcoursOpt], 'ordre' => ['Ordre sur le bulletin', 'number', 'req']],
            'init' => ['ordre' => 1],
        ],
        'annees' => [
            'title' => 'Années académiques', 'one' => 'l\'année', 'table' => 'annees', 'order' => 'libelle DESC',
            'intro' => 'L\'année en cours détermine les inscriptions, les sessions et les sujets affichés.',
            'list' => ['libelle' => 'Année', 'date_debut' => 'Début', 'date_fin' => 'Fin', 'courante' => 'En cours'], 'search' => ['libelle'],
            'fmt' => ['date_debut' => 'date', 'date_fin' => 'date', 'courante' => 'bool'],
            'check' => fn(array &$d, ?int $id) => (preg_match('/^\d{4}-\d{4}$/', $d['libelle']) ? [] : ['Année : écrivez par exemple 2027-2028.']) + (!$d['courante'] && $id && val('SELECT courante FROM annees WHERE id = ?', [$id]) ? [1 => 'Pour changer d\'année, cochez « Année en cours » sur la nouvelle année.'] : []),
            'after' => function (int $id, array $d) { if ($d['courante']) q('UPDATE annees SET courante = (id = ?)', [$id]); },
            'nodelete' => fn($id) => val('SELECT courante FROM annees WHERE id = ?', [$id]) ? 'L\'année en cours ne peut pas être supprimée.' : (val('SELECT (SELECT COUNT(*) FROM inscriptions WHERE annee_id = ?) + (SELECT COUNT(*) FROM utilisateurs WHERE annee_id = ?)', [$id, $id]) ? 'Des étudiants sont rattachés à cette année.' : ''),
            'fields' => ['libelle' => ['Année', 'text', 'req', 'unique'], 'date_debut' => ['Début', 'date'], 'date_fin' => ['Fin', 'date'], 'courante' => ['Année en cours', 'bool']],
        ],
        'sessions_examen' => [
            'title' => 'Sessions d\'examen', 'one' => 'la session', 'table' => 'sessions_examen', 'order' => 'id DESC', 'nav' => 'cotes',
            'list' => ['annee_id' => 'Année', 'semestre' => 'Semestre', 'type' => 'Type', 'statut' => 'Statut'],
            'init' => ['annee_id' => annee()['id']],
            'check' => fn(array &$d, ?int $id) => ($d['date_debut'] && $d['date_fin'] && $d['date_fin'] < $d['date_debut'] ? ['La date de fin précède la date de début.'] : [])
                + (val('SELECT id FROM sessions_examen WHERE annee_id = ? AND semestre = ? AND type = ? AND id <> ?', [$d['annee_id'], $d['semestre'], $d['type'], (int)$id]) ? [1 => 'Cette session existe déjà.'] : [])
                + ($id && ($o = one('SELECT * FROM sessions_examen WHERE id = ?', [$id])) && [$o['annee_id'], $o['semestre'], $o['type']] != [$d['annee_id'], $d['semestre'], $d['type']] && val('SELECT COUNT(*) FROM feuilles_cotes WHERE session_id = ?', [$id]) ? [2 => 'Des cotes existent déjà : l\'année, le semestre et le type ne peuvent plus changer.'] : []),
            'after' => function (int $id) { redirect('cotes.php?p=session&id=' . $id); },
            'fields' => ['annee_id' => ['Année académique', 'select', $annees], 'semestre' => ['Semestre', 'select', $semestres], 'type' => ['Type', 'select', ['ordinaire' => 'Session ordinaire', 'rattrapage' => 'Session de rattrapage']],
                'date_debut' => ['Début des examens', 'date'], 'date_fin' => ['Fin des examens', 'date'], 'date_limite_cotes' => ['Remise des cotes avant le', 'date'],
                'statut' => ['Statut', 'select', ['planifiee' => 'Planifiée', 'ouverte' => 'Ouverte à la saisie', 'cloturee' => 'Clôturée']]],
        ],
        'journal' => [
            'title' => 'Journal d\'activité', 'one' => 'l\'entrée', 'table' => 'journal', 'order' => 'id DESC', 'create' => false, 'edit' => false, 'delete' => false,
            'intro' => 'Qui a fait quoi : cotes, jurys, sujets, comptes.', 'vide' => 'Aucune activité enregistrée.',
            'list' => ['created_at' => 'Date', 'auteur' => 'Auteur', 'action' => 'Action', 'detail' => 'Détail'], 'search' => ['auteur', 'action', 'detail'], 'fmt' => ['created_at' => 'datetime'],
            'fields' => ['created_at' => ['Date', 'readonly'], 'auteur' => ['Auteur', 'text'], 'action' => ['Action', 'text'], 'detail' => ['Détail', 'text']],
        ],
        'utilisateurs' => [
            'title' => 'Utilisateurs', 'one' => 'l\'utilisateur', 'icon' => 'fa-users',
            'table' => 'utilisateurs', 'order' => 'created_at DESC',
            'intro' => 'Tous les comptes : administrateurs, professeurs, étudiants et candidats.',
            'list' => ['nom' => 'Nom', 'prenom' => 'Prénom', 'email' => 'Email', 'role' => 'Rôle', 'actif' => 'Actif', 'derniere_connexion' => 'Dernière connexion'],
            'search' => ['nom', 'prenom', 'email', 'telephone', 'promotion'],
            'filters' => ['role' => ROLES, 'actif' => ['1' => 'Actif', '0' => 'Désactivé']],
            'fmt' => ['role' => 'badge', 'actif' => 'bool', 'derniere_connexion' => 'datetime'], 'init' => ['role' => 'formateur'],
            'fields' => [
                'prenom' => ['Prénom', 'text', 'req'], 'nom' => ['Nom', 'text', 'req'], 'postnom' => ['Postnom', 'text'],
                'email' => ['Adresse électronique', 'email', 'req', 'unique'], 'telephone' => ['Téléphone', 'tel'],
                'role' => ['Rôle', 'select', ROLES], 'fonction' => ['Fonction / titre', 'text'],
                'mot_de_passe' => ['Mot de passe', 'password'], 'actif' => ['Compte actif', 'bool'],
            ],
            'hide_view' => ['mot_de_passe'],
        ],
        'cours' => [
            'title' => 'Cours', 'one' => 'le cours', 'icon' => 'fa-book-open',
            'table' => 'cours', 'order' => 'cours.code ASC',
            'select' => "cours.*, CONCAT(u.prenom, ' ', u.nom) AS formateur, (SELECT COUNT(*) FROM inscriptions i WHERE i.cours_id = cours.id AND i.annee_id = " . (int)annee()['id'] . ") AS inscrits",
            'from' => 'cours LEFT JOIN utilisateurs u ON u.id = cours.formateur_id',
            'intro' => 'Attribuez un professeur, rattachez le cours à son UE et inscrivez les étudiants.', 'tools' => btn('admin.php?m=cours&a=s3', 'Créer les cours du S3', 'fa-wand-magic-sparkles', 'btn btn-line'),
            'list' => ['code' => 'Code', 'titre' => 'Intitulé', 'parcours_numero' => 'Parcours', 'semestre' => 'Semestre', 'formateur' => 'Professeur', 'inscrits' => 'Inscrits', 'actif' => 'Actif'],
            'search' => ['cours.code', 'cours.titre', 'u.nom', 'u.prenom'],
            'filters' => ['parcours_numero' => $parcoursOpt, 'semestre' => $semestres, 'formateur_id' => $profs],
            'fmt' => ['actif' => 'bool', 'parcours_numero' => 'parcours'],
            'fields' => [
                'code' => ['Code', 'text', 'req', 'unique'], 'titre' => ['Intitulé', 'text', 'req'], 'ue_id' => ['Unité d\'enseignement', 'select', $uesOpt],
                'parcours_numero' => ['Parcours', 'select', $parcoursOpt], 'semestre' => ['Semestre', 'select', $semestres],
                'credits' => ['Crédits', 'number', 'req'], 'formateur_id' => ['Professeur', 'select', $profs],
                'description' => ['Description', 'textarea'], 'actif' => ['Cours actif', 'bool'],
            ],
        ],

        /* ---------------- Cours en ligne payants ---------------- */
        'cours_ligne' => [
            'title' => 'Cours en ligne', 'one' => 'le cours', 'icon' => 'fa-store', 'table' => 'cours_ligne', 'order' => 'id ASC',
            'intro' => 'Cours vendus dans le catalogue public. Un prix d\'exemple est confirmé dès que vous décochez la case dans la fiche.',
            'list' => ['titre' => 'Titre', 'categorie' => 'Domaine', 'niveau' => 'Niveau', 'prix' => 'Prix', 'prix_exemple' => 'Prix d\'exemple', 'publiee' => 'Publié'],
            'search' => ['titre', 'resume', 'categorie', 'mots_cles'], 'filters' => ['niveau' => ['Débutant', 'Intermédiaire', 'Avancé'], 'publiee' => ['1' => 'Oui', '0' => 'Non']],
            'fmt' => ['prix' => 'prix', 'prix_exemple' => 'bool', 'publiee' => 'bool'],
            'check' => function (array &$d, ?int $id) {
                $err = [];
                if (trim((string)$d['slug']) === '') $d['slug'] = $d['titre'];
                $d['slug'] = trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower((string)iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', strtr((string)$d['slug'], ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'É' => 'e', 'à' => 'a', 'â' => 'a', 'ç' => 'c', 'ô' => 'o', 'î' => 'i', 'ï' => 'i', 'û' => 'u', 'ù' => 'u', '\'' => '-', '’' => '-'])))), '-');
                if ($d['slug'] === '') $err[] = 'Titre : utilisez au moins une lettre ou un chiffre.';
                elseif (val('SELECT id FROM cours_ligne WHERE slug = ? AND id <> ?', [$d['slug'], (int)$id])) $err[] = 'Adresse de la page : déjà utilisée par un autre cours.';
                if ($d['prix'] !== null && (float)$d['prix'] < 0) $err[] = 'Prix : il ne peut pas être négatif.';
                if ((string)$d['image'] !== '' && !preg_match('~^(https://\S+|assets/[\w/.-]+)$~', (string)$d['image'])) $err[] = 'Image : indiquez un fichier du dossier assets/ ou une adresse https://';
                return $err;
            },
            'nodelete' => fn(int $id) => val('SELECT 1 FROM commande_lignes WHERE cours_id = ? LIMIT 1', [$id]) ? 'Ce cours a déjà été commandé. Décochez « Publié » pour le retirer du catalogue.' : null,
            'fields' => [
                'titre' => ['Titre', 'text', 'req'], 'slug' => ['Adresse de la page (créée d\'après le titre si vide)', 'text'],
                'categorie' => ['Domaine', 'text', 'req'], 'niveau' => ['Niveau', 'select', ['Débutant', 'Intermédiaire', 'Avancé']],
                'duree' => ['Durée', 'text'], 'prix' => ['Prix en USD (vide : sur demande, 0 : gratuit)', 'number'],
                'formateur_id' => ['Instructeur', 'select', $profs], 'image' => ['Image (fichier du dossier assets/ ou adresse https)', 'text'],
                'resume' => ['Résumé', 'textarea', 'req'], 'description' => ['Description', 'textarea'],
                'objectifs' => ['Ce que l\'on apprend (une ligne par point)', 'textarea'], 'prerequis' => ['Prérequis (une ligne par point)', 'textarea'],
                'inclus' => ['Autres éléments compris dans le cours (une ligne par point)', 'textarea'], 'mots_cles' => ['Mots-clés (séparés par des virgules)', 'text'],
                'certificat' => ['Certificat délivré par le GPE', 'bool'], 'prix_exemple' => ['Prix d\'exemple (à décocher quand le prix est confirmé)', 'bool'], 'publiee' => ['Publié dans le catalogue', 'bool'],
            ],
        ],
        'lecons' => [
            'title' => 'Leçons', 'one' => 'la leçon', 'icon' => 'fa-list', 'nav' => 'cours_ligne', 'table' => 'lecons', 'order' => 'cours_id, ordre, id',
            'init' => ['cours_id' => (int)input('cours_id'), 'module' => 'Module 1', 'ordre' => 1 + (int)val('SELECT MAX(ordre) FROM lecons WHERE cours_id = ?', [(int)input('cours_id')])],
            'list' => ['titre' => 'Titre', 'cours_id' => 'Cours', 'module' => 'Module', 'type' => 'Type', 'apercu' => 'Aperçu gratuit'],
            'search' => ['titre', 'module'], 'fmt' => ['apercu' => 'bool'],
            'check' => fn(array &$d, ?int $id) => array_filter([$d['cours_id'] ? null : 'Cours : obligatoire.', (string)$d['lien'] !== '' && !preg_match('~^https?://\S+$~', (string)$d['lien']) ? 'Lien : il doit commencer par https://' : null]),
            'after' => function (int $id, array $d) { redirect('admin.php?m=cours_ligne&a=view&id=' . (int)$d['cours_id']); },
            'fields' => [
                'cours_id' => ['Cours', 'select', array_column(all('SELECT id, titre FROM cours_ligne ORDER BY titre'), 'titre', 'id')], 'module' => ['Module', 'text', 'req'],
                'titre' => ['Titre de la leçon', 'text', 'req'], 'type' => ['Type', 'select', ['texte' => 'Texte', 'video' => 'Vidéo', 'document' => 'Document']],
                'ordre' => ['Ordre', 'number', 'req'], 'lien' => ['Lien de la vidéo ou du document', 'text'],
                'contenu' => ['Contenu', 'textarea'], 'apercu' => ['Aperçu gratuit avant achat', 'bool'],
            ],
        ],
        'commandes' => [
            'title' => 'Commandes', 'one' => 'la commande', 'icon' => 'fa-receipt', 'table' => 'commandes', 'order' => 'id DESC', 'create' => false, 'edit' => false, 'delete' => false, 'notes' => true,
            'intro' => 'Achats de cours en ligne. Les commandes d\'essai n\'ont aucune valeur et ne comptent pas dans les encaissements.',
            'list' => ['reference' => 'Référence', 'client' => 'Client', 'total' => 'Total', 'moyen' => 'Moyen', 'statut' => 'Statut', 'test' => 'Essai', 'created_at' => 'Date'],
            'search' => ['reference', 'client', 'email'], 'filters' => ['statut' => ['En attente', 'À vérifier', 'Payée', 'Échouée', 'Annulée', 'Remboursée'], 'moyen' => MOYENS, 'test' => ['1' => 'Oui', '0' => 'Non']],
            'fmt' => ['total' => 'prix', 'statut' => 'badge', 'test' => 'bool', 'created_at' => 'datetime'],
            'fields' => [
                'reference' => ['Référence', 'text'], 'statut' => ['Statut', 'select', ['En attente', 'À vérifier', 'Payée', 'Échouée', 'Annulée', 'Remboursée']], 'client' => ['Client', 'text'], 'email' => ['Adresse électronique', 'email'],
                'total' => ['Total (USD)', 'number'], 'moyen' => ['Moyen choisi', 'select', ['' => '—'] + MOYENS], 'test' => ['Essai', 'bool'], 'payee_le' => ['Payée le', 'readonly'], 'created_at' => ['Créée le', 'readonly'],
            ],
        ],
        'avis_cours' => [
            'title' => 'Avis sur les cours', 'one' => 'l\'avis', 'icon' => 'fa-star', 'table' => 'avis_cours', 'order' => "statut = 'En attente' DESC, id DESC", 'create' => false, 'edit' => false,
            'intro' => 'Avis déposés par les inscrits. Seuls les avis publiés apparaissent sur la fiche du cours.',
            'list' => ['cours_id' => 'Cours', 'utilisateur_id' => 'Auteur', 'note' => 'Note', 'statut' => 'Statut', 'created_at' => 'Date'],
            'filters' => ['statut' => ['En attente', 'Publié', 'Refusé']], 'fmt' => ['statut' => 'badge', 'created_at' => 'date'],
            'fields' => [
                'cours_id' => ['Cours', 'select', array_column(all('SELECT id, titre FROM cours_ligne'), 'titre', 'id')],
                'utilisateur_id' => ['Auteur', 'select', array_column(all("SELECT u.id, CONCAT(u.prenom, ' ', u.nom) n FROM utilisateurs u JOIN avis_cours a ON a.utilisateur_id = u.id"), 'n', 'id')],
                'note' => ['Note sur 5', 'number'], 'commentaire' => ['Commentaire', 'textarea'], 'statut' => ['Statut', 'select', ['En attente', 'Publié', 'Refusé']], 'created_at' => ['Déposé le', 'readonly'],
            ],
            'quick' => ['statut' => ['En attente', 'Publié', 'Refusé']],
        ],

        /* ---------------- Contenus du site ---------------- */
        'actualites' => [
            'title' => 'Actualités', 'one' => 'l\'actualité', 'icon' => 'fa-newspaper',
            'table' => 'actualites', 'order' => 'date_pub DESC',
            'list' => ['titre_fr' => 'Titre', 'badge' => 'Rubrique', 'date_pub' => 'Publication', 'a_la_une' => 'À la une'],
            'search' => ['titre_fr', 'resume_fr', 'slug'], 'fmt' => ['date_pub' => 'date', 'a_la_une' => 'bool'],
            'fields' => [
                'titre_fr' => ['Titre (FR)', 'text', 'req'], 'titre_en' => ['Titre (EN)', 'text'],
                'slug' => ['Identifiant d\'URL', 'text', 'req', 'unique'], 'badge' => ['Rubrique', 'text'],
                'date_pub' => ['Date de publication', 'date'], 'date_affichage' => ['Date affichée', 'text'],
                'image' => ['Image (chemin)', 'text'], 'a_la_une' => ['À la une', 'bool'],
                'resume_fr' => ['Résumé (FR)', 'textarea'], 'resume_en' => ['Résumé (EN)', 'textarea'],
                'contenu_fr' => ['Contenu (FR)', 'textarea'], 'contenu_en' => ['Contenu (EN)', 'textarea'],
            ],
        ],
        'parcours' => [
            'title' => 'Parcours', 'one' => 'le parcours', 'icon' => 'fa-route',
            'table' => 'parcours', 'order' => 'numero ASC',
            'list' => ['numero' => 'N°', 'nom_court_fr' => 'Intitulé', 'slug' => 'Page', 'est_coeur_historique' => 'Cœur historique'],
            'search' => ['nom_court_fr', 'nom_complet_fr', 'slug'], 'fmt' => ['est_coeur_historique' => 'bool'],
            'fields' => [
                'numero' => ['Numéro', 'number', 'req', 'unique'], 'slug' => ['Identifiant d\'URL', 'text', 'req', 'unique'],
                'nom_court_fr' => ['Intitulé court (FR)', 'text', 'req'], 'nom_court_en' => ['Intitulé court (EN)', 'text', 'req'],
                'nom_complet_fr' => ['Intitulé complet (FR)', 'text', 'req'], 'nom_complet_en' => ['Intitulé complet (EN)', 'text', 'req'],
                'accroche_fr' => ['Accroche (FR)', 'textarea', 'req'], 'accroche_en' => ['Accroche (EN)', 'textarea', 'req'],
                'laboratoire_id' => ['Laboratoire adossé', 'select', $labos],
                'competences_json' => ['Compétences (JSON)', 'json', 'req'], 'modules_s3_json' => ['Modules S3 (JSON)', 'json', 'req'],
                'debouches_fr' => ['Débouchés (FR)', 'textarea', 'req'], 'debouches_en' => ['Débouchés (EN)', 'textarea', 'req'],
                'est_coeur_historique' => ['Cœur historique', 'bool'],
            ],
        ],
        'certificats' => [
            'title' => 'Certificats exécutifs', 'one' => 'le certificat', 'icon' => 'fa-certificate',
            'table' => 'certificats', 'order' => 'id ASC',
            'list' => ['titre_fr' => 'Intitulé', 'duree' => 'Durée', 'badge' => 'Badge'],
            'search' => ['titre_fr', 'description_fr'],
            'fields' => [
                'titre_fr' => ['Intitulé (FR)', 'text', 'req'], 'titre_en' => ['Intitulé (EN)', 'text', 'req'],
                'duree' => ['Durée', 'text', 'req'], 'badge' => ['Badge', 'text'],
                'description_fr' => ['Description (FR)', 'textarea', 'req'], 'description_en' => ['Description (EN)', 'textarea', 'req'],
            ],
        ],
        'laboratoires' => [
            'title' => 'Laboratoires', 'one' => 'le laboratoire', 'icon' => 'fa-flask',
            'table' => 'laboratoires', 'order' => 'numero ASC',
            'list' => ['numero' => 'N°', 'nom_fr' => 'Intitulé', 'partenaire_referent' => 'Partenaire référent'],
            'search' => ['nom_fr', 'description_fr', 'partenaire_referent'],
            'fields' => [
                'numero' => ['Numéro', 'number', 'req'], 'nom_fr' => ['Intitulé (FR)', 'text', 'req'], 'nom_en' => ['Intitulé (EN)', 'text', 'req'],
                'description_fr' => ['Description (FR)', 'textarea', 'req'], 'description_en' => ['Description (EN)', 'textarea', 'req'],
                'partenaire_referent' => ['Partenaire référent', 'text'],
            ],
        ],
        'chatbot_faq' => [
            'title' => 'Assistant : questions fréquentes', 'one' => 'la réponse', 'icon' => 'fa-robot',
            'table' => 'chatbot_faq', 'order' => 'id ASC',
            'intro' => 'Réponses utilisées par l\'assistant du site. Les mots-clés déclenchent la réponse.',
            'list' => ['categorie' => 'Catégorie', 'question_fr' => 'Question', 'action_label_fr' => 'Bouton proposé'],
            'search' => ['categorie', 'mots_cles', 'question_fr', 'reponse_fr'],
            'fields' => [
                'categorie' => ['Catégorie', 'text', 'req'], 'mots_cles' => ['Mots-clés (séparés par des virgules)', 'textarea', 'req'],
                'question_fr' => ['Question (FR)', 'text', 'req'], 'reponse_fr' => ['Réponse (FR)', 'textarea', 'req'],
                'question_en' => ['Question (EN)', 'text', 'req'], 'reponse_en' => ['Réponse (EN)', 'textarea', 'req'],
                'action_type' => ['Type d\'action', 'select', ['' => 'Aucune', 'link' => 'Lien', 'contact' => 'Contact', 'track' => 'Parcours']],
                'action_cible' => ['Cible de l\'action', 'text'], 'action_label_fr' => ['Libellé du bouton (FR)', 'text'],
                'action_label_en' => ['Libellé du bouton (EN)', 'text'],
            ],
        ],
    ];
}
