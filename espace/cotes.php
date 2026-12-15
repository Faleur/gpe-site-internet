<?php
/** Cotes : sessions et jurys (administration), saisie (professeurs), résultats publiés (étudiants). */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/pedago.php';
require __DIR__ . '/inc/academique.php';

$me = require_login(['admin', 'formateur', 'apprenant']);
$admin = $me['role'] === 'admin';
$p = input('p');
$a = input('a');

if ($me['role'] === 'apprenant') { my_results($me); exit; }
if (is_post()) { csrf_check(); handle_post($me, $admin, (string)$a); }

switch ($p) {
    case 'session': $admin ? session_page((int)input('id')) : redirect('cotes.php'); break;
    case 'feuille': sheet_page($me, $admin); break;
    case 'modele': sheet_template($me, $admin); break;
    case 'jury': jury_page($me, $admin, (int)input('id')); break;
    case 'jury-csv': jury_csv($me, $admin, (int)input('id')); break;
    default: $admin ? admin_home() : teacher_home($me);
}

/* ======================================================================
   Accès
   ====================================================================== */
/** Feuille demandée, réservée au professeur du cours et à l'administration. */
function load_sheet(array $me, bool $admin): array
{
    $s = session_row((int)input('session'));
    $c = one('SELECT * FROM cours WHERE id = ?', [(int)input('cours')]);
    if (!$s || !$c || $c['semestre'] !== $s['semestre'] || (!$admin && (int)$c['formateur_id'] !== (int)$me['id'])) {
        flash('Cette feuille de cotes n\'existe pas ou ne vous est pas attribuée.', 'err');
        redirect('cotes.php');
    }
    if ($s['statut'] === 'planifiee') { flash('Cette session n\'est pas encore ouverte.', 'err'); redirect($admin ? 'cotes.php?p=session&id=' . $s['id'] : 'cotes.php'); }
    return [$s, $c, sheet_row((int)sheet_open((int)$s['id'], (int)$c['id'])['id'])];
}
function load_jury(array $me, bool $admin, int $id): array
{
    $j = jury_row($id);
    if (!$j || !jury_member($j, $me)) {
        flash('Ce jury n\'existe pas ou vous n\'en êtes pas membre.', 'err');
        redirect('cotes.php');
    }
    return [$j, session_row((int)$j['session_id'])];
}

/* ======================================================================
   Actions
   ====================================================================== */
