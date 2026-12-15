<?php
/**
 * Espace GPE : socle commun (base, session, sécurité, aides)
 * Programme GPE - Université de Kinshasa
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/schema.php';

const APP_NAME = 'Espace GPE';
const ROLES = [
    'admin'     => 'Administrateur',
    'formateur' => 'Professeur',
    'apprenant' => 'Étudiant',
    'candidat'  => 'Candidat',
];
const ROLE_HOME = [
    'admin'     => 'admin.php',
    'formateur' => 'professeur.php',
    'apprenant' => 'etudiant.php',
    'candidat'  => 'candidat.php',
];

/* ---------- Session ---------- */
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.gc_maxlifetime', (string)(7 * 86400));
    ini_set('session.use_strict_mode', '1');
    session_name('gpe_espace');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

/* ---------- Base de données ---------- */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $cfg = db_config();
    try {
        $pdo = new PDO(
            "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['name']};charset=utf8mb4",
            $cfg['user'], $cfg['pass'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'", // même rigueur sous WAMP et en ligne
            ]
        );
    } catch (PDOException $e) {
        http_response_code(503);
        exit('<p style="font-family:sans-serif;padding:40px">Base de données indisponible. Vérifiez que WampServer (MySQL) est lancé et que la base <b>gpe_data</b> existe.</p>');
    }
    migrate($pdo);
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function one(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r ?: null;
}
function all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}
function val(string $sql, array $params = [])
{
    return q($sql, $params)->fetchColumn();
}

/* ---------- Sortie et requêtes ---------- */
function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}
function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}
function input(string $k, $default = '')
{
    $v = $_POST[$k] ?? $_GET[$k] ?? $default;
    return is_string($v) ? trim($v) : $v;
}
function flash(?string $msg = null, string $type = 'ok')
{
    if ($msg !== null) {
        $_SESSION['flash'][] = [$type, $msg];
        return null;
    }
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}
function fdate(?string $d, bool $time = false): string
{
    if (!$d) return '—';
    $t = strtotime($d);
    return $t ? date($time ? 'd/m/Y H:i' : 'd/m/Y', $t) : e($d);
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}
function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(419);
        exit('Session expirée. Rechargez la page et recommencez.');
    }
}

/* ---------- Authentification ---------- */
function user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $id = $_SESSION['uid'] ?? null;
    $u = $id ? one('SELECT * FROM utilisateurs WHERE id = ? AND actif = 1', [$id]) : null;
    if ($id && !$u) unset($_SESSION['uid']);
    return $u;
}
function require_login(?array $roles = null): array
{
    $u = user();
    if (!$u) redirect(base_url() . 'connexion.html?retour=espace');
    if ($roles && !in_array($u['role'], $roles, true)) {
        http_response_code(403);
        redirect(ROLE_HOME[$u['role']] ?? 'index.php');
    }
    if (!empty($u['doit_changer_mdp']) && basename($_SERVER['SCRIPT_NAME']) !== 'profil.php') {
        flash('Choisissez un mot de passe personnel pour continuer.', 'err');
        redirect('profil.php');
    }
    return $u;
}
function login_user(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    q('UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = ?', [$u['id']]);
}
/** Limite les essais par adresse et par poste ; compté en base pour qu'effacer ses cookies ne suffise pas. */
function login_throttle(string $email): array
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return [[sha1(strtolower($email) . '|' . $ip), 5], [sha1('ip|' . $ip), 30]];
}
function attempt_login(string $email, string $pass): array
{
    $keys = login_throttle($email);
    q('DELETE FROM tentatives_connexion WHERE dernier < ?', [time() - 300]);
    foreach ($keys as [$k, $max]) {
        if ((int)val('SELECT nombre FROM tentatives_connexion WHERE cle = ?', [$k]) >= $max) return [false, 'Trop de tentatives. Réessayez dans quelques minutes.'];
    }
    $u = one('SELECT * FROM utilisateurs WHERE email = ?', [strtolower($email)]);
    if (!$u || !password_verify($pass, $u['mot_de_passe'])) {
        foreach ($keys as [$k]) q('INSERT INTO tentatives_connexion (cle, nombre, dernier) VALUES (?, 1, ?) ON DUPLICATE KEY UPDATE nombre = nombre + 1, dernier = VALUES(dernier)', [$k, time()]);
        return [false, 'Adresse électronique ou mot de passe incorrect.'];
    }
    if (!(int)$u['actif']) return [false, 'Ce compte est désactivé. Contactez le secrétariat du GPE.'];
    q('DELETE FROM tentatives_connexion WHERE cle = ?', [$keys[0][0]]);
    if (password_needs_rehash($u['mot_de_passe'], PASSWORD_DEFAULT)) {
        q('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
    }
    login_user($u);
    return [true, ROLE_HOME[$u['role']] ?? 'index.php'];
}
/** Page où revenir après la connexion (achat commencé avant de se connecter). */
function apres_connexion(string $defaut): string
{
    $r = (string)($_SESSION['retour'] ?? '');
    unset($_SESSION['retour']);
    return preg_match('~^(paiement\.php|commande\.php\?ref=GPE-\d{6}-[0-9A-F]{6})$~', $r) ? '../' . $r : $defaut;
}
function base_url(): string
{
    // Racine du site vue depuis /espace/
    return '../';
}
function password_ok(string $p): ?string
{
    if (mb_strlen($p) < 8) return 'Le mot de passe doit contenir au moins 8 caractères.';
    if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) return 'Le mot de passe doit contenir au moins une lettre et un chiffre.';
    return null;
}
function initials(array $u): string
{
    return mb_strtoupper(mb_substr($u['prenom'] ?? '', 0, 1) . mb_substr($u['nom'] ?? '', 0, 1));
}
function fullname(?array $u): string
{
    return $u ? trim(($u['prenom'] ?? '') . ' ' . ($u['nom'] ?? '') . ' ' . ($u['postnom'] ?? '')) : '—';
}

