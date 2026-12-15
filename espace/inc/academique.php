<?php
/**
 * Cotes, sessions, jurys et délibérations.
 * Règles reprises de la grille de délibération de la Faculté (projet « universite_cotations ») :
 *  - note de l'UE = moyenne des cours pondérée par les crédits ;
 *  - UE validée (tous ses crédits) si sa moyenne >= 10, sans ND et sans cours sous le seuil de rachat (8/20) ;
 *  - sinon seuls les cours >= 10 sont capitalisés ;
 *  - une note absente (ND) compte pour 0 ;
 *  - semestre validé (V) quand tous les crédits sont capitalisés.
 */
const SEMESTRES = ['S1' => 'Semestre 1', 'S2' => 'Semestre 2', 'S3' => 'Semestre 3', 'S4' => 'Semestre 4'];
const TYPES_SESSION = ['ordinaire' => 'Session ordinaire', 'rattrapage' => 'Session de rattrapage'];
const STATUTS_SESSION = ['planifiee' => 'Planifiée', 'ouverte' => 'Ouverte', 'cloturee' => 'Clôturée'];

/** @param array $ecs lignes : code, titre, credits, note (null = ND), ue (clé), ue_code, ue_titre */
function bulletin_calc(array $ecs, float $seuil): array
{
    $ues = [];
    foreach ($ecs as $ec) $ues[$ec['ue']][] = $ec;
    $out = ['ues' => [], 'pondere' => 0.0, 'credits' => 0, 'credits_total' => 0];
    foreach ($ues as $list) {
        $cr = array_sum(array_column($list, 'credits'));
        $pond = 0.0; $compensable = true; $acquis = 0;
        foreach ($list as $ec) {
            $pond += (float)$ec['note'] * $ec['credits'];
            if ($ec['note'] === null || $ec['note'] < $seuil) $compensable = false;
            if ($ec['note'] !== null && $ec['note'] >= 10) $acquis += $ec['credits'];
        }
        $moy = $cr ? round($pond / $cr, 4) : 0.0;
        $valide = $cr > 0 && ($acquis === $cr || ($compensable && $moy >= 10));
        foreach ($list as &$ec) $ec['acquis'] = $valide || ($ec['note'] !== null && $ec['note'] >= 10);
        unset($ec);
        $out['ues'][] = ['code' => $list[0]['ue_code'], 'titre' => $list[0]['ue_titre'], 'ecs' => $list, 'credits' => $cr, 'moyenne' => round($moy, 2),
            'pondere' => round($pond, 2), 'acquis' => $valide ? $cr : $acquis, 'decision' => $valide ? 'V' : 'NV'];
        $out['pondere'] += $pond;
        $out['credits'] += $valide ? $cr : $acquis;
        $out['credits_total'] += $cr;
    }
    $t = $out['credits_total'];
    $out['moyenne'] = $t ? round($out['pondere'] / $t, 2) : 0.0;
    $out['pourcentage'] = $t ? round($out['pondere'] / ($t * 20) * 100, 1) : 0.0;
    $out['pondere'] = round($out['pondere'], 2);
    $out['decision'] = $t > 0 && $out['credits'] === $t ? 'V' : 'NV';
    return $out;
}

/** Cote finale /20. Toute composante prévue mais absente donne ND (null). */
function cote_total(array $f, $tp, $td, $ex): ?float
{
    $s = 0.0; $w = 0;
    foreach ([[$f['poids_tp'], $tp], [$f['poids_td'], $td], [$f['poids_examen'], $ex]] as [$p, $n]) {
        if ((int)$p === 0) continue;
        if ($n === null || $n === '') return null;
        $s += (float)$n * $p; $w += $p;
    }
    return $w ? round($s / $w, 2) : null;
}

function session_row(int $id): ?array
{
    return one('SELECT s.*, a.libelle annee, a.courante FROM sessions_examen s JOIN annees a ON a.id = s.annee_id WHERE s.id = ?', [$id]);
}
function session_label(array $s): string
{
    return SEMESTRES[$s['semestre']] . ' · ' . TYPES_SESSION[$s['type']] . ' · ' . $s['annee'];
}
function session_ordinaire(array $s): ?array
{
    return $s['type'] === 'ordinaire' ? $s : one("SELECT s.*, a.libelle annee FROM sessions_examen s JOIN annees a ON a.id = s.annee_id WHERE s.annee_id = ? AND s.semestre = ? AND s.type = 'ordinaire'", [$s['annee_id'], $s['semestre']]);
}