function handle_post(array $me, bool $admin, string $a): void
{
    if (in_array($a, ['cotes', 'poids', 'reprendre', 'importer', 'soumettre', 'rouvrir'], true)) {
        [$s, $c, $f] = load_sheet($me, $admin);
        $back = "cotes.php?p=feuille&session={$s['id']}&cours={$c['id']}";
        if ($a === 'rouvrir') {
            if (!$admin) redirect($back);
            if (sheet_sealed($f)) flash('Impossible : ces cotes figurent dans une délibération close.', 'err');
            elseif ($f['statut'] === 'soumise') {
                q("UPDATE feuilles_cotes SET statut = 'brouillon', soumise_le = NULL, soumise_par = NULL WHERE id = ?", [$f['id']]);
                log_action('Feuille de cotes rouverte', $c['code'] . ' · ' . session_label($s));
                flash('La feuille est rouverte : le professeur peut corriger puis soumettre à nouveau.');
            }
            redirect($back);
        }
        if (!sheet_editable($f, $s)) { flash('Cette feuille est verrouillée.', 'err'); redirect($back); }
        if ($a === 'poids') {
            $w = array_map(fn($k) => max(0, min(100, (int)input($k))), ['poids_tp', 'poids_td', 'poids_examen']);
            if ($s['type'] !== 'ordinaire') redirect($back);
            if (array_sum($w) !== 100) flash('Le total des pondérations doit être égal à 100 %.', 'err');
            else {
                q('UPDATE feuilles_cotes SET poids_tp = ?, poids_td = ?, poids_examen = ? WHERE id = ?', array_merge($w, [$f['id']]));
                sheet_recompute(sheet_row((int)$f['id']));
                flash('Pondération enregistrée, cotes recalculées.');
            }
        } elseif ($a === 'importer') {
            $rows = csv_in('fichier');
            if (!$rows) { flash('Fichier illisible. Utilisez le modèle CSV téléchargé depuis cette page.', 'err'); redirect($back); }
            $ids = [];
            foreach (sheet_students($s, (int)$c['id']) as $u) if ($u['matricule']) $ids[mb_strtoupper($u['matricule'])] = (int)$u['id'];
            $notes = []; $unknown = 0;
            foreach ($rows as $r) {
                $uid = $ids[mb_strtoupper($r['matricule'] ?? '')] ?? null;
                if (!$uid) { $unknown++; continue; }
                $notes[$uid] = ['tp' => $r['tp'] ?? '', 'td' => $r['td'] ?? '', 'examen' => $r['examen'] ?? ''];
            }
            [$ok, $bad] = sheet_save($f, $s, $notes);
            flash("{$ok} ligne(s) importée(s)." . ($bad ? " {$bad} refusée(s) : note hors de 0 à 20." : '') . ($unknown ? " {$unknown} matricule(s) inconnu(s) dans ce cours." : ''), $bad || $unknown ? 'err' : 'ok');
        } elseif ($a === 'reprendre') {
            $n = 0; $notes = [];
            $cur = array_column(all('SELECT * FROM cotes WHERE feuille_id = ?', [$f['id']]), null, 'etudiant_id');
            foreach (sheet_students($s, (int)$c['id']) as $u) {
                $k = $cur[$u['id']] ?? ['tp' => null, 'td' => null, 'examen' => null];
                $td = $k['td'] ?? student_average((int)$c['id'], (int)$u['id'], 'devoir');
                $ex = $k['examen'] ?? student_average((int)$c['id'], (int)$u['id'], 'examen');
                if ($td !== $k['td'] || $ex !== $k['examen']) $n++;
                $notes[$u['id']] = ['tp' => $k['tp'], 'td' => $td, 'examen' => $ex];
            }
            sheet_save($f, $s, $notes);
            flash($n ? "Notes du carnet reprises pour {$n} étudiant(s). Les cases déjà remplies n'ont pas été modifiées." : 'Rien à reprendre : aucune note de devoir ou d\'examen dans le carnet.', $n ? 'ok' : 'err');
        } else {
            [$ok, $bad] = sheet_save($f, $s, (array)($_POST['n'] ?? []));
            if ($bad) { flash("{$bad} ligne(s) refusée(s) : une note doit être comprise entre 0 et 20. Les autres lignes sont enregistrées.", 'err'); redirect($back); }
            if ($a === 'soumettre') {
                q("UPDATE feuilles_cotes SET statut = 'soumise', soumise_le = NOW(), soumise_par = ? WHERE id = ?", [$me['id'], $f['id']]);
                log_action('Cotes soumises', $c['code'] . ' · ' . session_label($s));
                flash('Cotes soumises au jury. La feuille est maintenant verrouillée.');
            } else flash("Brouillon enregistré ({$ok} étudiant(s)).");
        }
        redirect($back);
    }

    if ($a === 'jury-clore') {
        [$j, $s] = load_jury($me, $admin, (int)input('id'));
        $back = 'cotes.php?p=jury&id=' . $j['id'];
        if (!$admin && (int)$j['president_id'] !== (int)$me['id']) flash('Seul le président du jury ou l\'administration peut clore la délibération.', 'err');
        elseif ($j['statut'] === 'clos') flash('Ce jury est déjà clos.', 'err');
        elseif (!$j['president_id'] || !$j['secretaire_id']) flash('Désignez au moins le président et le secrétaire du jury avant la clôture.', 'err');
        elseif ($m = jury_missing($j, $s)) flash('Cotes non soumises pour : ' . implode(', ', array_column($m, 'code')) . '.', 'err');
        elseif (!jury_students($j, $s)) flash('Aucun étudiant à délibérer.', 'err');
        else {
            jury_close($j, $s);
            log_action('Jury clos', session_label($s) . ' · ' . jury_label($j));
            flash('Délibération close : les résultats sont figés. L\'administration peut maintenant les publier.');
        }
        redirect($back);
    }

    if (!$admin) redirect('cotes.php');

    if ($a === 'jury-enregistrer') {
        $sid = (int)input('session'); $jid = (int)input('id');
        $profs = profs_options();
        $ids = array_map(fn($k) => (int)input($k) && isset($profs[(int)input($k)]) ? (int)input($k) : null, ['president_id', 'secretaire_id', 'membre_id']);
        $set = array_filter($ids);
        if (count($set) !== count(array_unique($set))) { flash('Une même personne ne peut pas occuper deux fonctions dans le jury.', 'err'); redirect($jid ? "cotes.php?p=jury&id={$jid}" : "cotes.php?p=session&id={$sid}"); }
        if ($jid) {
            $j = jury_row($jid);
            if ($j && $j['statut'] === 'ouvert') { q('UPDATE jurys SET president_id = ?, secretaire_id = ?, membre_id = ? WHERE id = ?', array_merge($ids, [$jid])); flash('Composition du jury enregistrée.'); }
            redirect("cotes.php?p=jury&id={$jid}");
        }
        $par = (int)input('parcours_numero');
        if (!session_row($sid)) redirect('cotes.php');
        if (val('SELECT id FROM jurys WHERE session_id = ? AND parcours_numero = ?', [$sid, $par])) flash('Un jury existe déjà pour cette session et ce parcours.', 'err');
        else {
            q('INSERT INTO jurys (session_id, parcours_numero, president_id, secretaire_id, membre_id) VALUES (?, ?, ?, ?, ?)', array_merge([$sid, $par], $ids));
            log_action('Jury créé', session_label(session_row($sid)));
            flash('Jury créé.');
        }
        redirect("cotes.php?p=session&id={$sid}");
    }
    if ($a === 'jury-publier') {
        $j = jury_row((int)input('id'));
        if ($j && $j['statut'] === 'clos') {
            $pub = input('etat') === '1' ? 1 : 0;
            q('UPDATE jurys SET publie = ? WHERE id = ?', [$pub, $j['id']]);
            log_action($pub ? 'Résultats publiés' : 'Résultats dépubliés', session_label(session_row((int)$j['session_id'])) . ' · ' . jury_label($j));
            flash($pub ? 'Résultats publiés : chaque étudiant voit son bulletin dans son espace.' : 'Les résultats ne sont plus visibles par les étudiants.');
        }
        redirect('cotes.php?p=jury&id=' . (int)input('id'));
    }
    if ($a === 'session-statut') {
        $s = session_row((int)input('id'));
        if ($s && isset(STATUTS_SESSION[input('statut')])) {
            q('UPDATE sessions_examen SET statut = ? WHERE id = ?', [input('statut'), $s['id']]);
            log_action('Session : ' . STATUTS_SESSION[input('statut')], session_label($s));
            flash('Statut de la session : ' . STATUTS_SESSION[input('statut')] . '.');
        }
        redirect('cotes.php?p=session&id=' . (int)input('id'));
    }
    redirect('cotes.php');
}