/* ---------- Données de référence ---------- */
function parcours_list(): array
{
    static $p = null;
    if ($p === null) {
        $p = [];
        foreach (all('SELECT numero, nom_court_fr FROM parcours ORDER BY numero') as $r) $p[(int)$r['numero']] = $r['nom_court_fr'];
    }
    return $p;
}
function admin_count(): int
{
    return (int)val("SELECT COUNT(*) FROM utilisateurs WHERE role = 'admin'");
}

/** Nom tel qu'il figure sur les documents officiels : NOM POSTNOM Prénom. */
function official_name(?array $u): string
{
    return $u ? trim(mb_strtoupper(trim(($u['nom'] ?? '') . ' ' . ($u['postnom'] ?? ''))) . ' ' . ($u['prenom'] ?? '')) : '—';
}

/* ---------- Paramètres, année académique, journal ---------- */
function param(string $k, string $default = ''): string
{
    static $p = null;
    if ($p === null) $p = array_column(all('SELECT cle, valeur FROM parametres'), 'valeur', 'cle');
    return (string)($p[$k] ?? $default);
}
function annee(): array
{
    static $a = null;
    if ($a === null) $a = one('SELECT * FROM annees ORDER BY courante DESC, libelle DESC LIMIT 1') ?? ['id' => 0, 'libelle' => '—'];
    return $a;
}
function log_action(string $action, string $detail = ''): void
{
    $u = user();
    q('INSERT INTO journal (auteur_id, auteur, action, detail) VALUES (?, ?, ?, ?)', [$u['id'] ?? null, $u ? fullname($u) : null, $action, mb_substr($detail, 0, 500)]);
}
function temp_password(): string
{
    $c = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ';
    $p = '';
    for ($i = 0; $i < 9; $i++) $p .= $c[random_int(0, strlen($c) - 1)];
    return $p . random_int(100, 999);
}
/** Donne un matricule à l'étudiant s'il n'en a pas, et le rattache à l'année en cours. */
function ensure_student(int $uid): void
{
    $u = one('SELECT * FROM utilisateurs WHERE id = ?', [$uid]);
    if (!$u || $u['role'] !== 'apprenant') return;
    $y = substr(annee()['libelle'], 0, 4);
    q('UPDATE utilisateurs SET matricule = COALESCE(matricule, ?), annee_id = COALESCE(annee_id, ?), niveau = COALESCE(niveau, ?) WHERE id = ?',
        ["GPE-{$y}-" . str_pad((string)$uid, 4, '0', STR_PAD_LEFT), annee()['id'] ?: null, 'M1', $uid]);
}
/** Envoi d'un courriel texte. Renvoie false si le serveur n'a pas de messagerie (cas de WAMP). */
function send_mail(string $to, string $subject, string $body): bool
{
    $from = param('email_expediteur');
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) return false;
    $headers = ['From' => '=?UTF-8?B?' . base64_encode('GPE Kinshasa') . "?= <{$from}>", 'Reply-To' => $from, 'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Transfer-Encoding' => 'base64'];
    return @mail($to, mb_encode_mimeheader(str_replace(["\r", "\n"], ' ', $subject), 'UTF-8', 'B'), chunk_split(base64_encode($body)), $headers);
}
/** Sortie CSV lisible par Excel (point-virgule, UTF-8). */
function csv_out(string $name, array $head, array $rows): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $name . '-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $head, ';', '"', '');
    foreach ($rows as $r) fputcsv($out, array_map(function ($v) {
        $v = (string)($v ?? '');
        return $v !== '' && !is_numeric(str_replace(',', '.', $v)) && strpbrk($v[0], "=+-@\t\r") !== false ? "'" . $v : $v; // injection de formule
    }, $r), ';', '"', '');
    exit;
}
/** Lecture d'un CSV envoyé (séparateur ; ou , ; UTF-8 ou Windows-1252). Renvoie les lignes indexées par en-tête. */
function csv_in(string $field): array
{
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2 * 1024 * 1024) return [];
    $txt = (string)file_get_contents($f['tmp_name']);
    if (!mb_check_encoding($txt, 'UTF-8')) $txt = mb_convert_encoding($txt, 'UTF-8', 'Windows-1252');
    $lines = preg_split('/\R/', trim(preg_replace('/^\xEF\xBB\xBF/', '', $txt)));
    $sep = substr_count($lines[0] ?? '', ';') >= substr_count($lines[0] ?? '', ',') ? ';' : ',';
    $norm = fn($h) => preg_replace('/[^a-z0-9]+/', '', strtolower(strtr(trim($h), ['é' => 'e', 'É' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'ô' => 'o'])));
    $head = array_map($norm, str_getcsv((string)array_shift($lines), $sep, '"', ''));
    $rows = [];
    foreach ($lines as $l) {
        if (trim($l) === '') continue;
        $c = str_getcsv($l, $sep, '"', '');
        $rows[] = array_combine($head, array_slice(array_pad(array_map(fn($v) => trim((string)$v), $c), count($head), ''), 0, count($head)));
    }
    return $rows;
}
