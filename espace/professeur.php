<?php
/** Espace professeur : cours, ressources, devoirs, corrections et notes. */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/pedago.php';
require __DIR__ . '/inc/academique.php';

$me = require_login(['formateur']);
$coursId = (int)input('cours', 0);
$a = input('a');

/* ---------------- Actions (POST) ---------------- */
if (is_post()) {
    csrf_check();
    $c = own_course($me, $coursId);
    $back = "professeur.php?cours={$c['id']}";
    switch ($a) {
        case 'ressource':
            $type = in_array(input('type'), ['annonce', 'document', 'lien', 'video'], true) ? input('type') : 'annonce';
            $url = input('url');
            if (input('titre') === '') { flash('Le titre est obligatoire.', 'err'); break; }
            if ($url !== '' && !preg_match('~^https?://~i', $url)) { flash('Le lien doit commencer par http:// ou https://', 'err'); break; }
            q('INSERT INTO ressources (cours_id, auteur_id, type, titre, contenu, url) VALUES (?, ?, ?, ?, ?, ?)', [$c['id'], $me['id'], $type, input('titre'), input('contenu'), $url ?: null]);
            flash('Publication ajoutée au cours.');
            break;
        case 'ressource_del':
            q('DELETE FROM ressources WHERE id = ? AND cours_id = ?', [(int)input('rid'), $c['id']]);
            flash('Publication supprimée.');
            break;
        case 'devoir':
            $type = input('type') === 'examen' ? 'examen' : 'devoir';
            $bareme = (float)str_replace(',', '.', (string)input('bareme', '20'));
            $coef = (float)str_replace(',', '.', (string)input('coefficient', '1'));
            if (input('titre') === '' || $bareme <= 0 || $coef <= 0) { flash('Renseignez un titre, un barème et un coefficient valides.', 'err'); break; }
            $dl = input('date_limite') ? date('Y-m-d H:i:s', strtotime((string)input('date_limite')) ?: time()) : null;
            $did = (int)input('did');
            if ($did) {
                q('UPDATE devoirs SET type = ?, titre = ?, consigne = ?, date_limite = ?, bareme = ?, coefficient = ? WHERE id = ? AND cours_id = ?', [$type, input('titre'), input('consigne'), $dl, $bareme, $coef, $did, $c['id']]);
                flash('Évaluation mise à jour.');
            } else {
                q('INSERT INTO devoirs (cours_id, type, titre, consigne, date_limite, bareme, coefficient) VALUES (?, ?, ?, ?, ?, ?, ?)', [$c['id'], $type, input('titre'), input('consigne'), $dl, $bareme, $coef]);
                flash($type === 'examen' ? 'Examen créé : saisissez les notes depuis sa fiche.' : 'Devoir publié pour les étudiants du cours.');
            }
            $back .= '&t=devoirs';
            break;
        case 'devoir_del':
            q('DELETE FROM devoirs WHERE id = ? AND cours_id = ?', [(int)input('did'), $c['id']]);
            flash('Évaluation supprimée avec ses copies et ses notes.');
            $back .= '&t=devoirs';
            break;
        case 'notes':
            $d = one('SELECT * FROM devoirs WHERE id = ? AND cours_id = ?', [(int)input('did'), $c['id']]);
            if (!$d) break;
            $eleves = array_column(course_students($c['id']), 'id');
            $n = 0; $errs = 0;
            foreach ((array)($_POST['note'] ?? []) as $uid => $raw) {
                $uid = (int)$uid;
                if (!in_array($uid, array_map('intval', $eleves), true)) continue;
                $raw = trim(str_replace(',', '.', (string)$raw));
                $com = trim((string)($_POST['commentaire'][$uid] ?? ''));
                if ($raw === '' && $com === '') continue;
                $note = $raw === '' ? null : (float)$raw;
                if ($note !== null && ($note < 0 || $note > (float)$d['bareme'])) { $errs++; continue; }
                q('INSERT INTO remises (devoir_id, apprenant_id, note, commentaire, corrige_le) VALUES (?, ?, ?, ?, NOW())
                   ON DUPLICATE KEY UPDATE note = VALUES(note), commentaire = VALUES(commentaire), corrige_le = NOW()', [$d['id'], $uid, $note, $com ?: null]);
                $n++;
            }
            flash("{$n} note(s) enregistrée(s)." . ($errs ? " {$errs} note(s) ignorée(s) car hors barème (0 à " . fnum($d['bareme']) . ').' : ''), $errs ? 'err' : 'ok');
            $back .= '&a=devoir&did=' . $d['id'];
            break;
    }
    redirect($back);
}

/* ---------------- Pages ---------------- */
if (!$coursId) { teacher_dashboard($me); exit; }
$c = own_course($me, $coursId);
if ($a === 'devoir') { devoir_page($c, (int)input('did')); exit; }
course_page($c, input('t', 'fil'));

function own_course(array $me, int $id): array
{
    $c = $id ? one('SELECT * FROM cours WHERE id = ? AND formateur_id = ?', [$id, $me['id']]) : null;
    if (!$c) { flash('Ce cours n\'existe pas ou ne vous est pas attribué.', 'err'); redirect('professeur.php'); }
    return $c;
}

function teacher_dashboard(array $me): void
{
    $cours = all("SELECT c.*,
        (SELECT COUNT(*) FROM inscriptions i WHERE i.cours_id = c.id AND i.annee_id = " . (int)annee()['id'] . ") inscrits,
        (SELECT COUNT(*) FROM devoirs d WHERE d.cours_id = c.id) devoirs,
        (SELECT COUNT(*) FROM remises r JOIN devoirs d ON d.id = r.devoir_id WHERE d.cours_id = c.id AND r.remis_le IS NOT NULL AND r.note IS NULL) a_corriger
        FROM cours c WHERE c.formateur_id = ? AND c.actif = 1 ORDER BY c.code", [$me['id']]);
    $aCorriger = all("SELECT r.remis_le, d.id did, d.titre, c.id cid, c.code, u.prenom, u.nom FROM remises r
        JOIN devoirs d ON d.id = r.devoir_id JOIN cours c ON c.id = d.cours_id JOIN utilisateurs u ON u.id = r.apprenant_id
        WHERE c.formateur_id = ? AND r.remis_le IS NOT NULL AND r.note IS NULL ORDER BY r.remis_le LIMIT 8", [$me['id']]);
    $echeances = all("SELECT d.id, d.titre, d.type, d.date_limite, c.id cid, c.code FROM devoirs d JOIN cours c ON c.id = d.cours_id
        WHERE c.formateur_id = ? AND d.date_limite >= NOW() ORDER BY d.date_limite LIMIT 6", [$me['id']]);
    $parcours = parcours_list();
    layout_start('Tableau de bord', 'dashboard', 'Bonjour ' . e($me['prenom']) . ', voici vos cours et ce qui vous attend.');
    annonces_panel('formateur');
    $sess = [];
    foreach (all("SELECT * FROM sessions_examen WHERE statut = 'ouverte' ORDER BY date_limite_cotes IS NULL, date_limite_cotes") as $x)
        foreach (session_courses($x, (int)$me['id']) as $sc)
            if ($sc['feuille_statut'] !== 'soumise') $sess[] = ['id' => $x['id'], 'cid' => $sc['id'], 'code' => $sc['code'], 'titre' => $sc['titre'], 'type' => $x['type'], 'date_limite_cotes' => $x['date_limite_cotes']];
    $mem = all("SELECT s.id, s.intitule, u.nom, u.postnom, u.prenom FROM sujets s JOIN utilisateurs u ON u.id = s.etudiant_id WHERE s.directeur_id = ? AND s.statut = 'affecte' ORDER BY s.affecte_le", [$me['id']]);
    ?>
    <div class="stats">
      <?= stat_card('fa-book-open', count($cours), 'Cours attribués') ?>
      <?= stat_card('fa-users', (int)val('SELECT COUNT(DISTINCT i.apprenant_id) FROM inscriptions i JOIN cours c ON c.id = i.cours_id WHERE c.formateur_id = ? AND c.actif = 1 AND i.annee_id = ?', [$me['id'], annee()['id']]), 'Étudiants suivis') ?>
      <?= stat_card('fa-file-pen', count($sess), 'Feuilles de cotes à remettre', 'cotes.php', $sess ? 'gold' : '') ?>
      <?= stat_card('fa-pen-to-square', array_sum(array_column($cours, 'a_corriger')), 'Copies à corriger') ?>
    </div>
    <?php if ($sess || $mem): ?><div class="grid-2">
      <?php if ($sess): ?><section class="panel"><h3>Cotes à remettre</h3><ul class="rows"><?php foreach ($sess as $s): ?><li><a href="cotes.php?p=feuille&session=<?= (int)$s['id'] ?>&cours=<?= (int)$s['cid'] ?>"><span class="tag"><?= e($s['code']) ?></span><span class="grow"><strong><?= e($s['titre']) ?></strong><small><?= e(TYPES_SESSION[$s['type']]) ?> · <?= $s['date_limite_cotes'] ? 'à remettre avant le ' . fdate($s['date_limite_cotes']) : 'saisie ouverte' ?></small></span></a></li><?php endforeach; ?></ul></section><?php endif; ?>
      <?php if ($mem): ?><section class="panel"><h3>Sujets de mémoire à valider</h3><ul class="rows"><?php foreach ($mem as $s): ?><li><a href="memoires.php?p=sujet&id=<?= (int)$s['id'] ?>"><span class="grow"><strong><?= e($s['intitule']) ?></strong><small><?= e(official_name($s)) ?></small></span></a></li><?php endforeach; ?></ul></section><?php endif; ?>
    </div><?php endif; ?>
    <h2 class="sec-title">Mes cours</h2>
    <?php if (!$cours): echo empty_state('Aucun cours ne vous est encore attribué. L\'administration du GPE vous les assignera.', 'fa-chalkboard'); else: ?>
    <div class="cards">
      <?php foreach ($cours as $c): ?>
        <a class="course-card" href="professeur.php?cours=<?= (int)$c['id'] ?>">
          <span class="cc-top"><span class="tag"><?= e($c['code']) ?></span><span class="muted small"><?= e($c['semestre']) ?> · <?= (int)$c['credits'] ?> crédits</span></span>
          <strong><?= e($c['titre']) ?></strong>
          <small class="muted"><?= $c['parcours_numero'] ? 'P' . (int)$c['parcours_numero'] . ' · ' . e($parcours[(int)$c['parcours_numero']] ?? '') : 'Tronc commun' ?></small>
          <span class="cc-meta"><span><i class="fa fa-users"></i> <?= (int)$c['inscrits'] ?></span><span><i class="fa fa-list-check"></i> <?= (int)$c['devoirs'] ?></span><?php if ($c['a_corriger']): ?><span class="hot"><i class="fa fa-pen"></i> <?= (int)$c['a_corriger'] ?> à corriger</span><?php endif; ?></span>
        </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="grid-2">
      <section class="panel">
        <div class="panel-head"><h3>Copies à corriger</h3></div>
        <?php if (!$aCorriger): echo '<p class="muted">Aucune copie en attente.</p>'; else: ?>
        <ul class="rows">
          <?php foreach ($aCorriger as $r): ?>
            <li><a href="professeur.php?cours=<?= (int)$r['cid'] ?>&a=devoir&did=<?= (int)$r['did'] ?>"><span class="avatar sm"><?= e(initials($r)) ?></span><span class="grow"><strong><?= e(fullname($r)) ?></strong><small><?= e($r['code']) ?> · <?= e($r['titre']) ?></small></span><small class="muted"><?= fdate($r['remis_le'], true) ?></small></a></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </section>
      <section class="panel">
        <div class="panel-head"><h3>Prochaines échéances</h3></div>
        <?php if (!$echeances): echo '<p class="muted">Aucune échéance à venir.</p>'; else: ?>
        <ul class="rows">
          <?php foreach ($echeances as $d): ?>
            <li><a href="professeur.php?cours=<?= (int)$d['cid'] ?>&a=devoir&did=<?= (int)$d['id'] ?>"><span class="date-chip"><b><?= date('d', strtotime($d['date_limite'])) ?></b><?= e(mois(strtotime($d['date_limite']))) ?></span><span class="grow"><strong><?= e($d['titre']) ?></strong><small><?= e($d['code']) ?> · <?= $d['type'] === 'examen' ? 'Examen' : 'Devoir' ?></small></span></a></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </section>
    </div>
    <?php
    layout_end();
}

function course_page(array $c, string $tab): void
{
    $eleves = course_students($c['id']);
    $devoirs = all('SELECT d.*, (SELECT COUNT(*) FROM remises r WHERE r.devoir_id = d.id AND r.remis_le IS NOT NULL) remis,
        (SELECT COUNT(*) FROM remises r WHERE r.devoir_id = d.id AND r.note IS NOT NULL) notes FROM devoirs d WHERE d.cours_id = ? ORDER BY d.date_limite IS NULL, d.date_limite', [$c['id']]);
    $parcours = parcours_list();
    $sub = '<span class="tag">' . e($c['code']) . '</span> ' . ($c['parcours_numero'] ? 'P' . (int)$c['parcours_numero'] . ' · ' . e($parcours[(int)$c['parcours_numero']] ?? '') : 'Tronc commun') . ' · ' . e($c['semestre']) . ' · ' . (int)$c['credits'] . ' crédits';
    layout_start($c['titre'], 'cours-' . $c['id'], $sub);
    $tabs = ['fil' => ['fa-bullhorn', 'Fil du cours'], 'devoirs' => ['fa-list-check', 'Devoirs et examens'], 'notes' => ['fa-table', 'Carnet de notes'], 'etudiants' => ['fa-users', 'Étudiants (' . count($eleves) . ')']];
    echo '<nav class="tabs">';
    foreach ($tabs as $k => [$ic, $lab]) echo '<a class="' . ($tab === $k ? 'on' : '') . '" href="professeur.php?cours=' . (int)$c['id'] . '&t=' . $k . '"><i class="fa ' . $ic . '"></i>' . e($lab) . '</a>';
    echo '</nav>';

    if ($tab === 'devoirs'): ?>
      <div class="grid-2 wide-left">
        <section class="panel">
          <h3>Évaluations du cours</h3>
          <?php if (!$devoirs): echo empty_state('Aucun devoir ni examen. Créez la première évaluation.', 'fa-list-check'); else: ?>
          <ul class="rows">
            <?php foreach ($devoirs as $d): ?>
              <li><a href="professeur.php?cours=<?= (int)$c['id'] ?>&a=devoir&did=<?= (int)$d['id'] ?>">
                <span class="avatar sm <?= $d['type'] === 'examen' ? 'gold' : '' ?>"><i class="fa <?= $d['type'] === 'examen' ? 'fa-file-pen' : 'fa-list-check' ?>"></i></span>
                <span class="grow"><strong><?= e($d['titre']) ?></strong><small><?= $d['type'] === 'examen' ? 'Examen' : 'Devoir' ?> · sur <?= fnum($d['bareme']) ?> · coef. <?= fnum($d['coefficient']) ?><?= $d['date_limite'] ? ' · ' . fdate($d['date_limite'], true) : '' ?></small></span>
                <small class="muted"><?= $d['type'] === 'devoir' ? (int)$d['remis'] . ' remis · ' : '' ?><?= (int)$d['notes'] ?>/<?= count($eleves) ?> notés</small>
              </a></li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </section>
        <?php devoir_form($c); ?>
      </div>
    <?php elseif ($tab === 'notes'):
        gradebook($c, $eleves, $devoirs);
    elseif ($tab === 'etudiants'): ?>
      <section class="panel">
        <?php if (!$eleves): echo empty_state('Aucun étudiant inscrit. L\'administration gère les inscriptions.', 'fa-users'); else: ?>
        <div class="table-wrap"><table class="table">
          <thead><tr><th>Matricule</th><th>Étudiant</th><th>Email</th><th>Téléphone</th><th>Parcours</th><th>Moyenne</th></tr></thead>
          <tbody>
          <?php foreach ($eleves as $s): $avg = student_average($c['id'], (int)$s['id']); ?>
            <tr><td data-label="Matricule"><?= e($s['matricule'] ?: '—') ?></td><td data-label="Étudiant"><strong><?= e(official_name($s)) ?></strong></td><td data-label="Email"><a href="mailto:<?= e($s['email']) ?>"><?= e($s['email']) ?></a></td><td data-label="Téléphone"><?= e($s['telephone'] ?: '—') ?></td><td data-label="Parcours"><?= $s['parcours_numero'] ? '<span class="tag">P' . (int)$s['parcours_numero'] . '</span>' : '—' ?></td><td data-label="Moyenne"><?= $avg === null ? '<span class="muted">—</span>' : '<b>' . fnum($avg) . '</b>/20' ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
        <p class="btn-row"><a class="btn btn-line btn-sm" href="mailto:?bcc=<?= e(implode(',', array_column($eleves, 'email'))) ?>&subject=<?= rawurlencode($c['code'] . ', ' . $c['titre']) ?>"><i class="fa fa-envelope"></i><span>Écrire à tous les étudiants</span></a></p>
        <?php endif; ?>
      </section>
    <?php else:
        $res = all('SELECT r.*, u.prenom, u.nom FROM ressources r LEFT JOIN utilisateurs u ON u.id = r.auteur_id WHERE r.cours_id = ? ORDER BY r.created_at DESC', [$c['id']]); ?>
      <div class="grid-2 wide-left">
        <section class="panel">
          <h3>Publications</h3>
          <?php if ($c['description']): ?><p class="muted"><?= nl2br(e($c['description'])) ?></p><?php endif; ?>
          <?php if (!$res): echo empty_state('Rien n\'est encore publié. Annonces, supports et liens apparaîtront ici pour vos étudiants.', 'fa-bullhorn'); endif; ?>
          <?php foreach ($res as $r) feed_item($r, (int)$c['id']); ?>
        </section>
        <form method="post" class="panel form" action="professeur.php?cours=<?= (int)$c['id'] ?>&a=ressource">
          <?= csrf_field() ?>
          <h3><i class="fa fa-plus"></i> Publier</h3>
          <div class="fields">
            <div class="field full"><label for="r-type">Type</label><select id="r-type" name="type"><option value="annonce">Annonce</option><option value="document">Support de cours (lien vers le fichier)</option><option value="lien">Lien utile</option><option value="video">Vidéo</option></select></div>
            <div class="field full"><label for="r-titre">Titre *</label><input id="r-titre" name="titre" required></div>
            <div class="field full"><label for="r-url">Lien (facultatif)</label><input id="r-url" name="url" type="url" placeholder="https://"></div>
            <div class="field full"><label for="r-txt">Texte</label><textarea id="r-txt" name="contenu" rows="5"></textarea></div>
          </div>
          <button class="btn btn-dark btn-block"><i class="fa fa-paper-plane"></i><span>Publier pour les étudiants</span></button>
        </form>
      </div>
    <?php endif;
    layout_end();
}

function feed_item(array $r, int $cid): void
{
    $ic = ['annonce' => 'fa-bullhorn', 'document' => 'fa-file-lines', 'lien' => 'fa-link', 'video' => 'fa-circle-play'][$r['type']] ?? 'fa-bullhorn';
    ?>
    <article class="feed">
      <span class="avatar sm"><i class="fa <?= $ic ?>"></i></span>
      <div class="grow">
        <div class="feed-head"><strong><?= e($r['titre']) ?></strong>
          <form method="post" action="professeur.php?cours=<?= $cid ?>&a=ressource_del" data-confirm="Supprimer cette publication ?"><?= csrf_field() ?><input type="hidden" name="rid" value="<?= (int)$r['id'] ?>"><button class="icon-btn danger" title="Supprimer"><i class="fa fa-trash"></i></button></form>
        </div>
        <?php if ($r['contenu']): ?><p><?= nl2br(e($r['contenu'])) ?></p><?php endif; ?>
        <?php if ($r['url']): ?><a class="link" href="<?= e($r['url']) ?>" target="_blank" rel="noopener"><i class="fa fa-arrow-up-right-from-square"></i> <?= e(mb_strimwidth($r['url'], 0, 60, '…')) ?></a><?php endif; ?>
        <small class="muted"><?= e(ucfirst($r['type'])) ?> · <?= fdate($r['created_at'], true) ?></small>
      </div>
    </article>
    <?php
}

function devoir_form(array $c, ?array $d = null): void
{
    ?>
    <form method="post" class="panel form" action="professeur.php?cours=<?= (int)$c['id'] ?>&a=devoir">
      <?= csrf_field() ?><?php if ($d): ?><input type="hidden" name="did" value="<?= (int)$d['id'] ?>"><?php endif; ?>
      <h3><i class="fa <?= $d ? 'fa-pen' : 'fa-plus' ?>"></i> <?= $d ? 'Modifier l\'évaluation' : 'Nouvelle évaluation' ?></h3>
      <div class="fields">
        <div class="field full"><label for="d-type">Type</label><select id="d-type" name="type">
          <option value="devoir" <?= ($d['type'] ?? '') === 'devoir' ? 'selected' : '' ?>>Devoir à rendre en ligne</option>
          <option value="examen" <?= ($d['type'] ?? '') === 'examen' ? 'selected' : '' ?>>Examen ou note sur table</option></select></div>
        <div class="field full"><label for="d-titre">Titre *</label><input id="d-titre" name="titre" value="<?= e($d['titre'] ?? '') ?>" required></div>
        <div class="field full"><label for="d-cons">Consigne</label><textarea id="d-cons" name="consigne" rows="4"><?= e($d['consigne'] ?? '') ?></textarea></div>
        <div class="field full"><label for="d-dl">Date limite / date de l'examen</label><input id="d-dl" type="datetime-local" name="date_limite" value="<?= !empty($d['date_limite']) ? date('Y-m-d\TH:i', strtotime($d['date_limite'])) : '' ?>"></div>
        <div class="field"><label for="d-bar">Noté sur</label><input id="d-bar" type="number" step="0.5" min="1" name="bareme" value="<?= e(fnum_in($d['bareme'] ?? 20)) ?>"></div>
        <div class="field"><label for="d-coef">Coefficient</label><input id="d-coef" type="number" step="0.5" min="0.5" name="coefficient" value="<?= e(fnum_in($d['coefficient'] ?? 1)) ?>"></div>
      </div>
      <button class="btn btn-dark btn-block"><i class="fa fa-check"></i><span><?= $d ? 'Enregistrer' : 'Créer l\'évaluation' ?></span></button>
    </form>
    <?php
}

function devoir_page(array $c, int $did): void
{
    $d = one('SELECT * FROM devoirs WHERE id = ? AND cours_id = ?', [$did, $c['id']]);
    if (!$d) { flash('Évaluation introuvable.', 'err'); redirect('professeur.php?cours=' . $c['id'] . '&t=devoirs'); }
    $eleves = course_students($c['id']);
    $rem = [];
    foreach (all('SELECT * FROM remises WHERE devoir_id = ?', [$did]) as $r) $rem[(int)$r['apprenant_id']] = $r;
    $back = btn('professeur.php?cours=' . $c['id'] . '&t=devoirs', 'Retour au cours', 'fa-arrow-left', 'btn btn-line');
    layout_start($d['titre'], 'cours-' . $c['id'], '<span class="tag">' . e($c['code']) . '</span> ' . ($d['type'] === 'examen' ? 'Examen' : 'Devoir') . ' · noté sur ' . fnum($d['bareme']) . ' · coef. ' . fnum($d['coefficient']) . ($d['date_limite'] ? ' · échéance ' . fdate($d['date_limite'], true) : ''), $back);
    ?>
    <div class="grid-2 wide-left">
      <form method="post" class="panel" action="professeur.php?cours=<?= (int)$c['id'] ?>&a=notes">
        <?= csrf_field() ?><input type="hidden" name="did" value="<?= (int)$d['id'] ?>">
        <div class="panel-head"><h3><?= $d['type'] === 'examen' ? 'Saisie des notes' : 'Copies et corrections' ?></h3><button class="btn btn-dark btn-sm"><i class="fa fa-floppy-disk"></i><span>Enregistrer les notes</span></button></div>
        <?php if (!$eleves): echo empty_state('Aucun étudiant inscrit à ce cours.', 'fa-users'); else: ?>
        <div class="grading">
          <?php foreach ($eleves as $s): $r = $rem[(int)$s['id']] ?? null; ?>
            <div class="grade-row">
              <div class="grade-who"><span class="avatar sm"><?= e(initials($s)) ?></span><span><strong><?= e(fullname($s)) ?></strong>
                <?php if ($d['type'] === 'devoir'): ?>
                  <small><?= $r && $r['remis_le'] ? '<span class="ok-txt"><i class="fa fa-check"></i> Remis le ' . fdate($r['remis_le'], true) . '</span>' . ($d['date_limite'] && $r['remis_le'] > $d['date_limite'] ? ' <span class="ko-txt">(en retard)</span>' : '') : '<span class="muted">Pas encore remis</span>' ?></small>
                <?php endif; ?></span></div>
              <?php if ($r && ($r['texte'] || $r['lien'])): ?>
                <div class="copy"><?= $r['texte'] ? nl2br(e($r['texte'])) : '' ?><?php if ($r['lien']): ?><a class="link" href="<?= e($r['lien']) ?>" target="_blank" rel="noopener"><i class="fa fa-paperclip"></i> Pièce jointe / lien</a><?php endif; ?></div>
              <?php endif; ?>
              <div class="grade-in">
                <label>Note <input type="text" inputmode="decimal" name="note[<?= (int)$s['id'] ?>]" value="<?= $r && $r['note'] !== null ? e(fnum($r['note'])) : '' ?>" placeholder="—"> / <?= fnum($d['bareme']) ?></label>
                <input type="text" name="commentaire[<?= (int)$s['id'] ?>]" value="<?= e($r['commentaire'] ?? '') ?>" placeholder="Appréciation (facultatif)">
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="form-actions"><button class="btn btn-dark"><i class="fa fa-floppy-disk"></i><span>Enregistrer les notes</span></button></div>
        <?php endif; ?>
      </form>
      <div class="stack">
        <?php if ($d['consigne']): ?><section class="panel"><h3>Consigne</h3><p><?= nl2br(e($d['consigne'])) ?></p></section><?php endif; ?>
        <?php devoir_form($c, $d); ?>
        <section class="panel danger-zone"><h3>Supprimer</h3><p class="muted">Supprime aussi les copies et les notes associées.</p>
          <form method="post" action="professeur.php?cours=<?= (int)$c['id'] ?>&a=devoir_del" data-confirm="Supprimer cette évaluation, ses copies et ses notes ?"><?= csrf_field() ?><input type="hidden" name="did" value="<?= (int)$d['id'] ?>"><button class="btn btn-danger"><i class="fa fa-trash"></i><span>Supprimer l'évaluation</span></button></form>
        </section>
      </div>
    </div>
    <?php
    layout_end();
}

function gradebook(array $c, array $eleves, array $devoirs): void
{
    ?>
    <section class="panel">
      <div class="panel-head"><h3>Carnet de notes</h3><span class="muted small">Moyenne pondérée ramenée sur 20</span></div>
      <?php if (!$eleves || !$devoirs): echo empty_state('Le carnet se remplit dès qu\'il y a des étudiants inscrits et des évaluations.', 'fa-table'); else:
        $notes = [];
        foreach (all('SELECT r.devoir_id, r.apprenant_id, r.note FROM remises r JOIN devoirs d ON d.id = r.devoir_id WHERE d.cours_id = ?', [$c['id']]) as $r) $notes[$r['apprenant_id']][$r['devoir_id']] = $r['note']; ?>
      <div class="table-wrap"><table class="table gradebook">
        <thead><tr><th>Étudiant</th><?php foreach ($devoirs as $d): ?><th class="center"><a href="professeur.php?cours=<?= (int)$c['id'] ?>&a=devoir&did=<?= (int)$d['id'] ?>" title="<?= e($d['titre']) ?>"><?= e(mb_strimwidth($d['titre'], 0, 18, '…')) ?></a><small>/<?= fnum($d['bareme']) ?> · ×<?= fnum($d['coefficient']) ?></small></th><?php endforeach; ?><th class="center">Moyenne /20</th></tr></thead>
        <tbody>
        <?php foreach ($eleves as $s): $avg = student_average($c['id'], (int)$s['id']); ?>
          <tr><td data-label="Étudiant"><strong><?= e(fullname($s)) ?></strong></td>
            <?php foreach ($devoirs as $d): $n = $notes[$s['id']][$d['id']] ?? null; ?><td class="center" data-label="<?= e($d['titre']) ?>"><?= $n === null ? '<span class="muted">—</span>' : fnum($n) ?></td><?php endforeach; ?>
            <td class="center" data-label="Moyenne"><?= $avg === null ? '<span class="muted">—</span>' : '<b class="' . ($avg >= 10 ? 'ok-txt' : 'ko-txt') . '">' . fnum($avg) . '</b>' ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php endif; ?>
    </section>
    <?php
}