/* ======================================================================
   Administration
   ====================================================================== */
function admin_home(): void
{
    $sessions = all('SELECT s.*, a.libelle annee, a.courante FROM sessions_examen s JOIN annees a ON a.id = s.annee_id ORDER BY a.libelle DESC, s.semestre, s.type');
    layout_start('Cotes et délibérations', 'cotes', 'Sessions d\'examen, feuilles de cotes et jurys du Master.', btn('admin.php?m=sessions_examen&a=new', 'Nouvelle session', 'fa-plus', 'btn btn-dark'));
    if (!$sessions) { echo '<section class="panel">' . empty_state('Aucune session. Créez la première session d\'examen pour ouvrir la saisie des cotes aux professeurs.', 'fa-calendar-days') . '</section>'; layout_end(); return; }
    echo '<div class="table-wrap"><table class="table"><thead><tr><th>Session</th><th>Année</th><th>Dates</th><th>Feuilles soumises</th><th>Jurys</th><th>Statut</th></tr></thead><tbody>';
    foreach ($sessions as $s) {
        $cs = session_courses($s);
        $done = count(array_filter($cs, fn($c) => $c['feuille_statut'] === 'soumise'));
        $j = one("SELECT COUNT(*) n, COALESCE(SUM(statut = 'clos'), 0) clos FROM jurys WHERE session_id = ?", [$s['id']]);
        echo '<tr data-href="cotes.php?p=session&id=' . (int)$s['id'] . '"><td data-label="Session"><a href="cotes.php?p=session&id=' . (int)$s['id'] . '"><strong>' . e(SEMESTRES[$s['semestre']]) . '</strong><br><small class="muted">' . e(TYPES_SESSION[$s['type']]) . '</small></a></td>'
            . '<td data-label="Année">' . e($s['annee']) . '</td><td data-label="Dates">' . ($s['date_debut'] ? fdate($s['date_debut']) . ' au ' . fdate($s['date_fin']) : '—') . '</td>'
            . '<td data-label="Feuilles soumises">' . $done . ' / ' . count($cs) . '</td><td data-label="Jurys">' . (int)$j['clos'] . ' clos sur ' . (int)$j['n'] . '</td><td data-label="Statut">' . badge(STATUTS_SESSION[$s['statut']]) . '</td></tr>';
    }
    echo '</tbody></table></div>';
    layout_end();
}

