<?php
/** Espace étudiant : cours, publications, devoirs à rendre et notes. */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/boutique.php';
require __DIR__ . '/inc/pedago.php';

$me = require_login(['apprenant']);
$p = input('p', 'dashboard');

/* ---------------- Remise d'un devoir ---------------- */
if (is_post() && input('a') === 'remettre') {
    csrf_check();
    $d = my_devoir($me, (int)input('did'));
    $existing = one('SELECT * FROM remises WHERE devoir_id = ? AND apprenant_id = ?', [$d['id'], $me['id']]);
    $lien = input('lien');
    if ($d['type'] !== 'devoir') flash('Cette évaluation ne se rend pas en ligne.', 'err');
    elseif ($existing && $existing['note'] !== null) flash('Ce devoir est déjà corrigé : la copie ne peut plus être modifiée.', 'err');
    elseif (input('texte') === '' && $lien === '') flash('Écrivez votre réponse ou indiquez le lien vers votre fichier.', 'err');
    elseif ($lien !== '' && !preg_match('~^https?://~i', $lien)) flash('Le lien doit commencer par http:// ou https://', 'err');
    else {
        q('INSERT INTO remises (devoir_id, apprenant_id, texte, lien, remis_le) VALUES (?, ?, ?, ?, NOW())
           ON DUPLICATE KEY UPDATE texte = VALUES(texte), lien = VALUES(lien), remis_le = NOW()', [$d['id'], $me['id'], input('texte'), $lien ?: null]);
        $late = $d['date_limite'] && time() > strtotime($d['date_limite']);
        flash($existing ? 'Votre copie a été mise à jour.' : 'Votre copie a été remise au professeur.' . ($late ? ' Attention : la date limite était dépassée.' : ''), $late ? 'err' : 'ok');
    }
    redirect('etudiant.php?p=devoir&id=' . $d['id']);
}

switch ($p) {
    case 'cours': input('id') ? course_view($me, (int)input('id')) : courses($me); break;
    case 'devoirs': devoirs($me); break;
    case 'devoir': devoir_view($me, (int)input('id')); break;
    case 'notes': notes($me); break;
    default: dashboard($me);
}

/* ---------------- Données ---------------- */
function my_courses(array $me): array
{
    return all("SELECT c.*, CONCAT(f.prenom, ' ', f.nom) formateur, f.email formateur_email FROM inscriptions i
        JOIN cours c ON c.id = i.cours_id LEFT JOIN utilisateurs f ON f.id = c.formateur_id
        WHERE i.apprenant_id = ? AND i.annee_id = ? AND c.actif = 1 ORDER BY c.semestre, c.code", [$me['id'], annee()['id']]);
}
function my_course(array $me, int $id): array
{
    $c = one("SELECT c.*, CONCAT(f.prenom, ' ', f.nom) formateur, f.email formateur_email FROM inscriptions i
        JOIN cours c ON c.id = i.cours_id LEFT JOIN utilisateurs f ON f.id = c.formateur_id WHERE i.apprenant_id = ? AND i.annee_id = ? AND c.id = ?", [$me['id'], annee()['id'], $id]);
    if (!$c) { flash('Vous n\'êtes pas inscrit à ce cours.', 'err'); redirect('etudiant.php?p=cours'); }
    return $c;
}
function my_devoirs(array $me, ?int $coursId = null): array
{
    $sql = "SELECT d.*, c.code, c.titre cours_titre, r.remis_le, r.note, r.commentaire FROM devoirs d
        JOIN cours c ON c.id = d.cours_id JOIN inscriptions i ON i.cours_id = c.id AND i.apprenant_id = ? AND i.annee_id = ?
        LEFT JOIN remises r ON r.devoir_id = d.id AND r.apprenant_id = ? WHERE c.actif = 1";
    $args = [$me['id'], annee()['id'], $me['id']];
    if ($coursId) { $sql .= ' AND c.id = ?'; $args[] = $coursId; }
    return all($sql . ' ORDER BY d.date_limite IS NULL, d.date_limite', $args);
}
function my_devoir(array $me, int $id): array
{
    $d = one("SELECT d.*, c.code, c.titre cours_titre, c.id cid FROM devoirs d JOIN cours c ON c.id = d.cours_id
        JOIN inscriptions i ON i.cours_id = c.id AND i.apprenant_id = ? AND i.annee_id = ? WHERE d.id = ?", [$me['id'], annee()['id'], $id]);
    if (!$d) { flash('Devoir introuvable.', 'err'); redirect('etudiant.php?p=devoirs'); }
    return $d;
}
function devoir_state(array $d): array
{
    if ($d['note'] !== null) return ['Noté', 'ok'];
    if ($d['type'] === 'examen') return ['Examen', 'info'];
    if ($d['remis_le']) return ['Remis', 'info'];
    if ($d['date_limite'] && time() > strtotime($d['date_limite'])) return ['En retard', 'ko'];
    return ['À rendre', 'wait'];
}

/* ---------------- Pages ---------------- */
function dashboard(array $me): void
{
    $cours = my_courses($me);
    $devoirs = my_devoirs($me);
    $todo = array_values(array_filter($devoirs, fn($d) => $d['type'] === 'devoir' && !$d['remis_le'] && $d['note'] === null));
    $ids = array_column($cours, 'id') ?: [0];
    $in = implode(',', array_map('intval', $ids));
    $news = all("SELECT r.*, c.code, c.id cid FROM ressources r JOIN cours c ON c.id = r.cours_id WHERE r.cours_id IN ({$in}) ORDER BY r.created_at DESC LIMIT 5");
    $avgs = array_filter(array_map(fn($c) => student_average((int)$c['id'], (int)$me['id']), $cours), fn($v) => $v !== null);
    $general = $avgs ? round(array_sum($avgs) / count($avgs), 2) : null;
    $parcours = parcours_list();
    layout_start('Tableau de bord', 'dashboard', 'Bonjour ' . e($me['prenom']) . ($me['parcours_numero'] ? ' · Parcours P' . (int)$me['parcours_numero'] . ' ' . e($parcours[(int)$me['parcours_numero']] ?? '') : ''));
    annonces_panel('apprenant');
    $res = one('SELECT d.* FROM deliberations d JOIN jurys j ON j.id = d.jury_id WHERE d.etudiant_id = ? AND j.publie = 1 ORDER BY j.clos_le DESC LIMIT 1', [$me['id']]);
    $suj = $me['niveau'] === 'M2' ? one('SELECT statut FROM sujets WHERE etudiant_id = ? AND annee_id = ?', [$me['id'], annee()['id']]) : null;
    ?>
    <div class="stats">
      <?= stat_card('fa-book-open', count($cours), 'Cours suivis', 'etudiant.php?p=cours') ?>
      <?= stat_card('fa-list-check', count($todo), 'Devoirs à rendre', 'etudiant.php?p=devoirs', $todo ? 'gold' : '') ?>
      <?= stat_card('fa-chart-simple', $general === null ? '—' : fnum($general) . '/20', 'Moyenne des devoirs', 'etudiant.php?p=notes') ?>
      <?= $me['niveau'] === 'M2' && !$res ? stat_card('fa-book', ['' => 'À déposer', 'brouillon' => 'Brouillon', 'soumis' => 'Soumis', 'affecte' => 'En validation', 'valide' => 'Validé', 'modifie' => 'Validé', 'recours' => 'Recours', 'definitif' => 'Définitif'][$suj['statut'] ?? ''], 'Sujet de mémoire', 'memoires.php')
          : stat_card('fa-award', $res ? fnum($res['moyenne']) . '/20' : '—', $res ? 'Dernier semestre délibéré' : 'Résultats du jury', 'cotes.php') ?>
    </div>
    <div class="grid-2">
      <section class="panel">
        <div class="panel-head"><h3>À rendre</h3><a class="link" href="etudiant.php?p=devoirs">Tous les devoirs</a></div>
        <?php if (!$todo): echo '<p class="muted">Vous êtes à jour. Aucun devoir en attente.</p>'; else: ?>
        <ul class="rows">
          <?php foreach (array_slice($todo, 0, 6) as $d): [$st, $tone] = devoir_state($d); ?>
            <li><a href="etudiant.php?p=devoir&id=<?= (int)$d['id'] ?>"><?php if ($d['date_limite']): ?><span class="date-chip"><b><?= date('d', strtotime($d['date_limite'])) ?></b><?= e(mois(strtotime($d['date_limite']))) ?></span><?php else: ?><span class="avatar sm"><i class="fa fa-list-check"></i></span><?php endif; ?>
              <span class="grow"><strong><?= e($d['titre']) ?></strong><small><?= e($d['code']) ?> · <?= e($d['cours_titre']) ?></small></span><?= badge($st, $tone) ?></a></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </section>
      <section class="panel">
        <div class="panel-head"><h3>Dernières publications</h3></div>
        <?php if (!$news): echo '<p class="muted">Les annonces et supports de vos professeurs apparaîtront ici.</p>'; else: ?>
        <ul class="rows">
          <?php foreach ($news as $r): ?>
            <li><a href="etudiant.php?p=cours&id=<?= (int)$r['cid'] ?>"><span class="avatar sm"><i class="fa <?= ['annonce' => 'fa-bullhorn', 'document' => 'fa-file-lines', 'lien' => 'fa-link', 'video' => 'fa-circle-play'][$r['type']] ?? 'fa-bullhorn' ?>"></i></span>
              <span class="grow"><strong><?= e($r['titre']) ?></strong><small><?= e($r['code']) ?> · <?= fdate($r['created_at']) ?></small></span></a></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </section>
    </div>
    <h2 class="sec-title">Mes cours</h2>
    <?php course_cards($cours, $me);
    panneau_cours();
    layout_end();
}

function course_cards(array $cours, array $me): void
{
    if (!$cours) { echo empty_state('Vous n\'êtes inscrit à aucun cours pour le moment. Le secrétariat du GPE vous inscrira à la rentrée.', 'fa-book-open'); return; }
    echo '<div class="cards">';
    foreach ($cours as $c) {
        $avg = student_average((int)$c['id'], (int)$me['id']);
        echo '<a class="course-card" href="etudiant.php?p=cours&id=' . (int)$c['id'] . '"><span class="cc-top"><span class="tag">' . e($c['code']) . '</span><span class="muted small">' . e($c['semestre']) . ' · ' . (int)$c['credits'] . ' crédits</span></span>'
           . '<strong>' . e($c['titre']) . '</strong><small class="muted"><i class="fa fa-chalkboard-user"></i> ' . e($c['formateur'] ?: 'Professeur à confirmer') . '</small>'
           . '<span class="cc-meta"><span><i class="fa fa-chart-simple"></i> ' . ($avg === null ? 'Pas encore de note' : fnum($avg) . '/20') . '</span></span></a>';
    }
    echo '</div>';
}

function courses(array $me): void
{
    layout_start('Mes cours', 'cours', 'Les unités d\'enseignement de votre inscription, ' . e(annee()['libelle']) . '.');
    course_cards(my_courses($me), $me);
    layout_end();
}

function course_view(array $me, int $id): void
{
    $c = my_course($me, $id);
    $res = all('SELECT * FROM ressources WHERE cours_id = ? ORDER BY created_at DESC', [$c['id']]);
    $devoirs = my_devoirs($me, $c['id']);
    $avg = student_average($c['id'], (int)$me['id']);
    layout_start($c['titre'], 'cours', '<span class="tag">' . e($c['code']) . '</span> ' . e($c['semestre']) . ' · ' . (int)$c['credits'] . ' crédits · ' . e($c['formateur'] ?: 'Professeur à confirmer'),
        btn('etudiant.php?p=cours', 'Mes cours', 'fa-arrow-left', 'btn btn-line'));
    ?>
    <div class="grid-2 wide-left">
      <section class="panel">
        <h3>Fil du cours</h3>
        <?php if ($c['description']): ?><p class="muted"><?= nl2br(e($c['description'])) ?></p><?php endif; ?>
        <?php if (!$res): echo empty_state('Votre professeur n\'a encore rien publié.', 'fa-bullhorn'); endif; ?>
        <?php foreach ($res as $r): $ic = ['annonce' => 'fa-bullhorn', 'document' => 'fa-file-lines', 'lien' => 'fa-link', 'video' => 'fa-circle-play'][$r['type']] ?? 'fa-bullhorn'; ?>
          <article class="feed"><span class="avatar sm"><i class="fa <?= $ic ?>"></i></span><div class="grow">
            <div class="feed-head"><strong><?= e($r['titre']) ?></strong></div>
            <?php if ($r['contenu']): ?><p><?= nl2br(e($r['contenu'])) ?></p><?php endif; ?>
            <?php if ($r['url']): ?><a class="link" href="<?= e($r['url']) ?>" target="_blank" rel="noopener"><i class="fa fa-arrow-up-right-from-square"></i> Ouvrir <?= $r['type'] === 'document' ? 'le support' : ($r['type'] === 'video' ? 'la vidéo' : 'le lien') ?></a><?php endif; ?>
            <small class="muted"><?= e(ucfirst($r['type'])) ?> · <?= fdate($r['created_at'], true) ?></small>
          </div></article>
        <?php endforeach; ?>
      </section>
      <div class="stack">
        <section class="panel accent">
          <h3>Ma moyenne</h3>
          <p class="big"><?= $avg === null ? '—' : fnum($avg) ?><small>/20</small></p>
          <?php if ($c['formateur_email']): ?><a class="btn btn-line btn-sm" href="mailto:<?= e($c['formateur_email']) ?>?subject=<?= rawurlencode($c['code'] . ', question') ?>"><i class="fa fa-envelope"></i><span>Écrire au professeur</span></a><?php endif; ?>
        </section>
        <section class="panel">
          <h3>Évaluations</h3>
          <?php if (!$devoirs): echo '<p class="muted">Aucune évaluation pour le moment.</p>'; else: ?>
          <ul class="rows compact">
            <?php foreach ($devoirs as $d): [$st, $tone] = devoir_state($d); ?>
              <li><a href="etudiant.php?p=devoir&id=<?= (int)$d['id'] ?>"><span class="grow"><strong><?= e($d['titre']) ?></strong><small><?= $d['date_limite'] ? fdate($d['date_limite'], true) : 'Sans échéance' ?></small></span><?= $d['note'] !== null ? '<b>' . fnum($d['note']) . '/' . fnum($d['bareme']) . '</b>' : badge($st, $tone) ?></a></li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </section>
      </div>
    </div>
    <?php
    layout_end();
}

function devoirs(array $me): void
{
    $devoirs = my_devoirs($me);
    layout_start('Devoirs et examens', 'devoirs', 'Toutes vos évaluations, de la plus proche à la plus lointaine.');
    if (!$devoirs) { echo empty_state('Aucune évaluation publiée dans vos cours.', 'fa-list-check'); layout_end(); return; }
    ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Évaluation</th><th>Cours</th><th>Échéance</th><th>Statut</th><th>Note</th></tr></thead>
      <tbody>
      <?php foreach ($devoirs as $d): [$st, $tone] = devoir_state($d); ?>
        <tr data-href="etudiant.php?p=devoir&id=<?= (int)$d['id'] ?>">
          <td data-label="Évaluation"><strong><?= e($d['titre']) ?></strong><br><small class="muted"><?= $d['type'] === 'examen' ? 'Examen' : 'Devoir en ligne' ?></small></td>
          <td data-label="Cours"><span class="tag"><?= e($d['code']) ?></span></td>
          <td data-label="Échéance"><?= $d['date_limite'] ? fdate($d['date_limite'], true) : '—' ?></td>
          <td data-label="Statut"><?= badge($st, $tone) ?></td>
          <td data-label="Note"><?= $d['note'] !== null ? '<b>' . fnum($d['note']) . '</b>/' . fnum($d['bareme']) : '—' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php
    layout_end();
}

function devoir_view(array $me, int $id): void
{
    $d = my_devoir($me, $id);
    $r = one('SELECT * FROM remises WHERE devoir_id = ? AND apprenant_id = ?', [$d['id'], $me['id']]);
    $d['remis_le'] = $r['remis_le'] ?? null; $d['note'] = $r['note'] ?? null;
    [$st, $tone] = devoir_state($d);
    layout_start($d['titre'], 'devoirs', '<span class="tag">' . e($d['code']) . '</span> ' . e($d['cours_titre']) . ' · ' . ($d['type'] === 'examen' ? 'Examen' : 'Devoir') . ' noté sur ' . fnum($d['bareme']) . ' · coef. ' . fnum($d['coefficient']),
        btn('etudiant.php?p=devoirs', 'Tous les devoirs', 'fa-arrow-left', 'btn btn-line'));
    ?>
    <div class="grid-2 wide-left">
      <section class="panel">
        <div class="panel-head"><h3>Consigne</h3><?= badge($st, $tone) ?></div>
        <p><?= $d['consigne'] ? nl2br(e($d['consigne'])) : '<span class="muted">Pas de consigne détaillée.</span>' ?></p>
        <p class="muted small"><i class="fa fa-clock"></i> <?= $d['date_limite'] ? ($d['type'] === 'examen' ? 'Date de l\'examen : ' : 'À rendre avant le ') . fdate($d['date_limite'], true) : 'Sans échéance' ?></p>
        <?php if ($d['type'] === 'devoir'): ?>
          <hr>
          <?php if ($r && $r['note'] !== null): ?>
            <h3>Ma copie</h3>
            <?php if ($r['texte']): ?><div class="copy"><?= nl2br(e($r['texte'])) ?></div><?php endif; ?>
            <?php if ($r['lien']): ?><a class="link" href="<?= e($r['lien']) ?>" target="_blank" rel="noopener"><i class="fa fa-paperclip"></i> Mon fichier</a><?php endif; ?>
          <?php else: ?>
            <form method="post" class="form" action="etudiant.php?a=remettre">
              <?= csrf_field() ?><input type="hidden" name="did" value="<?= (int)$d['id'] ?>">
              <h3><?= $r ? 'Modifier ma copie' : 'Remettre ma copie' ?></h3>
              <div class="fields">
                <div class="field full"><label for="rt">Réponse</label><textarea id="rt" name="texte" rows="8" placeholder="Rédigez votre réponse ici…"><?= e($r['texte'] ?? '') ?></textarea></div>
                <div class="field full"><label for="rl">Lien vers votre fichier (Google Drive, OneDrive…)</label><input id="rl" type="url" name="lien" value="<?= e($r['lien'] ?? '') ?>" placeholder="https://"></div>
              </div>
              <button class="btn btn-dark"><i class="fa fa-paper-plane"></i><span><?= $r ? 'Mettre à jour ma copie' : 'Remettre au professeur' ?></span></button>
              <?php if ($r): ?><p class="muted small">Remise le <?= fdate($r['remis_le'], true) ?>. Vous pouvez la modifier tant qu'elle n'est pas corrigée.</p><?php endif; ?>
            </form>
          <?php endif; ?>
        <?php endif; ?>
      </section>
      <section class="panel accent">
        <h3>Résultat</h3>
        <?php if ($r && $r['note'] !== null): ?>
          <p class="big"><?= fnum($r['note']) ?><small>/<?= fnum($d['bareme']) ?></small></p>
          <?php if ($r['commentaire']): ?><blockquote class="remark"><?= nl2br(e($r['commentaire'])) ?></blockquote><?php endif; ?>
          <p class="muted small">Corrigé le <?= fdate($r['corrige_le'], true) ?></p>
        <?php else: ?>
          <p class="muted">La note apparaîtra ici dès que le professeur aura corrigé.</p>
        <?php endif; ?>
      </section>
    </div>
    <?php
    layout_end();
}

function notes(array $me): void
{
    $cours = my_courses($me);
    layout_start('Notes de cours', 'notes', 'Devoirs et interrogations, sur 20. Les résultats officiels sont dans « Résultats et bulletins ».');
    if (!$cours) { echo empty_state('Aucun cours, donc aucune note pour le moment.', 'fa-chart-simple'); layout_end(); return; }
    $tot = 0; $cred = 0;
    foreach ($cours as $c):
        $avg = student_average((int)$c['id'], (int)$me['id']);
        if ($avg !== null) { $tot += $avg * (int)$c['credits']; $cred += (int)$c['credits']; }
        $ev = my_devoirs($me, (int)$c['id']); ?>
      <section class="panel">
        <div class="panel-head"><h3><span class="tag"><?= e($c['code']) ?></span> <?= e($c['titre']) ?></h3><span><?= $avg === null ? '<span class="muted">—</span>' : '<b class="' . ($avg >= 10 ? 'ok-txt' : 'ko-txt') . '">' . fnum($avg) . '</b>/20' ?></span></div>
        <?php if (!$ev): echo '<p class="muted">Aucune évaluation.</p>'; else: ?>
        <ul class="rows compact">
          <?php foreach ($ev as $d): ?>
            <li><a href="etudiant.php?p=devoir&id=<?= (int)$d['id'] ?>"><span class="grow"><?= e($d['titre']) ?> <small class="muted">coef. <?= fnum($d['coefficient']) ?></small></span><?= $d['note'] !== null ? '<b>' . fnum($d['note']) . '</b>/' . fnum($d['bareme']) : '<span class="muted">non noté</span>' ?></a></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>
    <section class="panel accent"><div class="panel-head"><h3>Moyenne générale (pondérée par les crédits)</h3><span class="big"><?= $cred ? fnum(round($tot / $cred, 2)) : '—' ?><small>/20</small></span></div></section>
    <?php
    layout_end();
}
