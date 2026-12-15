<?php
/**
 * API Recensement Alumni GPE Kinshasa
 */
require_once __DIR__ . '/config.php';

$pdo = getDBConnection();
if (!$pdo) {
    sendResponse(false, "Service momentanément indisponible. Réessayez dans quelques minutes ou écrivez à secretariat@gpekinshasa.cd.", null, 503);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = readInput();

    $nom_prenom = trim($input['nom_prenom'] ?? '');
    $promotion = trim($input['promotion'] ?? '');
    $pays = trim($input['pays'] ?? '');
    $fonction_actuelle = trim($input['fonction_actuelle'] ?? '');
    $organisation = trim($input['organisation'] ?? '');
    $email = trim($input['email'] ?? '');
    $telephone = trim($input['telephone'] ?? '');
    $mentorat = !empty($input['mentorat']) ? 1 : 0;
    $parrainage = !empty($input['parrainage']) ? 1 : 0;
    $message = trim($input['message'] ?? '');

    if (empty($nom_prenom) || empty($email) || empty($promotion) || empty($pays)) {
        sendResponse(false, "Veuillez renseigner votre nom, promotion, pays et adresse email.", null, 400);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendResponse(false, "Veuillez saisir une adresse électronique valide.", null, 400);
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO alumni 
            (nom_prenom, promotion, pays, fonction_actuelle, organisation, email, telephone, souhaite_mentorat, souhaite_parrainage, message) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $nom_prenom, $promotion, $pays, $fonction_actuelle, $organisation, $email, $telephone, $mentorat, $parrainage, $message
        ]);

        sendResponse(true, "Merci de rejoindre le réseau mondial des Alumni du GPE ! Votre fiche a été enregistrée.", [
            'id' => $pdo->lastInsertId(),
            'nom' => $nom_prenom
        ]);
    } catch (PDOException $e) {
        dbFailure($e);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->query("SELECT nom_prenom, promotion, pays, fonction_actuelle, organisation, souhaite_mentorat FROM alumni ORDER BY created_at DESC LIMIT 30");
        $alumni = $stmt->fetchAll();
        sendResponse(true, "Réseau des Alumni", $alumni);
    } catch (PDOException $e) {
        dbFailure($e);
    }
}