function session_page(int $id): void
{
    $s = session_row($id);
    if (!$s) { flash('Session introuvable.', 'err'); redirect('cotes.php'); }
    $cs = session_courses($s);
    $jurys = all('SELECT id, parcours_numero, statut, publie FROM jurys WHERE session_id = ? ORDER BY parcours_numero', [$id]);
    layout_start(SEMESTRES[$s['semestre']], 'cotes', e(TYPES_SESSION[$s['type']] . ' · ' . $s['annee']), btn('cotes.php', 'Sessions', 'fa-arrow-left', 'btn btn-line') . btn("admin.php?m=sessions_examen&a=edit&id={$id}", 'Modifier', 'fa-pen', 'btn btn-line'));
    ?>
    <div class="grid-2 wide-left">
      <section class="panel">
        <div class="panel-head"><h3>Feuilles de cotes</h3><?= $s['date_limite_cotes'] ? '<small class="muted">Remise avant le ' . fdate($s['date_limite_cotes']) . '</small>' : '' ?></div>
        <?php if (!$cs): echo empty_state('Aucun cours du ' . SEMESTRES[$s['semestre']] . ' n\'a d\'étudiants inscrits pour ' . $s['annee'] . '.', 'fa-book-open'); else: ?>
        <ul class="rows">
          <?php foreach ($cs as $c): $st = $c['feuille_statut'] === 'soumise' ? ['Soumise', 'ok'] : ($c['saisies'] ? ['En cours', 'info'] : ['Non commencée', 'mute']); ?>
            <li><a href="cotes.php?p=feuille&session=<?= $id ?>&cours=<?= (int)$c['id'] ?>"><span class="tag"><?= e($c['code']) ?></span><span class="grow"><strong><?= e($c['titre']) ?></strong><small><?= $c['nom'] ? e(fullname($c)) : 'Professeur à désigner' ?> · <?= (int)$c['saisies'] ?> cote(s) sur <?= (int)$c['inscrits'] ?> inscrit(s)</small></span><?= badge($st[0], $st[1]) ?></a></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </section>
      <div class="stack">
        <section class="panel">
          <form method="post" action="cotes.php?a=session-statut&id=<?= $id ?>"><?= csrf_field() ?>
            <h3>Statut de la session</h3>
            <div class="seg"><?php foreach (STATUTS_SESSION as $k => $l): ?><button name="statut" value="<?= $k ?>" class="<?= $s['statut'] === $k ? 'on' : '' ?>"><?= e($l) ?></button><?php endforeach; ?></div>
          </form>
          <p class="muted small" style="margin-top:12px">Les professeurs saisissent leurs cotes pendant que la session est ouverte.</p>
        </section>
        <section class="panel">
          <h3>Jurys</h3>
          <?php if ($jurys): ?><ul class="rows compact"><?php foreach ($jurys as $j): ?>
            <li><a href="cotes.php?p=jury&id=<?= (int)$j['id'] ?>"><span class="grow"><strong><?= e(jury_label($j)) ?></strong></span><?= badge($j['statut'] === 'clos' ? ($j['publie'] ? 'Publié' : 'Clos') : 'Ouvert', $j['statut'] === 'clos' ? 'ok' : 'info') ?></a></li>
          <?php endforeach; ?></ul><hr><?php endif; ?>
          <?php jury_form(['session_id' => $id]); ?>
        </section>
        <?php if (!$jurys && !val('SELECT COUNT(*) FROM feuilles_cotes WHERE session_id = ?', [$id])): ?><form method="post" action="admin.php?m=sessions_examen&a=delete&id=<?= $id ?>" data-confirm="Supprimer cette session vide ?"><?= csrf_field() ?><button class="btn btn-line btn-sm">Supprimer cette session</button></form><?php endif; ?>
      </div>
    </div>
    <?php
    layout_end();
}

function jury_form(array $j): void
{
    $opts = profs_options();
    ?>
    <form method="post" class="form" action="cotes.php?a=jury-enregistrer"><?= csrf_field() ?>
      <input type="hidden" name="session" value="<?= (int)$j['session_id'] ?>"><?php if (!empty($j['id'])): ?><input type="hidden" name="id" value="<?= (int)$j['id'] ?>"><?php endif; ?>
      <div class="fields one">
        <?php if (empty($j['id'])): ?><div class="field"><label for="j-par">Nouveau jury pour</label><select id="j-par" name="parcours_numero"><option value="0">Tous les parcours</option><?php foreach (parcours_list() as $n => $nom): ?><option value="<?= $n ?>">P<?= $n ?> · <?= e($nom) ?></option><?php endforeach; ?></select></div><?php endif; ?>
        <?php foreach (['president_id' => 'Président', 'secretaire_id' => 'Secrétaire', 'membre_id' => 'Membre'] as $k => $l): ?>
          <div class="field"><label for="j-<?= $k ?>"><?= $l ?></label><select id="j-<?= $k ?>" name="<?= $k ?>"><?php foreach ($opts as $v => $t): ?><option value="<?= e($v) ?>" <?= (string)($j[$k] ?? '') === (string)$v ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
        <?php endforeach; ?>
      </div>
      <button class="btn btn-line btn-block"><?= empty($j['id']) ? 'Créer le jury' : 'Enregistrer la composition' ?></button>
    </form>
    <?php
}

