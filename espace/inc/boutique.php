<?php
/** Cours en ligne payants : catalogue, panier, commandes, accès. Les prix viennent toujours de la base. */

require_once __DIR__ . '/paiement.php';

const NIVEAUX_COURS = ['Débutant', 'Intermédiaire', 'Avancé'];

/* ---------- Catalogue ---------- */
const SQL_COURS = "SELECT c.*, TRIM(CONCAT(COALESCE(f.grade, ''), ' ', COALESCE(f.prenom, ''), ' ', COALESCE(f.nom, ''))) prof, f.specialite prof_specialite, f.grade prof_grade,
    (SELECT ROUND(AVG(note), 1) FROM avis_cours a WHERE a.cours_id = c.id AND a.statut = 'Publié') moyenne,
    (SELECT COUNT(*) FROM avis_cours a WHERE a.cours_id = c.id AND a.statut = 'Publié') nb_avis,
    (SELECT COUNT(DISTINCT m.utilisateur_id) FROM commande_lignes l JOIN commandes m ON m.id = l.commande_id WHERE l.cours_id = c.id AND m.statut = 'Payée' AND m.test = 0) inscrits
    FROM cours_ligne c LEFT JOIN utilisateurs f ON f.id = c.formateur_id";

function catalogue(array $f = [], int $limit = 0): array
{
    $w = ['c.publiee = 1'];
    $a = [];
    if (($f['q'] ?? '') !== '') {
        $w[] = '(c.titre LIKE ? OR c.resume LIKE ? OR c.mots_cles LIKE ? OR c.categorie LIKE ?)';
        $like = '%' . addcslashes($f['q'], '%_\\') . '%';
        array_push($a, $like, $like, $like, $like);
    }
    if (($f['categorie'] ?? '') !== '') { $w[] = 'c.categorie = ?'; $a[] = $f['categorie']; }
    if (in_array($f['niveau'] ?? '', NIVEAUX_COURS, true)) { $w[] = 'c.niveau = ?'; $a[] = $f['niveau']; }
    $prix = ['gratuit' => 'c.prix = 0', '100' => 'c.prix > 0 AND c.prix <= 100', '150' => 'c.prix > 100 AND c.prix <= 150', 'plus' => 'c.prix > 150'][$f['prix'] ?? ''] ?? null;
    if ($prix) $w[] = "({$prix})";
    $tri = ['recents' => 'c.created_at DESC, c.id DESC', 'prix-asc' => 'c.prix IS NULL, c.prix, c.titre', 'prix-desc' => 'c.prix DESC, c.titre', 'titre' => 'c.titre'][$f['tri'] ?? ''] ?? 'inscrits DESC, c.id';
    return all(SQL_COURS . ' WHERE ' . implode(' AND ', $w) . " ORDER BY {$tri}" . ($limit ? " LIMIT {$limit}" : ''), $a);
}
function cours_par_slug(string $slug): ?array
{
    return one(SQL_COURS . ' WHERE c.slug = ? AND c.publiee = 1', [$slug]);
}
/** Un cours est achetable s'il a un prix, et un prix confirmé dès que les vrais paiements sont ouverts. */
function achetable(array $c): bool
{
    return $c['prix'] !== null && (pay_test() || !(int)$c['prix_exemple']);
}
function prix($v): string
{
    if ($v === null || $v === '') return 'Prix sur demande';
    if ((float)$v == 0.0) return 'Gratuit';
    return number_format((float)$v, fmod((float)$v, 1) ? 2 : 0, ',', ' ') . ' USD';
}
function prix_cours(array $c): string
{
    return achetable($c) ? prix($c['prix']) : 'Prix sur demande';
}
function prof_cours(array $c): string
{
    return trim((string)$c['prof']) ?: 'Équipe pédagogique du GPE';
}
function image_cours(array $c, string $base = ''): string
{
    $i = (string)$c['image'];
    if (preg_match('~^https://~', $i)) return $i;
    return $base . (preg_match('~^assets/[\w/.-]+$~', $i) && strpos($i, '..') === false ? $i : 'assets/img/freepik/certificats.jpg');
}
function lignes(?string $t): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$t))));
}

