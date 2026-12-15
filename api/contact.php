<?php
/**
 * API Formulaire de contact orienté par service
 * Programme GPE - Université de Kinshasa
 */
require_once __DIR__ . '/config.php';

$pdo = getDBConnection();
if (!$pdo) {
    sendResponse(false, "Service momentanément indisponible. Réessayez dans quelques minutes ou écrivez à secretariat@gpekinshasa.cd.", null, 503);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = readInput();

    $nom_prenom = trim($input['nom_prenom'] ?? '');
    $email = trim($input['email'] ?? '');
    $telephone = trim($input['telephone'] ?? '');
    $objet = trim($input['objet'] ?? 'Candidature');
    $message = trim($input['message'] ?? '');

    // Attribution automatique du service selon l'objet (conforme page 36 et 43)
    $service = 'secretariat@gpekinshasa.cd';
    switch (strtolower($objet)) {
        case 'candidature':
            $service = 'admission@gpekinshasa.cd';
            break;
        case 'partenariat':
        case 'étude ou conseil':
        case 'etude ou conseil':
            $service = 'direction@gpekinshasa.cd';
            break;
        case 'presse':
        case 'communication':
            $service = 'communication@gpekinshasa.cd';
            break;
        case 'formation sur mesure':
        default:
            $service = 'secretariat@gpekinshasa.cd';
            break;
    }

    $choisi = strtolower(trim($input['service_destinataire'] ?? ''));
    if (in_array($choisi, ['admission@gpekinshasa.cd', 'direction@gpekinshasa.cd', 'communication@gpekinshasa.cd', 'secretariat@gpekinshasa.cd'], true)) {
        $service = $choisi;
    }

    if (empty($nom_prenom) || empty($email) || empty($message)) {
        sendResponse(false, "Veuillez remplir votre nom, votre adresse email et votre message.", null, 400);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendResponse(false, "Veuillez saisir une adresse électronique valide.", null, 400);
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO contacts (nom_prenom, email, telephone, service_destinataire, objet, message) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$nom_prenom, $email, $telephone, $service, $objet, $message]);

        sendResponse(true, "Votre message a été transmis avec succès au service concerné ({$service}). Nous vous répondrons sous deux jours ouvrables.", [
            'id' => $pdo->lastInsertId(),
            'service' => $service,
            'delai_cible' => '2 jours ouvrables'
        ]);
    } catch (PDOException $e) {
        dbFailure($e);
    }
}