/* ======================================================================
   Professeur
   ====================================================================== */
function teacher_home(array $me): void
{
    $sessions = all("SELECT s.*, a.libelle annee FROM sessions_examen s JOIN annees a ON a.id = s.annee_id WHERE s.statut <> 'planifiee' ORDER BY s.statut = 'ouverte' DESC, a.libelle DESC, s.semestre, s.type");
    $jurys = all('SELECT * FROM jurys WHERE ? IN (president_id, secretaire_id, membre_id) ORDER BY id DESC', [$me['id']]);
    layout_start('Cotes et jurys', 'cotes', 'Saisissez vos cotes par session, puis soumettez-les au jury.');
    $shown = 0;
    foreach ($sessions as $s) {
        $cs = session_courses($s, (int)$me['id']);
        if (!$cs) continue;
        $shown++;
        echo '<section class="panel"><div class="panel-head"><h3>' . e(session_label($s)) . '</h3>' . badge(STATUTS_SESSION[$s['statut']]) . '</div>';
        if ($s['date_limite_cotes'] && $s['statut'] === 'ouverte') echo '<p class="muted small">Cotes à soumettre avant le ' . fdate($s['date_limite_cotes']) . '.</p>';
        echo '<ul class="rows">';
        foreach ($cs as $c) {
            $st = $c['feuille_statut'] === 'soumise' ? ['Soumise', 'ok'] : ['À remettre', 'wait'];
            echo '<li><a href="cotes.php?p=feuille&session=' . (int)$s['id'] . '&cours=' . (int)$c['id'] . '"><span class="tag">' . e($c['code']) . '</span><span class="grow"><strong>' . e($c['titre']) . '</strong><small>' . (int)$c['saisies'] . ' cote(s) sur ' . (int)$c['inscrits'] . ' inscrit(s)</small></span>' . badge($st[0], $st[1]) . '</a></li>';
        }
        echo '</ul></section>';
    }
    if (!$shown) echo '<section class="panel">' . empty_state('Aucune session ouverte pour vos cours. L\'administration du GPE ouvre la saisie à chaque session.', 'fa-calendar-days') . '</section>';
    if ($jurys) {
        echo '<section class="panel"><h3>Mes jurys</h3><ul class="rows">';
        foreach ($jurys as $j) {
            $s = session_row((int)$j['session_id']);
            $role = (int)$j['president_id'] === (int)$me['id'] ? 'Président' : ((int)$j['secretaire_id'] === (int)$me['id'] ? 'Secrétaire' : 'Membre');
            echo '<li><a href="cotes.php?p=jury&id=' . (int)$j['id'] . '"><span class="grow"><strong>' . e(session_label($s)) . '</strong><small>' . e(jury_label($j)) . ' · ' . $role . '</small></span>' . badge($j['statut'] === 'clos' ? 'Clos' : 'Ouvert', $j['statut'] === 'clos' ? 'ok' : 'info') . '</a></li>';
        }
        echo '</ul></section>';
    }
    layout_end();
}

/* ======================================================================
   Feuille de cotes
   ====================================================================== */