/** Cours concernés par une session : ceux du semestre qui ont des inscrits cette année-là. En rattrapage, seulement ceux qui ont des étudiants à repasser. */
function session_courses(array $s, ?int $profId = null): array
{
    $rows = all("SELECT c.*, u.prenom, u.nom, f.id feuille_id, f.statut feuille_statut, f.soumise_le,
            (SELECT COUNT(*) FROM inscriptions i WHERE i.cours_id = c.id AND i.annee_id = ?) inscrits,
            (SELECT COUNT(*) FROM cotes k WHERE k.feuille_id = f.id AND k.total IS NOT NULL) saisies
        FROM cours c LEFT JOIN utilisateurs u ON u.id = c.formateur_id
        LEFT JOIN feuilles_cotes f ON f.cours_id = c.id AND f.session_id = ?
        WHERE c.semestre = ?" . ($profId ? ' AND c.formateur_id = ' . $profId : '') . "
        AND EXISTS (SELECT 1 FROM inscriptions i WHERE i.cours_id = c.id AND i.annee_id = ?) ORDER BY c.code", [$s['annee_id'], $s['id'], $s['semestre'], $s['annee_id']]);
    if ($s['type'] !== 'rattrapage') return $rows;
    foreach ($rows as &$r) $r['inscrits'] = count(sheet_students($s, (int)$r['id']));
    unset($r);
    return array_values(array_filter($rows, fn($r) => $r['inscrits'] > 0));
}

/** Cours d'un étudiant pour la session, avec la meilleure note entre session ordinaire et rattrapage. */
function student_ecs(int $uid, array $s): array
{
    $ord = session_ordinaire($s);
    $rows = all("SELECT c.id, c.code, c.titre, c.credits, c.ue_id, ue.code ue_code, ue.intitule ue_titre, ko.total note_ord, kr.total note_rat
        FROM inscriptions i JOIN cours c ON c.id = i.cours_id LEFT JOIN ues ue ON ue.id = c.ue_id
        LEFT JOIN feuilles_cotes fo ON fo.cours_id = c.id AND fo.session_id = ?
        LEFT JOIN cotes ko ON ko.feuille_id = fo.id AND ko.etudiant_id = i.apprenant_id
        LEFT JOIN feuilles_cotes fr ON fr.cours_id = c.id AND fr.session_id = ?
        LEFT JOIN cotes kr ON kr.feuille_id = fr.id AND kr.etudiant_id = i.apprenant_id
        WHERE i.apprenant_id = ? AND i.annee_id = ? AND c.semestre = ? ORDER BY ue.ordre IS NULL, ue.ordre, ue.code, c.code",
        [$ord['id'] ?? 0, $s['type'] === 'rattrapage' ? $s['id'] : 0, $uid, $s['annee_id'], $s['semestre']]);
    return array_map(function ($r) {
        $n = array_filter([$r['note_ord'], $r['note_rat']], fn($v) => $v !== null);
        return ['id' => (int)$r['id'], 'code' => $r['code'], 'titre' => $r['titre'], 'credits' => (int)$r['credits'], 'note' => $n ? max(array_map('floatval', $n)) : null,
            'ue' => $r['ue_id'] ? 'u' . $r['ue_id'] : 'c' . $r['id'], 'ue_code' => $r['ue_code'] ?? $r['code'], 'ue_titre' => $r['ue_titre'] ?? $r['titre']];
    }, $rows);
}

function seuil(): float
{
    return (float)param('seuil_rachat', '8');
}

/** Étudiants d'un cours pour la session ; en rattrapage, seulement ceux qui n'ont pas capitalisé le cours. */
function sheet_students(array $s, int $coursId): array
{
    $list = all('SELECT u.id, u.nom, u.postnom, u.prenom, u.matricule, u.email, u.parcours_numero FROM inscriptions i JOIN utilisateurs u ON u.id = i.apprenant_id
        WHERE i.cours_id = ? AND i.annee_id = ? ORDER BY u.nom, u.postnom, u.prenom', [$coursId, $s['annee_id']]);
    if ($s['type'] !== 'rattrapage') return $list;
    $ord = session_ordinaire($s);
    if (!$ord) return $list;
    return array_values(array_filter($list, function ($u) use ($ord, $coursId) {
        foreach (bulletin_calc(student_ecs((int)$u['id'], $ord), seuil())['ues'] as $ue)
            foreach ($ue['ecs'] as $ec) if ($ec['id'] === $coursId) return !$ec['acquis'];
        return true;
    }));
}

/* ---------- Feuilles de cotes ---------- */
function sheet_open(int $sessionId, int $coursId): array
{
    $f = one('SELECT * FROM feuilles_cotes WHERE session_id = ? AND cours_id = ?', [$sessionId, $coursId]);
    if ($f) return $f;
    $s = session_row($sessionId);
    $p = $s['type'] === 'rattrapage' ? [0, 0, 100] : [(int)param('poids_tp', '25'), (int)param('poids_td', '25'), (int)param('poids_examen', '50')];
    q('INSERT IGNORE INTO feuilles_cotes (session_id, cours_id, poids_tp, poids_td, poids_examen) VALUES (?, ?, ?, ?, ?)', array_merge([$sessionId, $coursId], $p));
    return one('SELECT * FROM feuilles_cotes WHERE session_id = ? AND cours_id = ?', [$sessionId, $coursId]);
}
function sheet_row(int $id): ?array
{
    return one('SELECT f.*, c.code, c.titre, c.credits, c.formateur_id, u.prenom, u.nom FROM feuilles_cotes f JOIN cours c ON c.id = f.cours_id LEFT JOIN utilisateurs u ON u.id = c.formateur_id WHERE f.id = ?', [$id]);
}
/** Une feuille se modifie tant qu'elle est en brouillon et que la session est ouverte. */
function sheet_editable(array $f, array $s): bool
{
    return $f['statut'] === 'brouillon' && $s['statut'] === 'ouverte';
}
function parse_note($raw)
{
    $raw = trim(str_replace(',', '.', (string)$raw));
    if ($raw === '' || strtoupper($raw) === 'ND') return null;
    return is_numeric($raw) && $raw >= 0 && $raw <= 20 ? round((float)$raw, 2) : false;
}
/** @param array $notes [etudiant_id => ['tp' => , 'td' => , 'examen' => ]] ; renvoie [enregistrées, refusées] */
function sheet_save(array $f, array $s, array $notes): array
{
    $ok = 0; $bad = 0;
    $allowed = array_map('intval', array_column(sheet_students($s, (int)$f['cours_id']), 'id'));
    db()->beginTransaction();
    foreach ($notes as $uid => $n) {
        if (!in_array((int)$uid, $allowed, true) || !is_array($n)) { $bad++; continue; }
        $v = [];
        foreach (['tp', 'td', 'examen'] as $k) $v[$k] = (int)$f['poids_' . $k] > 0 ? parse_note($n[$k] ?? '') : null;
        if (in_array(false, $v, true)) { $bad++; continue; }
        q('INSERT INTO cotes (feuille_id, etudiant_id, tp, td, examen, total) VALUES (?, ?, ?, ?, ?, ?)
           ON DUPLICATE KEY UPDATE tp = VALUES(tp), td = VALUES(td), examen = VALUES(examen), total = VALUES(total)',
            [$f['id'], (int)$uid, $v['tp'], $v['td'], $v['examen'], cote_total($f, $v['tp'], $v['td'], $v['examen'])]);
        $ok++;
    }
    q('UPDATE feuilles_cotes SET updated_at = NOW() WHERE id = ?', [$f['id']]);
    db()->commit();
    return [$ok, $bad];
}
function sheet_recompute(array $f): void
{
    foreach (all('SELECT * FROM cotes WHERE feuille_id = ?', [$f['id']]) as $k)
        q('UPDATE cotes SET total = ? WHERE id = ?', [cote_total($f, $k['tp'], $k['td'], $k['examen']), $k['id']]);
}

/* ---------- Jurys ---------- */
function jury_row(int $id): ?array
{
    return one("SELECT j.*, CONCAT_WS(' ', p.grade, p.prenom, p.nom) president, CONCAT_WS(' ', s.grade, s.prenom, s.nom) secretaire, CONCAT_WS(' ', m.grade, m.prenom, m.nom) membre
        FROM jurys j LEFT JOIN utilisateurs p ON p.id = j.president_id LEFT JOIN utilisateurs s ON s.id = j.secretaire_id LEFT JOIN utilisateurs m ON m.id = j.membre_id WHERE j.id = ?", [$id]);
}
function jury_label(array $j): string
{
    return (int)$j['parcours_numero'] ? 'P' . (int)$j['parcours_numero'] . ' · ' . (parcours_list()[(int)$j['parcours_numero']] ?? '') : 'Tous les parcours';
}
/** Le jury couvre-t-il cet étudiant ? Un jury de parcours passe avant le jury général. */
function jury_students(array $j, array $s): array
{
    $sql = 'SELECT DISTINCT u.id, u.nom, u.postnom, u.prenom, u.matricule, u.parcours_numero, u.niveau FROM inscriptions i JOIN cours c ON c.id = i.cours_id JOIN utilisateurs u ON u.id = i.apprenant_id
        WHERE i.annee_id = ? AND c.semestre = ?';
    $args = [$s['annee_id'], $s['semestre']];
    if ((int)$j['parcours_numero']) { $sql .= ' AND u.parcours_numero = ?'; $args[] = $j['parcours_numero']; }
    else { $sql .= ' AND COALESCE(u.parcours_numero, 0) NOT IN (SELECT parcours_numero FROM jurys WHERE session_id = ? AND parcours_numero > 0)'; $args[] = $s['id']; }
    return all($sql . ' ORDER BY u.nom, u.postnom, u.prenom', $args);
}
/** Résultats du jury : figés s'il est clos, calculés en direct sinon. */
function jury_results(array $j, array $s): array
{
    if ($j['statut'] === 'clos') {
        return array_map(fn($d) => json_decode($d['detail'], true) + ['deliberation_id' => (int)$d['id']],
            all('SELECT d.* FROM deliberations d JOIN utilisateurs u ON u.id = d.etudiant_id WHERE d.jury_id = ? ORDER BY u.nom, u.postnom, u.prenom', [$j['id']]));
    }
    return array_map(fn($u) => ['etudiant' => ['id' => (int)$u['id'], 'nom' => official_name($u), 'matricule' => $u['matricule'], 'niveau' => $u['niveau'], 'parcours' => $u['parcours_numero']]]
        + bulletin_calc(student_ecs((int)$u['id'], $s), seuil()), jury_students($j, $s));
}
/** Cours du jury dont la feuille n'est pas encore soumise. En rattrapage, un cours sans étudiant concerné est ignoré. */
function jury_missing(array $j, array $s): array
{
    $ids = array_column(jury_students($j, $s), 'id');
    if (!$ids) return [];
    $in = implode(',', array_map('intval', $ids));
    $rows = all("SELECT DISTINCT c.id, c.code, c.titre FROM inscriptions i JOIN cours c ON c.id = i.cours_id LEFT JOIN feuilles_cotes f ON f.cours_id = c.id AND f.session_id = ?
        WHERE i.apprenant_id IN ({$in}) AND i.annee_id = ? AND c.semestre = ? AND COALESCE(f.statut, '') <> 'soumise' ORDER BY c.code", [$s['id'], $s['annee_id'], $s['semestre']]);
    return $s['type'] === 'rattrapage' ? array_values(array_filter($rows, fn($c) => sheet_students($s, (int)$c['id']))) : $rows;
}
function jury_close(array $j, array $s): void
{
    db()->beginTransaction();
    $res = jury_results($j, $s);
    foreach ($res as $r) {
        $r += ['session' => session_label($s), 'annee' => $s['annee'], 'semestre' => $s['semestre'], 'type' => $s['type'],
            'jury' => ['president' => $j['president'], 'secretaire' => $j['secretaire'], 'membre' => $j['membre']]];
        q('INSERT INTO deliberations (jury_id, etudiant_id, moyenne, pourcentage, credits, credits_total, decision, detail) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$j['id'], $r['etudiant']['id'], $r['moyenne'], $r['pourcentage'], $r['credits'], $r['credits_total'], $r['decision'], json_encode($r, JSON_UNESCAPED_UNICODE)]);
    }
    q("UPDATE jurys SET statut = 'clos', clos_le = NOW() WHERE id = ?", [$j['id']]);
    db()->commit();
}
/** Une feuille dont des notes figurent dans une délibération close ne peut plus être rouverte. */
function sheet_sealed(array $f): bool
{
    return (bool)val("SELECT COUNT(*) FROM deliberations d JOIN jurys j ON j.id = d.jury_id JOIN cotes k ON k.etudiant_id = d.etudiant_id
        JOIN sessions_examen sj ON sj.id = j.session_id JOIN sessions_examen sf ON sf.annee_id = sj.annee_id AND sf.semestre = sj.semestre
        WHERE k.feuille_id = ? AND sf.id = ? AND (sj.id = sf.id OR sf.type = 'ordinaire')", [$f['id'], $f['session_id']]);
}
/** Membre du jury ou administration. */
function jury_member(array $j, array $u): bool
{
    return $u['role'] === 'admin' || ($u['role'] === 'formateur' && in_array((int)$u['id'], [(int)$j['president_id'], (int)$j['secretaire_id'], (int)$j['membre_id']], true));
}
function profs_options(): array
{
    $o = ['' => '— Non désigné —'];
    foreach (all("SELECT id, prenom, nom, grade FROM utilisateurs WHERE role = 'formateur' AND actif = 1 ORDER BY nom") as $p) $o[$p['id']] = trim($p['grade'] . ' ' . fullname($p));
    return $o;
}
