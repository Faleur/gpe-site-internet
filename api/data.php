<?php
/**
 * API Fourniture des données globales du GPE (Parcours, Certificats, Actualités, Labos)
 */
require_once __DIR__ . '/config.php';

$pdo = getDBConnection();
if (!$pdo) {
    sendResponse(false, "Service momentanément indisponible. Réessayez dans quelques minutes ou écrivez à secretariat@gpekinshasa.cd.", null, 503);
}

try {
    // 1. Parcours
    $stmtParcours = $pdo->query("SELECT * FROM parcours ORDER BY numero ASC");
    $parcours = $stmtParcours->fetchAll();
    foreach ($parcours as &$p) {
        $p['competences'] = json_decode($p['competences_json'], true);
        $p['modules_s3'] = json_decode($p['modules_s3_json'], true);
        unset($p['competences_json'], $p['modules_s3_json']);
    }

    // 2. Certificats
    $stmtCertificats = $pdo->query("SELECT * FROM certificats ORDER BY id ASC");
    $certificats = $stmtCertificats->fetchAll();

    // 3. Laboratoires
    $stmtLabos = $pdo->query("SELECT * FROM laboratoires ORDER BY numero ASC");
    $labos = $stmtLabos->fetchAll();

    // 4. Actualités
    $stmtActus = $pdo->query("SELECT * FROM actualites ORDER BY a_la_une DESC, date_pub DESC");
    $actus = $stmtActus->fetchAll();

    sendResponse(true, "Données GPE récupérées avec succès", [
        'parcours' => $parcours,
        'certificats' => $certificats,
        'laboratoires' => $labos,
        'actualites' => $actus
    ]);
} catch (PDOException $e) {
    dbFailure($e);
}