function sheet_page(array $me, bool $admin): void
{
    [$s, $c, $f] = load_sheet($me, $admin);
    $students = sheet_students($s, (int)$c['id']);
    $cotes = array_column(all('SELECT * FROM cotes WHERE feuille_id = ?', [$f['id']]), null, 'etudiant_id');
    $edit = sheet_editable($f, $s);
    $cols = array_filter(['tp' => 'TP', 'td' => 'TD', 'examen' => $s['type'] === 'rattrapage' ? 'Rattrapage' : 'Examen'], fn($k) => (int)$f['poids_' . $k] > 0, ARRAY_FILTER_USE_KEY);
    $q = "session={$s['id']}&cours={$c['id']}";
    layout_start($c['titre'], 'cotes', '<span class="tag">' . e($c['code']) . '</span> ' . e(session_label($s)),
        btn($admin ? 'cotes.php?p=session&id=' . $s['id'] : 'cotes.php', 'Retour', 'fa-arrow-left', 'btn btn-line') . btn("cotes.php?p=modele&{$q}", $edit ? 'Modèle CSV' : 'Exporter CSV', 'fa-file-csv', 'btn btn-line') . btn("imprimer.php?doc=feuille&id={$f['id']}", 'Imprimer', 'fa-print', 'btn btn-line'));
    if (!$edit) echo '<div class="alert alert-ok keep"><i class="fa fa-lock"></i><span>' . ($f['statut'] === 'soumise' ? 'Cotes soumises le ' . fdate($f['soumise_le'], true) . '. La feuille est verrouillée.' : 'La session est clôturée : la saisie est fermée.') . '</span></div>';
    if (!$students) { echo '<section class="panel">' . empty_state($s['type'] === 'rattrapage' ? 'Aucun étudiant ne doit repasser ce cours.' : 'Aucun étudiant inscrit à ce cours.', 'fa-users') . '</section>'; layout_end(); return; }
    ?>
    <form method="post" action="cotes.php?a=cotes&<?= e($q) ?>" id="sheet" data-poids="<?= e(json_encode(['tp' => (int)$f['poids_tp'], 'td' => (int)$f['poids_td'], 'examen' => (int)$f['poids_examen']])) ?>"><?= csrf_field() ?>
      <div class="table-wrap"><table class="table sheet">
        <thead><tr><th>Étudiant</th><th>Matricule</th><?php foreach ($cols as $k => $l): ?><th class="center"><?= $l ?> /20<small><?= (int)$f['poids_' . $k] ?> %</small></th><?php endforeach; ?><th class="center">Cote /20</th></tr></thead>
        <tbody>
        <?php foreach ($students as $u): $k0 = $cotes[$u['id']] ?? []; ?>
          <tr><td data-label="Étudiant"><strong><?= e(official_name($u)) ?></strong></td><td data-label="Matricule"><?= e($u['matricule'] ?: '—') ?></td>
            <?php foreach ($cols as $k => $l): $v = $k0[$k] ?? null; ?><td class="center" data-label="<?= $l ?>"><?php if ($edit): ?><input class="cote" type="text" inputmode="decimal" autocomplete="off" data-k="<?= $k ?>" name="n[<?= (int)$u['id'] ?>][<?= $k ?>]" value="<?= e(fnum($v)) ?>" placeholder="ND" aria-label="<?= e($l . ', ' . official_name($u)) ?>"><?php else: echo $v === null ? 'ND' : fnum($v); endif; ?></td><?php endforeach; ?>
            <td class="center" data-label="Cote"><b class="tot"><?= isset($k0['total']) ? fnum($k0['total']) : 'ND' ?></b></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php if ($edit): ?>
      <div class="sheet-bar"><button class="btn btn-line"><i class="fa fa-floppy-disk"></i><span>Enregistrer le brouillon</span></button>
        <button class="btn btn-dark" formaction="cotes.php?a=soumettre&<?= e($q) ?>" data-confirm="Soumettre ces cotes au jury ? La feuille sera verrouillée. Les cases vides compteront comme ND (0)."><i class="fa fa-lock"></i><span>Soumettre au jury</span></button></div>
      <?php endif; ?>
    </form>
    <?php if ($edit): ?>
    <div class="grid-2" style="margin-top:22px">
      <?php if ($s['type'] === 'ordinaire'): ?>
      <section class="panel"><h3>Pondération</h3>
        <form method="post" class="form" action="cotes.php?a=poids&<?= e($q) ?>"><?= csrf_field() ?>
          <div class="fields three"><?php foreach (['tp' => 'TP', 'td' => 'TD', 'examen' => 'Examen'] as $k => $l): ?><div class="field"><label for="w-<?= $k ?>"><?= $l ?> (%)</label><input id="w-<?= $k ?>" type="number" min="0" max="100" name="poids_<?= $k ?>" value="<?= (int)$f['poids_' . $k] ?>"></div><?php endforeach; ?></div>
          <p class="muted small">Mettez 0 % si votre cours n'a pas de TP ou de TD. Enregistrez d'abord votre brouillon.</p>
          <button class="btn btn-line btn-sm">Appliquer</button>
        </form></section>
      <?php endif; ?>
      <section class="panel"><h3>Remplir plus vite</h3>
        <form method="post" enctype="multipart/form-data" class="form" action="cotes.php?a=importer&<?= e($q) ?>"><?= csrf_field() ?>
          <div class="field"><label for="csv">Importer le modèle CSV rempli dans Excel</label><input id="csv" type="file" name="fichier" accept=".csv,text/csv" required></div>
          <div class="btn-row"><button class="btn btn-line btn-sm">Importer</button></div></form>
        <?php if ($s['type'] === 'ordinaire'): ?><hr><form method="post" action="cotes.php?a=reprendre&<?= e($q) ?>"><?= csrf_field() ?><p class="muted small">Reprendre les moyennes du carnet de notes : devoirs vers TD, examens vers Examen.</p><button class="btn btn-line btn-sm">Reprendre le carnet</button></form><?php endif; ?>
      </section>
    </div>
    <?php elseif ($admin && $f['statut'] === 'soumise' && !sheet_sealed($f)): ?>
      <form method="post" action="cotes.php?a=rouvrir&<?= e($q) ?>" class="btn-row" data-confirm="Rouvrir cette feuille pour correction ?"><?= csrf_field() ?><button class="btn btn-line"><i class="fa fa-lock-open"></i><span>Rouvrir la feuille</span></button></form>
    <?php endif;
    layout_end();
}

