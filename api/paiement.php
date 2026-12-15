<?php
/**
 * Notifications des prestataires de paiement.
 * Une notification n'est qu'un signal : le statut est toujours redemandé au prestataire (CinetPay)
 * ou laissé à la vérification d'un administrateur (MaxiCash).
 */
require __DIR__ . '/../espace/inc/bootstrap.php';
require __DIR__ . '/../espace/inc/layout.php';
require __DIR__ . '/../espace/inc/boutique.php';
header('Content-Type: text/plain; charset=UTF-8');
$in = json_decode((string)file_get_contents('php://input'), true);
$in = is_array($in) ? $in : $_POST;
$g = fn(string $k): string => is_scalar($in[$k] ?? null) ? (string)$in[$k] : '';
$p = is_string($_GET['p'] ?? null) ? $_GET['p'] : '';
try {
    if ($p === 'cinetpay') {
        $pai = one("SELECT * FROM paiements WHERE ref_marchand = ? AND prestataire = 'cinetpay'", [$g('merchant_transaction_id')]);
        if (!$pai || !$pai['jeton'] || !hash_equals($pai['jeton'], $g('notify_token'))) { http_response_code(403); exit('refusé'); }
        pay_refresh($pai);
    } elseif ($p === 'maxicash') {
        $t = is_string($_GET['t'] ?? null) ? $_GET['t'] : '';
        $pai = $t === '' ? null : one("SELECT * FROM paiements WHERE jeton = ? AND prestataire = 'maxicash'", [$t]);
        if (!$pai || !pay_claim($pai, $t)) { http_response_code(403); exit('refusé'); }
    } else { http_response_code(404); exit('inconnu'); }
} catch (RuntimeException $x) { http_response_code(503); exit('réessayer'); }
echo 'OK';
