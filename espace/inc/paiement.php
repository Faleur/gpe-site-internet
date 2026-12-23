<?php
/**
 * Paiement en ligne.
 *
 * Aucune donnée de carte n'est saisie ni conservée ici : le client paie toujours sur la page du prestataire.
 * Le prestataire et le mode (test ou production) se choisissent dans Admin > Paramètres ;
 * les clés se placent dans espace/inc/paiement.local.php (voir paiement.local.exemple.php).
 *
 * CinetPay : d'après le SDK publié par CinetPay (github.com/cinetpay/cinetpay-php-sdk). Compte RDC = francs congolais.
 * MaxiCash : d'après la bibliothèque ngandu-dev/maxicash. À valider avec un compte marchand avant ouverture.
 * FreshPay : pas de documentation publique ; elle est remise avec le contrat. Le raccordement reste à écrire.
 */

const PRESTATAIRES = ['simulation' => 'Aucun pour l\'instant (espèces seulement)', 'cinetpay' => 'CinetPay', 'maxicash' => 'MaxiCash'];
const MOYENS = ['especes' => 'Espèces au GPE', 'carte' => 'Carte bancaire', 'mobile' => 'Mobile Money'];
const EN_LIGNE = ['carte', 'mobile'];
/** Moyens utilisables : les espèces toujours ; carte et Mobile Money dès qu'un prestataire a ses clés. */
function moyens_actifs(): array
{
    return pay_provider() !== 'simulation' && pay_missing(pay_provider()) === '' ? array_keys(MOYENS) : ['especes'];
}
/** En mode test, la boutique ne prend de commande que depuis cet ordinateur ou d'un administrateur. */
function shop_open(): bool
{
    return !pay_test() || is_local() || (user()['role'] ?? '') === 'admin';
}

function pay_provider(): string
{
    $p = param('paiement_prestataire', 'simulation');
    return isset(PRESTATAIRES[$p]) ? $p : 'simulation';
}
function pay_test(): bool
{
    return param('paiement_mode', 'test') !== 'production';
}
function pay_keys(string $p): array
{
    $f = __DIR__ . '/paiement.local.php';
    static $k = null;
    if ($k === null) $k = is_file($f) ? (array)require $f : [];
    return (array)($k[$p][pay_test() ? 'test' : 'production'] ?? []);
}
/** Ce qui manque pour encaisser avec ce prestataire ; chaîne vide si tout est prêt. */
function pay_missing(string $p): string
{
    if ($p === 'simulation') return '';
    $need = ['cinetpay' => ['api_key', 'api_password'], 'maxicash' => ['merchant_id', 'merchant_password']][$p];
    foreach ($need as $n) if (empty(pay_keys($p)[$n])) return 'les clés ' . PRESTATAIRES[$p] . ' ne sont pas encore renseignées sur le serveur';
    if ($p === 'cinetpay' && (float)param('taux_cdf') <= 0) return 'le taux USD / CDF n\'est pas renseigné';
    return '';
}
function is_local(): bool
{
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) && empty($_SERVER['HTTP_X_FORWARDED_FOR'])
        && preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$/', $_SERVER['HTTP_HOST'] ?? '');
}
/**
 * Peut-on lancer un paiement ? En mode test, seulement depuis l'ordinateur local ou avec un compte administrateur :
 * sur le site en ligne, personne ne doit pouvoir obtenir un cours avec un paiement fictif.
 */
function pay_open(): bool
{
    if (pay_missing(pay_provider()) !== '') return false;
    return !pay_test() || is_local() || (user()['role'] ?? '') === 'admin';
}
/** Adresse publique du site, sans barre finale. */
function site_url(): string
{
    if (!is_local()) return rtrim(param('url_site'), '/');
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    return 'http://' . $_SERVER['HTTP_HOST'] . preg_replace('~/(api|espace)$~', '', $dir);
}