function sheet_template(array $me, bool $admin): void
{
    [$s, $c, $f] = load_sheet($me, $admin);
    $cotes = array_column(all('SELECT * FROM cotes WHERE feuille_id = ?', [$f['id']]), null, 'etudiant_id');
    csv_out('cotes-' . preg_replace('/[^A-Za-z0-9-]+/', '-', $c['code']), ['Matricule', 'Nom', 'TP', 'TD', 'Examen', 'Cote'], array_map(function ($u) use ($cotes) {
        $k = $cotes[$u['id']] ?? [];
        return [$u['matricule'], official_name($u), fnum($k['tp'] ?? null), fnum($k['td'] ?? null), fnum($k['examen'] ?? null), fnum($k['total'] ?? null)];
    }, sheet_students($s, (int)$c['id'])));
}

/* ======================================================================
   Jury
   ====================================================================== */
function jury_page(array $me, bool $admin, int $id): void
{
    [$j, $s] = load_jury($me, $admin, $id);
    $res = jury_results($j, $s);
    $closed = $j['statut'] === 'clos';
    $miss = $closed ? [] : jury_missing($j, $s);
    $v = count(array_filter($res, fn($r) => $r['decision'] === 'V'));
    layout_start('Jury', 'cotes', e(session_label($s) . ' · ' . jury_label($j)),
        btn($admin ? 'cotes.php?p=session&id=' . $s['id'] : 'cotes.php', 'Retour', 'fa-arrow-left', 'btn btn-line') . btn("cotes.php?p=jury-csv&id={$id}", 'Exporter CSV', 'fa-file-csv', 'btn btn-line') . btn("imprimer.php?doc=pv&id={$id}", 'Grille et PV', 'fa-print', 'btn btn-line'));
    ?>
    <div class="stats">
      <?= stat_card('fa-users', count($res), 'Étudiants') ?>
      <?= stat_card('fa-circle-check', $v, 'Semestre validé') ?>
      <?= stat_card('fa-percent', $res ? round($v / count($res) * 100) . ' %' : '—', 'Taux de réussite') ?>
      <?= stat_card('fa-file-pen', count($miss), 'Feuilles manquantes', '', $miss ? 'gold' : '') ?>
    </div>
    <?php if ($miss): ?><div class="alert alert-err"><i class="fa fa-triangle-exclamation"></i><span>Résultats provisoires. Cotes non soumises : <?= e(implode(', ', array_map(fn($c) => $c['code'] . ' ' . $c['titre'], $miss))) ?>.</span></div><?php endif; ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Étudiant</th><th>Matricule</th><th class="center">Moyenne</th><th class="center">%</th><th class="center">Crédits</th><th>À repasser</th><th class="center">Décision</th><th></th></tr></thead><tbody>
      <?php foreach ($res as $r): $re = []; foreach ($r['ues'] as $ue) foreach ($ue['ecs'] as $ec) if (!$ec['acquis']) $re[] = $ec['code']; ?>
        <tr><td data-label="Étudiant"><strong><?= e($r['etudiant']['nom']) ?></strong></td><td data-label="Matricule"><?= e($r['etudiant']['matricule'] ?: '—') ?></td>
          <td class="center" data-label="Moyenne"><?= fnum($r['moyenne']) ?></td><td class="center" data-label="%"><?= fnum($r['pourcentage']) ?></td><td class="center" data-label="Crédits"><?= (int)$r['credits'] ?>/<?= (int)$r['credits_total'] ?></td>
          <td data-label="À repasser"><small><?= $re ? e(implode(', ', $re)) : '—' ?></small></td><td class="center" data-label="Décision"><?= badge($r['decision'], $r['decision'] === 'V' ? 'ok' : 'ko') ?></td>
          <td class="right"><a class="icon-btn" title="Bulletin" href="imprimer.php?doc=bulletin&jury=<?= $id ?>&etudiant=<?= (int)$r['etudiant']['id'] ?>"><i class="fa fa-file-lines"></i></a></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
    <div class="grid-2" style="margin-top:22px">
      <section class="panel"><h3>Composition</h3>
        <?php if ($admin && !$closed) jury_form($j); else { ?><dl class="dl"><dt>Président</dt><dd><?= e($j['president'] ?: '—') ?></dd><dt>Secrétaire</dt><dd><?= e($j['secretaire'] ?: '—') ?></dd><dt>Membre</dt><dd><?= e($j['membre'] ?: '—') ?></dd></dl><?php } ?>
      </section>
      <section class="panel"><h3>Délibération</h3>
        <?php if (!$closed): ?>
          <p class="muted">La clôture fige les notes et les décisions. Elle ne peut pas être annulée.</p>
          <?php if ($admin || (int)$j['president_id'] === (int)$me['id']): ?><form method="post" action="cotes.php?a=jury-clore&id=<?= $id ?>" data-confirm="Clore la délibération ? Les résultats seront figés définitivement."><?= csrf_field() ?><button class="btn btn-dark" <?= $miss || !$res ? 'disabled' : '' ?>><i class="fa fa-gavel"></i><span>Clore la délibération</span></button></form><?php endif; ?>
        <?php else: ?>
          <p>Close le <?= fdate($j['clos_le'], true) ?>. <?= $j['publie'] ? 'Les étudiants voient leur bulletin.' : 'Les étudiants ne voient pas encore les résultats.' ?></p>
          <?php if ($admin): ?><form method="post" action="cotes.php?a=jury-publier&id=<?= $id ?>"><?= csrf_field() ?><input type="hidden" name="etat" value="<?= $j['publie'] ? 0 : 1 ?>"><button class="btn <?= $j['publie'] ? 'btn-line' : 'btn-dark' ?>"><?= $j['publie'] ? 'Retirer la publication' : 'Publier les résultats' ?></button></form><?php endif; ?>
        <?php endif; ?>
      </section>
    </div>
    <?php
    layout_end();
}

