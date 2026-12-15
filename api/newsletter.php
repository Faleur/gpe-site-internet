<?php
/**
 * API Inscription à la lettre d'information (Newsletter)
 */
require_once __DIR__ . '/config.php';

$pdo = getDBConnection();
if (!$pdo) {
    sendResponse(false, "Service momentanément indisponible. Réessayez dans quelques minutes ou écrivez à secretariat@gpekinshasa.cd.", null, 503);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = readInput();
    $email = trim($input['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendResponse(false, "Veuillez saisir une adresse électronique valide.", null, 400);
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO newsletter (email, jeton) VALUES (?, ?) ON DUPLICATE KEY UPDATE consentement = 1");
        $stmt->execute([strtolower($email), bin2hex(random_bytes(16))]);

        sendResponse(true, "Vous êtes bien inscrit à la lettre d'information du GPE. Merci pour votre intérêt !", [
            'email' => $email
        ]);
    } catch (PDOException $e) {
        dbFailure($e);
    }
}