/** Ouvre une tentative de paiement et renvoie l'adresse où envoyer le client. */
function pay_start(array $cmd, array $u): string
{
    $p = pay_provider();
    $n = (int)val('SELECT COUNT(*) FROM paiements WHERE commande_id = ?', [$cmd['id']]) + 1;
    $ref = $cmd['reference'] . '-' . $n;
    [$montant, $devise] = $p === 'cinetpay' ? [(int)ceil($cmd['total'] * (float)param('taux_cdf')), 'CDF'] : [$cmd['total'], 'USD'];
    q('INSERT INTO paiements (commande_id, ref_marchand, prestataire, test, montant, devise) VALUES (?, ?, ?, ?, ?, ?)', [$cmd['id'], $ref, $p, pay_test() ? 1 : 0, $montant, $devise]);
    $id = (int)db()->lastInsertId();
    $retour = site_url() . '/commande.php?ref=' . $cmd['reference'];
    $notif = site_url() . '/api/paiement.php?p=' . $p;

    if ($p === 'simulation') return 'paiement-test.php?t=' . rawurlencode($ref);

    $k = pay_keys($p);
    if ($p === 'cinetpay') {
        $r = cinetpay('POST', '/v1/payment', [
            'currency' => 'CDF', 'merchant_transaction_id' => $ref, 'amount' => $montant,
            'success_url' => $retour, 'failed_url' => $retour, 'notify_url' => $notif, 'lang' => 'fr',
            'designation' => 'Commande ' . $cmd['reference'], 'direct_pay' => false,
            'client_first_name' => $u['prenom'], 'client_last_name' => $u['nom'], 'client_email' => $u['email'],
        ]);
        q('UPDATE paiements SET transaction_id = ?, jeton = ?, statut = ? WHERE id = ?', [$r['transaction_id'] ?? null, $r['notify_token'] ?? null, mb_substr($r['status'] ?? 'erreur', 0, 30), $id]);
        $url = (string)($r['payment_url'] ?? '');
    } else {
        $jeton = bin2hex(random_bytes(16));
        $host = pay_test() ? 'webapi-test.maxicashapp.com' : 'webapi.maxicashapp.com';
        $r = http_json('POST', "https://{$host}/Integration/PayEntryWeb", [
            'PayType' => 'MaxiCash', 'Amount' => (int)round($cmd['total'] * 100), 'Currency' => 'maxiDollar', 'Language' => 'fr',
            'MerchantID' => $k['merchant_id'], 'MerchantPassword' => $k['merchant_password'], 'Email' => $u['email'], 'Reference' => $ref,
            'SuccessURL' => $retour . '&t=' . $jeton, 'FailureURL' => $retour, 'CancelURL' => $retour, 'NotifyURL' => $notif . '&t=' . $jeton,
        ]);
        $log = (string)($r['LogID'] ?? '');
        q('UPDATE paiements SET transaction_id = ?, jeton = ? WHERE id = ?', [$log ?: null, $jeton, $id]);
        $url = $log === '' ? '' : 'https://' . (pay_test() ? 'api-testbed' : 'api') . '.maxicashapp.com/payentryweb?logid=' . rawurlencode($log);
    }
    if (!preg_match('~^https://~', $url)) {
        q("UPDATE paiements SET statut = 'erreur', detail = ? WHERE id = ?", [mb_substr((string)($r['message'] ?? $r['ResponseError'] ?? 'réponse inattendue'), 0, 255), $id]);
        throw new RuntimeException('Le prestataire de paiement ne répond pas comme prévu.');
    }
    return $url;
}

/** Interroge le prestataire ; jamais de confirmation sur la seule foi d'une adresse de retour. */
function pay_refresh(array $pai): void
{
    if ($pai['prestataire'] !== 'cinetpay' || in_array($pai['statut'], ['SUCCESS', 'FAILED'], true)) return;
    $r = cinetpay('GET', '/v1/payment/' . rawurlencode($pai['ref_marchand']));
    if (($r['merchant_transaction_id'] ?? '') !== $pai['ref_marchand']) return;
    $s = mb_substr((string)($r['status'] ?? ''), 0, 30);
    q('UPDATE paiements SET statut = ? WHERE id = ?', [$s, $pai['id']]);
    if ($s === 'SUCCESS') commande_payee((int)$pai['commande_id']);
    elseif (in_array($s, ['FAILED', 'INSUFFICIENT_BALANCE', 'EXPIRED'], true)) q("UPDATE commandes SET statut = 'Échouée' WHERE id = ? AND statut = 'En attente'", [$pai['commande_id']]);
}
/** MaxiCash ne signe pas ses retours : la commande attend la vérification d'un administrateur. */
function pay_claim(array $pai, string $jeton): bool
{
    if ($pai['prestataire'] !== 'maxicash' || !$pai['jeton'] || !hash_equals($pai['jeton'], $jeton)) return false;
    q("UPDATE paiements SET statut = 'annoncé' WHERE id = ?", [$pai['id']]);
    q("UPDATE commandes SET statut = 'À vérifier' WHERE id = ? AND statut IN ('En attente', 'Échouée')", [$pai['commande_id']]);
    return true;
}

/* ---------- Appels HTTP ---------- */
function cinetpay(string $method, string $path, ?array $body = null): array
{
    static $token = null;
    $base = pay_test() ? 'https://api.cinetpay.net' : 'https://api.cinetpay.co';
    if ($token === null) {
        $k = pay_keys('cinetpay');
        $r = http_json('POST', $base . '/v1/oauth/login', ['api_key' => $k['api_key'] ?? '', 'api_password' => $k['api_password'] ?? '']);
        $token = (string)($r['access_token'] ?? $r['data']['token'] ?? '');
        if ($token === '') throw new RuntimeException('Connexion au prestataire de paiement refusée.');
    }
    return http_json($method, $base . $path, $body, $token);
}
function http_json(string $method, string $url, ?array $body = null, string $token = ''): array
{
    $h = ['Accept: application/json', 'User-Agent: GPE-Boutique/1.0'];
    if ($body !== null) $h[] = 'Content-Type: application/json';
    if ($token !== '') $h[] = 'Authorization: Bearer ' . $token;
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 20]);
    if ($body !== null) curl_setopt($c, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $txt = curl_exec($c);
    $err = curl_error($c);
    curl_close($c);
    if ($txt === false) { error_log('[GPE paiement] ' . $err); throw new RuntimeException('Le prestataire de paiement est injoignable.'); }
    $d = json_decode((string)$txt, true);
    return is_array($d) ? $d : [];
}
