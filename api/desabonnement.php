<?php
/** Désabonnement de la newsletter (lien personnel en bas de chaque envoi). */
require_once __DIR__ . '/config.php';
header('Content-Type: text/html; charset=UTF-8');
header('Referrer-Policy: no-referrer');
$j = is_string($_REQUEST['j'] ?? null) ? $_REQUEST['j'] : '';
$pdo = getDBConnection();
$ok = false;
if ($pdo && preg_match('/^[a-f0-9]{32}$/', $j)) {
    $st = $pdo->prepare('SELECT COUNT(*) FROM newsletter WHERE jeton = ?');
    $st->execute([$j]);
    $ok = (bool)$st->fetchColumn();
}
$done = false;
if ($ok && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->prepare('UPDATE newsletter SET consentement = 0 WHERE jeton = ?')->execute([$j]);
    $done = true;
}
?><!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta name="robots" content="noindex">
<title>Newsletter · GPE Kinshasa</title><link href="../assets/vendor/fonts/lexend.css" rel="stylesheet">
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#F5F2EB;font:300 16px/1.6 Lexend,system-ui,sans-serif;color:#000}main{max-width:460px;margin:20px;padding:40px;background:#fff}h1{font-size:24px;font-weight:500;margin:20px 0 10px}img{height:56px}button{height:46px;padding:0 22px;border:0;background:#000;color:#fff;font:inherit;cursor:pointer}a{color:#000;text-decoration:none;font-weight:500}</style></head>
<body><main><img src="../assets/img/logo-gpe.png" alt="GPE"><h1>Newsletter du GPE</h1>
<?php if ($done): ?><p>C'est fait. Vous ne recevrez plus nos lettres.</p><p><a href="../index.html">Retour au site</a></p>
<?php elseif ($ok): ?><p>Souhaitez-vous ne plus recevoir la newsletter du GPE ?</p><form method="post"><input type="hidden" name="j" value="<?= htmlspecialchars($j, ENT_QUOTES) ?>"><button>Me désabonner</button></form>
<?php else: ?><p>Ce lien n'est pas valide. Écrivez à secretariat@gpekinshasa.cd et nous vous désabonnerons.</p><?php endif; ?>
</main></body></html>