/* ---------- Panier (en session) ---------- */
function panier_ids(): array
{
    return array_values(array_unique(array_map('intval', $_SESSION['panier'] ?? [])));
}
function panier_set(array $ids): void
{
    $_SESSION['panier'] = array_values(array_unique(array_map('intval', $ids)));
    // Compteur lu par les pages HTML du site ; ne contient qu'un nombre
    setcookie('gpe_panier', (string)count($_SESSION['panier']), ['expires' => time() + 7 * 86400, 'path' => '/', 'samesite' => 'Lax']);
}
/** Contenu réel du panier : un cours retiré de la vente ou déjà acheté en sort. */
function panier(): array
{
    $ids = panier_ids();
    if (!$ids) return [];
    $rows = all(SQL_COURS . ' WHERE c.publiee = 1 AND c.id IN (' . implode(',', $ids) . ') ORDER BY c.titre');
    $rows = array_values(array_filter($rows, fn($c) => achetable($c) && !a_acces((int)$c['id'])));
    if (count($rows) !== count($ids) && !headers_sent()) panier_set(array_column($rows, 'id'));
    return $rows;
}
function total(array $cours): float
{
    return round(array_sum(array_map(fn($c) => (float)$c['prix'], $cours)), 2);
}

/* ---------- Accès ---------- */
/** Les achats d'essai n'ouvrent plus rien une fois les vrais paiements activés. */
function sql_acces(): string
{
    return "m.statut = 'Payée'" . (pay_test() ? '' : ' AND m.test = 0');
}
function a_acces(int $coursId): bool
{
    $u = user();
    return $u && (bool)val('SELECT 1 FROM commande_lignes l JOIN commandes m ON m.id = l.commande_id WHERE l.cours_id = ? AND m.utilisateur_id = ? AND ' . sql_acces() . ' LIMIT 1', [$coursId, $u['id']]);
}
function mes_cours_ligne(int $uid): array
{
    return all(SQL_COURS . ' WHERE c.id IN (SELECT l.cours_id FROM commande_lignes l JOIN commandes m ON m.id = l.commande_id WHERE m.utilisateur_id = ? AND ' . sql_acces() . ') ORDER BY c.titre', [$uid]);
}
/** [leçons vues, leçons au total] */
function progression(int $coursId, int $uid): array
{
    return [(int)val('SELECT COUNT(*) FROM lecons_vues v JOIN lecons l ON l.id = v.lecon_id WHERE l.cours_id = ? AND v.utilisateur_id = ?', [$coursId, $uid]),
        (int)val('SELECT COUNT(*) FROM lecons WHERE cours_id = ?', [$coursId])];
}

