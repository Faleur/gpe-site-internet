<?php
/**
 * Configuration de connexion à la base de données WAMP gpe_data
 * Programme GPE - Université de Kinshasa
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once dirname(__DIR__) . '/espace/inc/config.php';
require_once dirname(__DIR__) . '/espace/inc/schema.php';

/** Même base que l'espace. Renvoie null si elle est injoignable. */
function getDBConnection() {
    $c = db_config();
    try {
        $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => 2,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'", // même rigueur sous WAMP et en ligne
        ]);
        migrate($pdo);
        return $pdo;
    } catch (PDOException $e) {
        error_log('[GPE api] ' . $e->getMessage());
        return null;
    }
}

/** Données du formulaire (JSON ou POST), en textes uniquement. */
function readInput() {
    $in = json_decode((string)file_get_contents('php://input'), true);
    return array_filter(is_array($in) ? $in : $_POST, 'is_scalar');
}

/** L'erreur technique va dans le journal du serveur, jamais au visiteur. */
function dbFailure(PDOException $e) {
    error_log('[GPE api] ' . $e->getMessage());
    sendResponse(false, "Enregistrement impossible pour le moment. Vérifiez la longueur de vos réponses ou écrivez à secretariat@gpekinshasa.cd.", null, 500);
}

function sendResponse($success, $message, $data = null, $code = 200) {
    http_response_code($code);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit();
}