function jury_csv(array $me, bool $admin, int $id): void
{
    [$j, $s] = load_jury($me, $admin, $id);
    $res = jury_results($j, $s);
    $codes = [];
    foreach ($res as $r) foreach ($r['ues'] as $ue) foreach ($ue['ecs'] as $ec) $codes[$ec['code']] = true;
    $codes = array_keys($codes);
    csv_out('deliberation-' . strtolower($s['semestre']), array_merge(['Matricule', 'Nom'], $codes, ['Moyenne', 'Pourcentage', 'Crédits', 'Crédits prévus', 'Décision']), array_map(function ($r) use ($codes) {
        $n = [];
        foreach ($r['ues'] as $ue) foreach ($ue['ecs'] as $ec) $n[$ec['code']] = $ec['note'] === null ? 'ND' : fnum($ec['note']);
        return array_merge([$r['etudiant']['matricule'], $r['etudiant']['nom']], array_map(fn($c) => $n[$c] ?? '', $codes), [fnum($r['moyenne']), fnum($r['pourcentage']), $r['credits'], $r['credits_total'], $r['decision']]);
    }, $res));
}

/* ======================================================================
   Étudiant : résultats publiés
   ====================================================================== */
function my_results(array $me): void
{
    $rows = all('SELECT d.*, j.clos_le FROM deliberations d JOIN jurys j ON j.id = d.jury_id WHERE d.etudiant_id = ? AND j.publie = 1 ORDER BY j.clos_le DESC', [$me['id']]);
    layout_start('Mes résultats', 'resultats', 'Vos bulletins, publiés après la délibération du jury.');
    if (!$rows) echo '<section class="panel">' . empty_state('Aucun résultat publié pour le moment. Votre bulletin apparaîtra ici après la délibération.', 'fa-award') . '</section>';
    foreach ($rows as $d) {
        $r = json_decode($d['detail'], true);
        echo '<section class="panel"><div class="panel-head"><h3>' . e($r['session']) . '</h3>' . badge($d['decision'] === 'V' ? 'Validé' : 'Non validé', $d['decision'] === 'V' ? 'ok' : 'ko') . '</div>';
        echo '<p class="big">' . fnum($d['moyenne']) . '<small>/20 · ' . (int)$d['credits'] . ' crédits sur ' . (int)$d['credits_total'] . '</small></p><ul class="rows compact">';
        foreach ($r['ues'] as $ue) foreach ($ue['ecs'] as $ec) echo '<li><span class="grow" style="padding:9px 4px">' . e($ec['titre']) . ' <small>' . e($ec['code']) . ' · ' . (int)$ec['credits'] . ' crédits' . ($ec['acquis'] ? '' : ' · à repasser') . '</small></span><b class="' . ($ec['acquis'] ? '' : 'ko-txt') . '">' . ($ec['note'] === null ? 'ND' : fnum($ec['note'])) . '</b></li>';
        echo '</ul><div class="btn-row">' . btn('imprimer.php?doc=bulletin&jury=' . (int)$d['jury_id'] . '&etudiant=' . (int)$me['id'], 'Bulletin à imprimer', 'fa-print', 'btn btn-line btn-sm') . '</div></section>';
    }
    layout_end();
}