/* ---------- Commandes ---------- */
function creer_commande(array $u, array $cours, string $moyen): array
{
    $ids = array_map('intval', array_column($cours, 'id'));
    sort($ids);
    $total = total($cours);
    $test = pay_test() ? 1 : 0;
    // Un second clic sur « Payer » reprend la même commande au lieu d'en créer une autre
    $old = one("SELECT m.*, GROUP_CONCAT(l.cours_id ORDER BY l.cours_id) ids FROM commandes m JOIN commande_lignes l ON l.commande_id = m.id
        WHERE m.utilisateur_id = ? AND m.statut IN ('En attente', 'Échouée') AND m.test = ? AND m.created_at > NOW() - INTERVAL 1 DAY GROUP BY m.id ORDER BY m.id DESC LIMIT 1", [$u['id'], $test]);
    if ($old && $old['ids'] === implode(',', $ids) && abs((float)$old['total'] - $total) < 0.005) {
        q("UPDATE commandes SET moyen = ?, statut = 'En attente' WHERE id = ?", [$moyen, $old['id']]);
        return commande((int)$old['id']);
    }
    db()->beginTransaction();
    $ref = 'GPE-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    q('INSERT INTO commandes (reference, utilisateur_id, client, email, total, moyen, test) VALUES (?, ?, ?, ?, ?, ?, ?)', [$ref, $u['id'], fullname($u), $u['email'], $total, $moyen, $test]);
    $id = (int)db()->lastInsertId();
    foreach ($cours as $c) q('INSERT INTO commande_lignes (commande_id, cours_id, titre, prix) VALUES (?, ?, ?, ?)', [$id, $c['id'], $c['titre'], $c['prix']]);
    db()->commit();
    return commande($id);
}
function commande(int $id): array
{
    return one('SELECT * FROM commandes WHERE id = ?', [$id]);
}
function ma_commande(string $ref): ?array
{
    $u = user();
    return $u ? one('SELECT * FROM commandes WHERE reference = ? AND utilisateur_id = ?', [$ref, $u['id']]) : null;
}
function lignes_commande(int $id): array
{
    return all('SELECT l.*, c.slug, c.image FROM commande_lignes l JOIN cours_ligne c ON c.id = l.cours_id WHERE l.commande_id = ? ORDER BY l.titre', [$id]);
}
/** Passe la commande à « Payée » une seule fois, même si le prestataire notifie plusieurs fois. */
function commande_payee(int $id): bool
{
    $st = q("UPDATE commandes SET statut = 'Payée', payee_le = NOW() WHERE id = ? AND statut IN ('En attente', 'À vérifier', 'Échouée', 'Annulée')", [$id]);
    if (!$st->rowCount()) return false;
    $m = commande($id);
    log_action('Commande payée' . ($m['test'] ? ' (essai)' : ''), $m['reference'] . ' · ' . prix($m['total']));
    if (!$m['test']) {
        send_mail($m['email'], 'Votre commande ' . $m['reference'], "Bonjour,\n\nVotre paiement de " . prix($m['total']) . " est confirmé (commande {$m['reference']}).\n\nVos cours :\n- "
            . implode("\n- ", array_column(lignes_commande($id), 'titre')) . "\n\nRetrouvez-les dans votre espace : " . rtrim(param('url_site'), '/') . "/espace/mes-cours.php\n\nGPE Kinshasa");
    }
    return true;
}

/* ---------- Petits éléments d'affichage ---------- */
function etoiles($note): string
{
    $s = '';
    for ($i = 1; $i <= 5; $i++) $s .= '<i class="' . ($note >= $i - .25 ? 'fa-solid fa-star' : ($note >= $i - .75 ? 'fa-solid fa-star-half-stroke' : 'fa-regular fa-star')) . '"></i>';
    return '<span class="stars" role="img" aria-label="' . e(str_replace('.', ',', (string)$note)) . ' sur 5">' . $s . '</span>';
}
function badge_commande(string $s): string
{
    return badge($s, ['Payée' => 'ok', 'En attente' => 'wait', 'À vérifier' => 'wait', 'Échouée' => 'ko'][$s] ?? 'mute');
}
/** Bloc « Cours en ligne » des tableaux de bord étudiant et candidat. */
function panneau_cours(): void
{
    $cours = catalogue([], 3);
    if (!$cours) return;
    echo '<section class="panel"><div class="panel-head"><h3>Cours en ligne</h3><a class="link" href="../catalogue.php">Voir tout le catalogue</a></div><div class="shop-mini">';
    foreach ($cours as $c)
        echo '<a href="../cours.php?c=' . e($c['slug']) . '"><img src="' . e(image_cours($c, '../')) . '" alt="" loading="lazy"><span><strong>' . e($c['titre']) . '</strong><small>' . e($c['duree']) . ' · ' . e(prix_cours($c)) . '</small></span></a>';
    echo '</div></section>';
}
