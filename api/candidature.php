<?php
/**
 * API Candidatures Master GPE
 */
require_once __DIR__ . '/config.php';

$pdo = getDBConnection();
if (!$pdo) {
    sendResponse(false, "Service momentanément indisponible. Réessayez dans quelques minutes ou écrivez à secretariat@gpekinshasa.cd.", null, 503);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = readInput();

    $nom = trim($input['nom'] ?? '');
    $prenom = trim($input['prenom'] ?? '');
    $email = trim($input['email'] ?? '');
    $telephone = trim($input['telephone'] ?? '');
    $pays = trim($input['pays'] ?? 'RDC');
    $parcours_numero = intval($input['parcours_numero'] ?? 1);
    $st = $pdo->prepare('SELECT nom_court_fr FROM parcours WHERE numero = ?');
    $st->execute([$parcours_numero]);
    $parcours_nom = $st->fetchColumn();
    if ($parcours_nom === false) {
        sendResponse(false, "Choisissez un parcours dans la liste.", null, 400);
    }
    $profil = trim($input['profil'] ?? 'Cadre administration');
    $niveau_etudes = trim($input['niveau_etudes'] ?? 'Licence / Bac+5');
    $experience_annees = intval($input['experience_annees'] ?? 0);
    $organisme = trim($input['organisme_employeur'] ?? '');
    $demande_bourse = ($input['demande_bourse'] ?? 'Non') === 'Oui' ? 'Oui' : 'Non';
    $message = trim($input['message'] ?? '');

    if (empty($nom) || empty($prenom) || empty($email) || empty($telephone)) {
        sendResponse(false, "Veuillez remplir tous les champs obligatoires (nom, prénom, email, téléphone).", null, 400);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendResponse(false, "Veuillez saisir une adresse électronique valide.", null, 400);
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO candidatures 
            (nom, prenom, email, telephone, pays, parcours_numero, parcours_nom, profil, niveau_etudes, experience_annees, organisme_employeur, demande_bourse, message) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $nom, $prenom, $email, $telephone, $pays, $parcours_numero, $parcours_nom, $profil, $niveau_etudes, $experience_annees, $organisme, $demande_bourse, $message
        ]);

        $candidatureId = $pdo->lastInsertId();
        sendResponse(true, "Votre dossier de pré-candidature a été enregistré avec succès pour la rentrée d'octobre 2027.", [
            'id' => $candidatureId,
            'numero_dossier' => 'GPE-2027-' . str_pad($candidatureId, 4, '0', STR_PAD_LEFT),
            'statut' => 'En attente d\'examen'
        ]);
    } catch (PDOException $e) {
        dbFailure($e);
    }
} else {
    // La liste des candidatures n'est plus publique : elle se consulte dans le back-office (espace/admin.php).
    sendResponse(false, "Accès réservé à l'administration du GPE.", null, 403);
}
