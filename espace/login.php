<?php
/**
 * Connexion : reçoit le formulaire de connexion.html.
 * Répond en JSON aux appels fetch, sinon redirige.
 */
require __DIR__ . '/inc/bootstrap.php';
db();
$json = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
function out(bool $ok, string $msg, string $to = ''): void
{
    global $json;
    if ($json) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => $ok, 'message' => $msg, 'redirect' => $to ? 'espace/' . $to : ''], JSON_UNESCAPED_UNICODE);
        exit;
    }
    redirect($ok ? $to : '../connexion.html?erreur=1');
}
if (!is_post()) {
    $u = user();
    redirect($u ? ROLE_HOME[$u['role']] : '../connexion.html');
}
$email = strtolower((string)input('email'));
$pass = (string)($_POST['mot_de_passe'] ?? '');
if ($email === '' || $pass === '') out(false, 'Renseignez votre adresse électronique et votre mot de passe.');
[$ok, $res] = attempt_login($email, $pass);
if ($ok && input('souvenir') !== '') {
    $p = session_get_cookie_params();
    setcookie(session_name(), session_id(), ['expires' => time() + 7 * 86400, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
}
$ok ? out(true, 'Connexion réussie, redirection…', apres_connexion($res)) : out(false, $res);
