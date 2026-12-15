<?php
/** Sujets de mémoire : dépôt (étudiant), validation (directeur), affectation et recours (administration). */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/academique.php';
require __DIR__ . '/inc/memoires.php';

$me = require_login(['admin', 'formateur', 'apprenant']);
$p = input('p');
if (is_post()) { csrf_check(); handle_post($me, (string)input('a')); }

if ($p === 'sujet') subject_page($me, (int)input('id'));
elseif ($me['role'] === 'apprenant') $p === 'repertoire' ? repertoire() : student_home($me);
elseif ($me['role'] === 'formateur') $p === 'repertoire' ? repertoire() : director_home($me);
elseif ($p === 'recours') admin_recours();
elseif ($p === 'calendrier') admin_calendar();
elseif ($p === 'directeurs') admin_directors();
elseif ($p === 'saisie') admin_entry([]);
elseif ($p === 'export') admin_export();
else admin_list();

/* ======================================================================
   Actions
   ====================================================================== */
function handle_post(array $me, string $a): void
{
    $role = $me['role'];
    $id = (int)input('id');

    /* ---------- Étudiant : dépôt ---------- */
    if ($role === 'apprenant' && in_array($a, ['deposer', 'soumettre', 'retirer'], true)) {
        $s = my_subject($me);
        if ($me['niveau'] !== 'M2') { flash('Le dépôt des sujets est réservé aux étudiants de Master 2.', 'err'); redirect('memoires.php'); }
        if (!etape_ouverte('DEPOT')) { flash('La période de dépôt des sujets est fermée.', 'err'); redirect('memoires.php'); }
        if ($s && $s['statut'] !== 'brouillon') { flash('Votre sujet est déjà soumis : il ne peut plus être modifié.', 'err'); redirect('memoires.php'); }
        if ($a === 'retirer') {
            if ($s) q("DELETE FROM sujets WHERE id = ? AND statut = 'brouillon'", [$s['id']]);
            flash('Brouillon supprimé.');
            redirect('memoires.php');
        }
        if ($a === 'soumettre') {
            if ($s) {
                q("UPDATE sujets SET statut = 'soumis', soumis_le = NOW() WHERE id = ?", [$s['id']]);
                log_action('Sujet de mémoire soumis', $s['numero']);
                flash('Votre sujet est soumis à la direction du GPE. Vous pouvez imprimer votre récépissé.');
            }
            redirect('memoires.php');
        }
        $errors = [];
        $d = sujet_saisie($errors);
        if ($errors) { $_SESSION['sujet_saisie'] = $_POST; flash(implode(' ', $errors), 'err'); redirect('memoires.php'); }
        if ($s) q('UPDATE sujets SET intitule = ?, laboratoire_id = ?, problematique = ?, directeur_souhaite = ? WHERE id = ?', array_merge(array_values($d), [$s['id']]));
        else sujet_creer((int)$me['id'], $d, 'brouillon', 'en_ligne');
        flash('Brouillon enregistré. Relisez-le, puis soumettez-le à la direction.');
        redirect('memoires.php');
    }

    /* ---------- Administration ---------- */
    if ($role === 'admin' && $a === 'saisir') {
        $errors = [];
        $d = sujet_saisie($errors);
        $uid = (int)input('etudiant_id');
        if (!val("SELECT id FROM utilisateurs WHERE id = ? AND role = 'apprenant'", [$uid])) $errors[] = 'Choisissez l\'étudiant.';
        elseif (val('SELECT id FROM sujets WHERE etudiant_id = ? AND annee_id = ?', [$uid, annee()['id']])) $errors[] = 'Cet étudiant a déjà un sujet cette année.';
        if ($errors) { admin_entry($errors); exit; }
        $sid = sujet_creer($uid, $d, 'soumis', 'secretariat');
        log_action('Sujet saisi au secrétariat', sujet($sid)['numero']);
        flash('Sujet enregistré. Vous pouvez affecter un directeur.');
        redirect("memoires.php?p=sujet&id={$sid}");
    }
    if ($role === 'admin' && $a === 'etape') {
        $code = (string)input('code');
        $d1 = input('date_debut') ?: null; $d2 = input('date_fin') ?: null;
        foreach ([$d1, $d2] as $d) if ($d !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) { flash('Date invalide.', 'err'); redirect('memoires.php?p=calendrier'); }
        if ($d1 && $d2 && $d2 < $d1) flash('La date de fin précède la date de début.', 'err');
        else {
            q('UPDATE etapes_memoire SET date_debut = ?, date_fin = ?, ouverte = ? WHERE code = ?', [$d1, $d2, input('ouverte') === '1' ? 1 : 0, $code]);
            log_action('Calendrier des mémoires modifié', $code);
            flash('Étape enregistrée.');
        }
        redirect('memoires.php?p=calendrier');
    }
    if ($role === 'admin' && $a === 'liste-definitive') {
        $n = q("UPDATE sujets SET statut = 'definitif' WHERE annee_id = ? AND statut IN ('valide', 'modifie')", [annee()['id']])->rowCount();
        log_action('Liste définitive des mémoires', "{$n} sujet(s)");
        flash($n ? "{$n} sujet(s) passés en « Définitif »." : 'Aucun sujet validé à rendre définitif.', $n ? 'ok' : 'err');
        redirect('memoires.php');
    }

    /* ---------- Actions sur un sujet ---------- */
    $s = sujet($id);
    if (!$s || !sujet_visible($s, $me)) { flash('Ce sujet n\'existe pas ou ne vous est pas attribué.', 'err'); redirect('memoires.php'); }
    $back = "memoires.php?p=sujet&id={$id}";

    if ($a === 'message') {
        $txt = (string)input('contenu');
        if (!$s['directeur_id'] && $role !== 'admin') flash('La discussion s\'ouvre dès qu\'un directeur est affecté.', 'err');
        elseif ($txt !== '') { q('INSERT INTO sujets_messages (sujet_id, auteur_id, contenu) VALUES (?, ?, ?)', [$id, $me['id'], $txt]); flash('Message envoyé.'); }
        redirect($back . '#discussion');
    }

    if ($role === 'apprenant' && $a === 'recours') {
        if (!etape_ouverte('RECOURS')) flash('La période des recours est fermée.', 'err');
        elseif (!$s['directeur_id'] || !in_array($s['statut'], ['affecte', 'valide', 'modifie'], true)) flash('Un recours n\'est possible qu\'après l\'affectation d\'un directeur.', 'err');
        elseif (!isset(MOTIFS_RECOURS[input('motif')]) || mb_strlen((string)input('demarches')) < 10) flash('Indiquez le motif et les démarches déjà faites auprès du directeur.', 'err');
        else {
            open_appeal($s, 'etudiant', (string)input('motif'), (string)input('demarches'), input('directeur_suggere') ?: null);
            flash('Recours transmis à la direction du GPE.');
        }
        redirect($back);
    }

    if ($role === 'formateur' && $a === 'valider') {
        if (!in_array($s['statut'], ['affecte', 'valide', 'modifie'], true)) { flash('Ce sujet ne peut pas être validé dans son état actuel.', 'err'); redirect($back); }
        if (!etape_ouverte('VALIDATION')) { flash('La période de validation est fermée.', 'err'); redirect($back); }
        $mod = input('decision') === 'modifie';
        $titre = $mod ? preg_replace('/\s+/u', ' ', (string)input('intitule_definitif')) : $s['intitule'];
        if ($mod && (mb_strlen($titre) < 10 || mb_strlen($titre) > 500)) { flash('Saisissez l\'intitulé reformulé (10 à 500 caractères).', 'err'); redirect($back); }
        q('UPDATE sujets SET statut = ?, intitule_definitif = ?, observations = ?, encadreur = ?, valide_le = NOW() WHERE id = ?', [$mod ? 'modifie' : 'valide', $titre, input('observations') ?: null, input('encadreur') ?: null, $id]);
        log_action('Sujet validé', $s['numero'] . ($mod ? ' (intitulé modifié)' : ''));
        flash('Validation enregistrée. L\'étudiant voit votre décision dans son espace.');
        redirect($back);
    }
    if ($role === 'formateur' && $a === 'indisponible') {
        if ($s['statut'] !== 'affecte') flash('Vous ne pouvez signaler une indisponibilité qu\'avant la validation du sujet.', 'err');
        else { open_appeal($s, 'directeur', 'refus', (string)input('demarches'), null); flash('La direction du GPE est informée et désignera un autre directeur.'); redirect('memoires.php'); }
        redirect($back);
    }

    if ($role === 'admin') {
        $dir = (int)input('directeur_id');
        $dirOk = $dir && val("SELECT id FROM utilisateurs WHERE id = ? AND role = 'formateur' AND actif = 1", [$dir]);
        if ($a === 'affecter') {
            if ($s['statut'] === 'brouillon') flash('L\'étudiant n\'a pas encore soumis ce sujet.', 'err');
            elseif ($s['statut'] === 'recours') flash('Traitez d\'abord le recours en cours.', 'err');
            elseif (!$dirOk) flash('Choisissez un directeur.', 'err');
            else { assign_director($s, $dir); flash('Directeur affecté.'); }
        } elseif ($a === 'decider-recours') {
            $r = one("SELECT * FROM sujets_recours WHERE sujet_id = ? AND statut = 'attente' ORDER BY id DESC LIMIT 1", [$id]);
            $ok = input('decision') === 'accepte';
            if (!$r) flash('Aucun recours en attente.', 'err');
            elseif ($ok && (!$dirOk || $dir === (int)$s['directeur_id'])) flash('Choisissez un nouveau directeur pour accepter le recours.', 'err');
            elseif (!$ok && input('motivation') === '') flash('Motivez le rejet du recours.', 'err');
            else {
                q('UPDATE sujets_recours SET statut = ?, nouveau_directeur_id = ?, motivation = ?, decide_le = NOW() WHERE id = ?', [$ok ? 'accepte' : 'rejete', $ok ? $dir : null, input('motivation') ?: null, $r['id']]);
                if ($ok) assign_director($s, $dir);
                else q('UPDATE sujets SET statut = ? WHERE id = ?', [$s['valide_le'] ? ($s['intitule_definitif'] !== $s['intitule'] ? 'modifie' : 'valide') : 'affecte', $id]);
                log_action($ok ? 'Recours accepté' : 'Recours rejeté', $s['numero']);
                flash($ok ? 'Recours accepté : le nouveau directeur est affecté.' : 'Recours rejeté.');
            }
        } elseif ($a === 'corriger') {
            $errors = [];
            $d = sujet_saisie($errors);
            if ($errors) flash(implode(' ', $errors), 'err');
            else { q('UPDATE sujets SET intitule = ?, laboratoire_id = ?, problematique = ?, directeur_souhaite = ? WHERE id = ?', array_merge(array_values($d), [$id])); log_action('Sujet corrigé', $s['numero']); flash('Sujet corrigé.'); }
        } elseif ($a === 'supprimer') {
            q('DELETE FROM sujets WHERE id = ?', [$id]);
            log_action('Sujet supprimé', $s['numero'] . ' · ' . $s['intitule']);
            flash('Sujet supprimé.');
            redirect('memoires.php');
        }
        redirect($back);
    }
    redirect('memoires.php');
}

function open_appeal(array $s, string $auteur, string $motif, string $txt, ?string $suggere): void
{
    q('INSERT INTO sujets_recours (sujet_id, directeur_actuel_id, auteur, motif, demarches, directeur_suggere) VALUES (?, ?, ?, ?, ?, ?)', [$s['id'], $s['directeur_id'], $auteur, $motif, $txt, $suggere]);
    q("UPDATE sujets SET statut = 'recours' WHERE id = ?", [$s['id']]);
    log_action($auteur === 'etudiant' ? 'Recours déposé' : 'Indisponibilité signalée', $s['numero']);
}
/** Un nouveau directeur doit valider à son tour : la validation précédente est effacée. */
function assign_director(array $s, int $dir): void
{
    q("UPDATE sujets SET directeur_id = ?, statut = 'affecte', affecte_le = NOW(), intitule_definitif = NULL, observations = NULL, encadreur = NULL, valide_le = NULL WHERE id = ?", [$dir, $s['id']]);
    log_action('Directeur affecté', $s['numero']);
}
function my_subject(array $me): ?array
{
    return one(SUJET_SELECT . ' WHERE s.etudiant_id = ? AND s.annee_id = ?', [$me['id'], annee()['id']]);
}

/* ======================================================================
   Étudiant
   ====================================================================== */
function student_home(array $me): void
{
    $s = my_subject($me);
    if ($s && $s['statut'] !== 'brouillon') { subject_page($me, (int)$s['id']); return; }
    $open = etape_ouverte('DEPOT') && $me['niveau'] === 'M2';
    $v = $_SESSION['sujet_saisie'] ?? $s ?? [];
    unset($_SESSION['sujet_saisie']);
    layout_start('Mon mémoire', 'memoires', 'Dépôt du sujet, directeur et validation, année ' . e(annee()['libelle']) . '.', btn('memoires.php?p=repertoire', 'Répertoire des sujets', 'fa-book', 'btn btn-line'));
    calendar_strip();
    if ($me['niveau'] !== 'M2') echo '<section class="panel">' . empty_state('Le mémoire concerne le Master 2. Vous pourrez déposer votre sujet l\'an prochain.', 'fa-book-open') . '</section>';
    elseif (!$open && !$s) echo '<section class="panel">' . empty_state('Le dépôt des sujets n\'est pas ouvert. La direction du GPE annoncera les dates.', 'fa-calendar-days') . '</section>';
    else {
        echo '<div class="grid-2 wide-left"><form method="post" class="panel form" action="memoires.php?a=deposer">' . csrf_field() . '<div class="panel-head"><h3>' . ($s ? 'Mon brouillon' : 'Déposer mon sujet') . '</h3>' . ($s ? badge('Brouillon', 'mute') : '') . '</div>';
        subject_fields($v, !$open);
        if ($open) echo '<button class="btn btn-line">Enregistrer le brouillon</button>';
        echo '</form><div class="stack"><section class="panel"><h3>Soumettre</h3><p class="muted">Enregistrez d\'abord votre brouillon. Après la soumission, le sujet ne peut plus être modifié.</p>';
        if ($s && $open) echo '<form method="post" action="memoires.php?a=soumettre" data-confirm="Soumettre définitivement votre sujet ?">' . csrf_field() . '<button class="btn btn-dark btn-block">Soumettre à la direction</button></form><form method="post" action="memoires.php?a=retirer" class="btn-row" data-confirm="Supprimer ce brouillon ?">' . csrf_field() . '<button class="btn btn-line btn-sm">Supprimer le brouillon</button></form>';
        echo '</section></div></div>';
    }
    layout_end();
}

function subject_fields(array $v, bool $ro = false): void
{
    $d = $ro ? ' disabled' : '';
    ?>
    <div class="fields one">
      <div class="field"><label for="s-int">Intitulé du sujet *</label><textarea id="s-int" name="intitule" rows="2" maxlength="500" required<?= $d ?>><?= e($v['intitule'] ?? '') ?></textarea></div>
      <div class="field"><label for="s-lab">Laboratoire de rattachement *</label><select id="s-lab" name="laboratoire_id" required<?= $d ?>><?php foreach (labos_options() as $k => $l): ?><option value="<?= e($k) ?>" <?= (string)($v['laboratoire_id'] ?? '') === (string)$k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="s-pb">Problématique *</label><textarea id="s-pb" name="problematique" rows="8" required<?= $d ?>><?= e($v['problematique'] ?? '') ?></textarea></div>
      <div class="field"><label for="s-dir">Directeur souhaité (facultatif)</label><input id="s-dir" name="directeur_souhaite" maxlength="255" value="<?= e($v['directeur_souhaite'] ?? '') ?>"<?= $d ?>></div>
    </div>
    <?php
}

function calendar_strip(): void
{
    echo '<ol class="steps">';
    foreach (etapes() as $e) {
        $on = etape_active($e);
        echo '<li class="' . ($on ? 'on' : '') . '"><b>' . (int)$e['ordre'] . '. ' . e($e['intitule']) . '</b><small>' . ($e['date_debut'] || $e['date_fin'] ? trim(($e['date_debut'] ? 'du ' . fdate($e['date_debut']) : '') . ($e['date_fin'] ? ' au ' . fdate($e['date_fin']) : '')) : ($on ? '' : 'Dates à venir')) . '</small><small>' . ($on ? 'Ouvert' : 'Fermé') . '</small></li>';
    }
    echo '</ol>';
}

/** Répertoire : sujets validés, sans le nom des étudiants. */
function repertoire(): void
{
    $q = (string)input('q');
    $rows = all(SUJET_SELECT . " WHERE s.statut IN ('valide', 'modifie', 'definitif') AND (s.intitule LIKE ? OR s.intitule_definitif LIKE ? OR l.nom_fr LIKE ?) ORDER BY a.libelle DESC, s.id DESC LIMIT 200", array_fill(0, 3, "%{$q}%"));
    layout_start('Répertoire des sujets', 'memoires', 'Sujets de mémoire déjà validés au GPE. Vérifiez que le vôtre est original.', btn('memoires.php', 'Retour', 'fa-arrow-left', 'btn btn-line'));
    echo '<form class="toolbar" method="get"><input type="hidden" name="p" value="repertoire"><label class="search"><i class="fa fa-magnifying-glass"></i><input type="search" name="q" value="' . e($q) . '" placeholder="Mot du titre, laboratoire…" aria-label="Rechercher"></label><button class="btn btn-line">Rechercher</button></form>';
    if (!$rows) echo '<section class="panel">' . empty_state('Aucun sujet validé ne correspond.', 'fa-book') . '</section>';
    else {
        echo '<div class="table-wrap"><table class="table"><thead><tr><th>Sujet</th><th>Laboratoire</th><th>Directeur</th><th>Année</th></tr></thead><tbody>';
        foreach ($rows as $s) echo '<tr><td data-label="Sujet">' . e(sujet_titre($s)) . '</td><td data-label="Laboratoire">' . e($s['laboratoire'] ?? '—') . '</td><td data-label="Directeur">' . e($s['directeur'] ?: '—') . '</td><td data-label="Année">' . e($s['annee']) . '</td></tr>';
        echo '</tbody></table></div>';
    }
    layout_end();
}

/* ======================================================================
   Directeur de mémoire
   ====================================================================== */
function director_home(array $me): void
{
    $rows = all(SUJET_SELECT . " WHERE s.directeur_id = ? AND s.statut <> 'brouillon' ORDER BY s.statut = 'affecte' DESC, s.id DESC", [$me['id']]);
    layout_start('Mémoires dirigés', 'memoires', 'Les sujets que la direction du GPE vous a confiés.', btn('memoires.php?p=repertoire', 'Répertoire des sujets', 'fa-book', 'btn btn-line'));
    calendar_strip();
    echo '<section class="panel">';
    if (!$rows) echo empty_state('Aucun mémoire ne vous est confié pour le moment.', 'fa-book');
    else subject_rows($rows);
    echo '</section>';
    layout_end();
}
function subject_rows(array $rows): void
{
    echo '<ul class="rows">';
    foreach ($rows as $s) echo '<li><a href="memoires.php?p=sujet&id=' . (int)$s['id'] . '"><span class="grow"><strong class="wrap">' . e(sujet_titre($s)) . '</strong><small>' . e(official_name($s)) . ' · ' . e($s['annee']) . '</small></span>' . badge(...STATUTS_SUJET[$s['statut']]) . '</a></li>';
    echo '</ul>';
}

/* ======================================================================
   Fiche d'un sujet (tous les rôles)
   ====================================================================== */
function subject_page(array $me, int $id): void
{
    $s = sujet($id);
    if (!$s || !sujet_visible($s, $me)) { flash('Ce sujet n\'existe pas ou ne vous est pas attribué.', 'err'); redirect('memoires.php'); }
    q('UPDATE sujets_messages SET lu = 1 WHERE sujet_id = ? AND COALESCE(auteur_id, 0) <> ?', [$id, $me['id']]);
    $role = $me['role'];
    $recours = sujet_recours($id);
    $pending = array_values(array_filter($recours, fn($r) => $r['statut'] === 'attente'))[0] ?? null;
    $msgs = all('SELECT m.*, u.prenom, u.nom, u.role FROM sujets_messages m LEFT JOIN utilisateurs u ON u.id = m.auteur_id WHERE m.sujet_id = ? ORDER BY m.id', [$id]);
    $acts = ($role === 'apprenant' ? btn('memoires.php?p=repertoire', 'Répertoire', 'fa-book', 'btn btn-line') : btn('memoires.php', 'Retour', 'fa-arrow-left', 'btn btn-line'))
        . ($s['statut'] !== 'brouillon' ? btn("imprimer.php?doc=recepisse&id={$id}", 'Récépissé', 'fa-print', 'btn btn-line') : '')
        . ($s['valide_le'] ? btn("imprimer.php?doc=validation&id={$id}", 'Fiche de validation', 'fa-print', 'btn btn-line') : '');
    layout_start($role === 'apprenant' ? 'Mon mémoire' : 'Sujet ' . $s['numero'], 'memoires', e($role === 'apprenant' ? $s['numero'] : official_name($s)), $acts);
    if ($role === 'apprenant') calendar_strip();
    ?>
    <div class="grid-2 wide-left">
      <div class="stack">
        <section class="panel">
          <div class="panel-head"><h3 class="wrap"><?= e(sujet_titre($s)) ?></h3><?= badge(...STATUTS_SUJET[$s['statut']]) ?></div>
          <?php if ($s['intitule_definitif'] && $s['intitule_definitif'] !== $s['intitule']): ?><p class="muted small">Intitulé déposé : <?= e($s['intitule']) ?></p><?php endif; ?>
          <dl class="dl">
            <dt>Étudiant</dt><dd><?= e(official_name($s)) ?><?= $s['matricule'] ? ' · ' . e($s['matricule']) : '' ?></dd>
            <dt>Parcours</dt><dd><?= $s['parcours_numero'] ? 'P' . (int)$s['parcours_numero'] . ' · ' . e(parcours_list()[(int)$s['parcours_numero']] ?? '') : '—' ?></dd>
            <dt>Laboratoire</dt><dd><?= e($s['laboratoire'] ?? '—') ?></dd>
            <dt>Problématique</dt><dd><?= nl2br(e($s['problematique'])) ?></dd>
            <?php if ($s['directeur_souhaite']): ?><dt>Directeur souhaité</dt><dd><?= e($s['directeur_souhaite']) ?></dd><?php endif; ?>
            <dt>Directeur</dt><dd><?= e($s['directeur'] ?: 'En attente d\'affectation') ?></dd>
            <?php if ($s['encadreur']): ?><dt>Encadreur</dt><dd><?= e($s['encadreur']) ?></dd><?php endif; ?>
            <?php if ($s['observations']): ?><dt>Observations du directeur</dt><dd><?= nl2br(e($s['observations'])) ?></dd><?php endif; ?>
            <dt>Soumis le</dt><dd><?= fdate($s['soumis_le'], true) ?><?= $s['origine'] === 'secretariat' ? ' au secrétariat' : '' ?></dd>
          </dl>
        </section>
        <?php if ($role === 'admin' && ($near = sujets_proches(sujet_titre($s), $id))): ?>
        <section class="panel"><h3>Sujets proches</h3><ul class="rows compact"><?php foreach ($near as [$pc, $n]): ?><li><a href="memoires.php?p=sujet&id=<?= (int)$n['id'] ?>"><span class="grow"><strong class="wrap"><?= e(sujet_titre($n)) ?></strong><small><?= e(official_name($n)) ?> · <?= e($n['annee']) ?></small></span><b class="ko-txt"><?= $pc ?> %</b></a></li><?php endforeach; ?></ul><p class="muted small">Part de mots communs dans les intitulés.</p></section>
        <?php endif; ?>
        <section class="panel" id="discussion"><h3>Discussion</h3>
          <?php if (!$msgs): ?><p class="muted"><?= $s['directeur_id'] ? 'Aucun message pour le moment.' : 'La discussion s\'ouvre dès qu\'un directeur est affecté.' ?></p><?php endif; ?>
          <?php foreach ($msgs as $m): ?><div class="msg<?= (int)$m['auteur_id'] === (int)$me['id'] ? ' mine' : '' ?>"><p><?= nl2br(e($m['contenu'])) ?></p><small><?= e($m['nom'] ? fullname($m) : 'Compte supprimé') ?> · <?= fdate($m['created_at'], true) ?></small></div><?php endforeach; ?>
          <?php if ($s['directeur_id'] || $role === 'admin'): ?><form method="post" class="note-form" action="memoires.php?a=message&id=<?= $id ?>"><?= csrf_field() ?><textarea name="contenu" rows="3" required placeholder="Votre message" aria-label="Votre message"></textarea><button class="btn btn-line btn-sm">Envoyer</button></form><?php endif; ?>
        </section>
      </div>
      <div class="stack">
        <?php
        if ($role === 'admin') admin_panels($s, $pending);
        if ($role === 'formateur') director_panels($s);
        if ($role === 'apprenant') student_panels($s);
        if ($recours): ?>
        <section class="panel"><h3>Recours</h3>
          <?php foreach ($recours as $r): ?><div class="feed"><div class="grow"><div class="feed-head"><strong><?= $r['auteur'] === 'directeur' ? 'Indisponibilité signalée par le directeur' : e(MOTIFS_RECOURS[$r['motif']]) ?></strong><?= badge(...STATUTS_RECOURS[$r['statut']]) ?></div>
            <?php if ($r['demarches']): ?><p><?= nl2br(e($r['demarches'])) ?></p><?php endif; ?>
            <?php if ($r['directeur_suggere']): ?><p class="small">Directeur suggéré : <?= e($r['directeur_suggere']) ?></p><?php endif; ?>
            <?php if ($r['nouveau']): ?><p class="small">Nouveau directeur : <?= e($r['nouveau']) ?></p><?php endif; ?>
            <?php if ($r['motivation']): ?><p class="small">Décision : <?= nl2br(e($r['motivation'])) ?></p><?php endif; ?>
            <small class="muted"><?= fdate($r['created_at'], true) ?> · directeur : <?= e($r['actuel'] ?: '—') ?></small></div></div><?php endforeach; ?>
        </section><?php endif; ?>
      </div>
    </div>
    <?php
    layout_end();
}

function director_select(?int $current, string $label): void
{
    $load = array_column(all("SELECT directeur_id, COUNT(*) n FROM sujets WHERE annee_id = ? AND directeur_id IS NOT NULL GROUP BY directeur_id", [annee()['id']]), 'n', 'directeur_id');
    echo '<div class="field"><label for="dir">' . e($label) . '</label><select id="dir" name="directeur_id"><option value="">— Choisir —</option>';
    foreach (all("SELECT id, prenom, nom, grade, specialite FROM utilisateurs WHERE role = 'formateur' AND actif = 1 ORDER BY nom") as $p)
        echo '<option value="' . (int)$p['id'] . '"' . ($current === (int)$p['id'] ? ' selected' : '') . '>' . e(trim($p['grade'] . ' ' . fullname($p)) . ($p['specialite'] ? ' · ' . $p['specialite'] : '') . ' (' . (int)($load[$p['id']] ?? 0) . ')') . '</option>';
    echo '</select></div><p class="muted small">Entre parenthèses : mémoires déjà dirigés cette année.</p>';
}

function admin_panels(array $s, ?array $pending): void
{
    $id = (int)$s['id'];
    if ($pending): ?>
      <section class="panel accent"><h3>Décider du recours</h3>
        <form method="post" class="form" action="memoires.php?a=decider-recours&id=<?= $id ?>"><?= csrf_field() ?><div class="fields one"><?php director_select(null, 'Nouveau directeur (si accepté)'); ?><div class="field"><label for="mot">Motivation</label><textarea id="mot" name="motivation" rows="3"></textarea></div></div>
        <div class="btn-row"><button class="btn btn-dark btn-sm" name="decision" value="accepte">Accepter</button><button class="btn btn-line btn-sm" name="decision" value="rejete">Rejeter</button></div></form></section>
    <?php elseif ($s['statut'] !== 'brouillon'): ?>
      <section class="panel accent"><h3><?= $s['directeur_id'] ? 'Changer de directeur' : 'Affecter un directeur' ?></h3>
        <form method="post" class="form" action="memoires.php?a=affecter&id=<?= $id ?>" <?= $s['valide_le'] ? 'data-confirm="La validation actuelle sera effacée. Continuer ?"' : '' ?>><?= csrf_field() ?><div class="fields one"><?php director_select((int)$s['directeur_id'] ?: null, 'Directeur'); ?></div><button class="btn btn-dark btn-block">Affecter</button></form></section>
    <?php endif; ?>
    <details class="panel"><summary>Corriger le sujet</summary><form method="post" class="form" action="memoires.php?a=corriger&id=<?= $id ?>"><?= csrf_field() ?><?php subject_fields($s); ?><button class="btn btn-line">Enregistrer</button></form></details>
    <details class="panel"><summary>Supprimer le sujet</summary><p class="muted">Supprime aussi ses recours et sa discussion. Cette action est définitive.</p><form method="post" action="memoires.php?a=supprimer&id=<?= $id ?>" data-confirm="Supprimer définitivement ce sujet ?"><?= csrf_field() ?><button class="btn btn-danger">Supprimer</button></form></details>
    <?php
}

function director_panels(array $s): void
{
    $id = (int)$s['id'];
    if (in_array($s['statut'], ['affecte', 'valide', 'modifie'], true)): ?>
      <section class="panel accent"><h3>Validation du sujet</h3>
      <?php if (!etape_ouverte('VALIDATION')): ?><p class="muted">La période de validation est fermée pour le moment.</p><?php else: ?>
        <form method="post" class="form" action="memoires.php?a=valider&id=<?= $id ?>"><?= csrf_field() ?><div class="fields one">
          <label class="check"><input type="radio" name="decision" value="valide" <?= $s['statut'] !== 'modifie' ? 'checked' : '' ?>> <span>Valider l'intitulé tel quel</span></label>
          <label class="check"><input type="radio" name="decision" value="modifie" <?= $s['statut'] === 'modifie' ? 'checked' : '' ?>> <span>Valider avec l'intitulé reformulé ci-dessous</span></label>
          <div class="field"><label for="idf">Intitulé reformulé</label><textarea id="idf" name="intitule_definitif" rows="3" maxlength="500"><?= e(sujet_titre($s)) ?></textarea></div>
          <div class="field"><label for="enc">Encadreur (facultatif)</label><input id="enc" name="encadreur" maxlength="255" value="<?= e($s['encadreur']) ?>"></div>
          <div class="field"><label for="obs">Observations</label><textarea id="obs" name="observations" rows="3"><?= e($s['observations']) ?></textarea></div>
        </div><button class="btn btn-dark btn-block">Enregistrer ma décision</button></form>
      <?php endif; ?></section>
      <?php if ($s['statut'] === 'affecte'): ?><details class="panel"><summary>Je ne suis pas disponible</summary><form method="post" class="form" action="memoires.php?a=indisponible&id=<?= $id ?>" data-confirm="Signaler votre indisponibilité à la direction ?"><?= csrf_field() ?><div class="fields one"><div class="field"><label for="ind">Précision (facultatif)</label><textarea id="ind" name="demarches" rows="3"></textarea></div></div><button class="btn btn-line">Signaler mon indisponibilité</button></form></details><?php endif; ?>
    <?php endif;
}

function student_panels(array $s): void
{
    $txt = ['soumis' => 'Votre sujet est entre les mains de la direction, qui va désigner votre directeur.', 'affecte' => 'Votre directeur est désigné. Il doit maintenant valider votre sujet.', 'valide' => 'Votre directeur a validé votre sujet.', 'modifie' => 'Votre directeur a validé votre sujet avec un nouvel intitulé.', 'recours' => 'La direction examine le recours.', 'definitif' => 'Votre sujet figure sur la liste définitive.'];
    echo '<section class="panel accent"><h3>Où en est mon sujet ?</h3><p>' . e($txt[$s['statut']] ?? '') . '</p>' . ($s['directeur_email'] ? '<p class="small">Votre directeur : <a href="mailto:' . e($s['directeur_email']) . '">' . e($s['directeur_email']) . '</a></p>' : '') . '</section>';
    if ($s['directeur_id'] && in_array($s['statut'], ['affecte', 'valide', 'modifie'], true) && etape_ouverte('RECOURS')): ?>
      <details class="panel"><summary>Introduire un recours</summary><form method="post" class="form" action="memoires.php?a=recours&id=<?= (int)$s['id'] ?>" data-confirm="Transmettre ce recours à la direction ?"><?= csrf_field() ?><div class="fields one">
        <div class="field"><label for="rm">Motif</label><select id="rm" name="motif"><?php foreach (MOTIFS_RECOURS as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="rd">Démarches déjà faites auprès du directeur *</label><textarea id="rd" name="demarches" rows="4" required></textarea></div>
        <div class="field"><label for="rs">Directeur suggéré (facultatif)</label><input id="rs" name="directeur_suggere" maxlength="255"></div>
      </div><button class="btn btn-line">Transmettre le recours</button></form></details>
    <?php endif;
}

/* ======================================================================
   Administration
   ====================================================================== */
function admin_tabs(string $on): void
{
    $n = (int)val("SELECT COUNT(*) FROM sujets_recours WHERE statut = 'attente'");
    echo '<nav class="tabs">';
    foreach (['' => 'Sujets', 'recours' => 'Recours' . ($n ? " ({$n})" : ''), 'directeurs' => 'Directeurs', 'calendrier' => 'Calendrier'] as $k => $l) echo '<a class="' . ($on === $k ? 'on' : '') . '" href="memoires.php' . ($k ? '?p=' . $k : '') . '">' . e($l) . '</a>';
    echo '</nav>';
}

function admin_filtered(): array
{
    $w = ["s.statut <> 'brouillon'"]; $args = [];
    $an = input('annee') === '' ? (int)annee()['id'] : (int)input('annee');
    if ($an) { $w[] = 's.annee_id = ?'; $args[] = $an; }
    if (isset(STATUTS_SUJET[input('statut')])) { $w[] = 's.statut = ?'; $args[] = input('statut'); }
    if ((int)input('parcours')) { $w[] = 'u.parcours_numero = ?'; $args[] = (int)input('parcours'); }
    if (input('q') !== '') { $w[] = "(s.intitule LIKE ? OR s.intitule_definitif LIKE ? OR s.numero LIKE ? OR u.nom LIKE ? OR u.postnom LIKE ? OR u.prenom LIKE ? OR u.matricule LIKE ? OR d.nom LIKE ?)"; $args = array_merge($args, array_fill(0, 8, '%' . input('q') . '%')); }
    return all(SUJET_SELECT . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY u.nom, u.postnom, u.prenom', $args);
}

function admin_list(): void
{
    $rows = admin_filtered();
    $qs = http_build_query(array_intersect_key($_GET, array_flip(['annee', 'statut', 'parcours', 'q'])));
    layout_start('Sujets de mémoire', 'memoires', 'Dépôts, directeurs et validations du Master 2.', btn('memoires.php?p=export&' . $qs, 'Exporter CSV', 'fa-file-csv', 'btn btn-line') . btn('imprimer.php?doc=affectation', 'Liste à afficher', 'fa-print', 'btn btn-line') . btn('memoires.php?p=saisie', 'Saisir une fiche', 'fa-plus', 'btn btn-dark'));
    admin_tabs('');
    $sel = fn($v, $k) => (string)$v === (string)$k ? ' selected' : '';
    echo '<form class="toolbar" method="get"><label class="search"><i class="fa fa-magnifying-glass"></i><input type="search" name="q" value="' . e(input('q')) . '" placeholder="Titre, nom, matricule…" aria-label="Rechercher"></label><select name="annee" aria-label="Année" onchange="this.form.submit()">';
    foreach (all('SELECT id, libelle FROM annees ORDER BY libelle DESC') as $a) echo '<option value="' . (int)$a['id'] . '"' . $sel(input('annee', annee()['id']), $a['id']) . '>' . e($a['libelle']) . '</option>';
    echo '</select><select name="statut" aria-label="Statut" onchange="this.form.submit()"><option value="">Tous les statuts</option>';
    foreach (STATUTS_SUJET as $k => [$l]) if ($k !== 'brouillon') echo '<option value="' . $k . '"' . $sel(input('statut'), $k) . '>' . e($l) . '</option>';
    echo '</select><select name="parcours" aria-label="Parcours" onchange="this.form.submit()"><option value="">Tous les parcours</option>';
    foreach (parcours_list() as $k => $l) echo '<option value="' . $k . '"' . $sel(input('parcours'), $k) . '>P' . $k . ' · ' . e($l) . '</option>';
    echo '</select><button class="btn btn-line">Filtrer</button><span class="count">' . count($rows) . ' sujet' . (count($rows) > 1 ? 's' : '') . '</span></form>';
    if (!$rows) echo '<section class="panel">' . empty_state('Aucun sujet pour ces critères. Ouvrez l\'étape « Dépôt des sujets » dans le calendrier pour que les étudiants de Master 2 puissent déposer.', 'fa-book') . '</section>';
    else {
        echo '<div class="table-wrap"><table class="table"><thead><tr><th>N°</th><th>Étudiant</th><th>Sujet</th><th>Directeur</th><th>Statut</th></tr></thead><tbody>';
        foreach ($rows as $s) echo '<tr data-href="memoires.php?p=sujet&id=' . (int)$s['id'] . '"><td data-label="N°" class="nowrap"><a href="memoires.php?p=sujet&id=' . (int)$s['id'] . '">' . e($s['numero']) . '</a></td><td data-label="Étudiant"><strong>' . e(official_name($s)) . '</strong>' . ($s['parcours_numero'] ? ' <small class="muted">P' . (int)$s['parcours_numero'] . '</small>' : '') . '</td><td data-label="Sujet">' . e(mb_strimwidth(sujet_titre($s), 0, 110, '…')) . '</td><td data-label="Directeur">' . e($s['directeur'] ?: '—') . '</td><td data-label="Statut">' . badge(...STATUTS_SUJET[$s['statut']]) . '</td></tr>';
        echo '</tbody></table></div>';
    }
    if (array_filter($rows, fn($s) => in_array($s['statut'], ['valide', 'modifie'], true))) echo '<form method="post" class="btn-row" action="memoires.php?a=liste-definitive" data-confirm="Rendre définitifs tous les sujets validés de ' . e(annee()['libelle']) . ' ?">' . csrf_field() . '<button class="btn btn-line">Arrêter la liste définitive</button></form>';
    layout_end();
}

function admin_export(): void
{
    csv_out('sujets-memoire', ['N°', 'Matricule', 'Étudiant', 'Parcours', 'Laboratoire', 'Intitulé déposé', 'Intitulé définitif', 'Directeur', 'Encadreur', 'Statut', 'Soumis le', 'Validé le'],
        array_map(fn($s) => [$s['numero'], $s['matricule'], official_name($s), $s['parcours_numero'] ? 'P' . $s['parcours_numero'] : '', $s['laboratoire'], $s['intitule'], $s['intitule_definitif'], $s['directeur'], $s['encadreur'], STATUTS_SUJET[$s['statut']][0], $s['soumis_le'] ? fdate($s['soumis_le']) : '', $s['valide_le'] ? fdate($s['valide_le']) : ''], admin_filtered()));
}

function admin_recours(): void
{
    $rows = all("SELECT r.*, s.numero, u.nom, u.postnom, u.prenom, CONCAT_WS(' ', d.grade, d.prenom, d.nom) actuel FROM sujets_recours r JOIN sujets s ON s.id = r.sujet_id JOIN utilisateurs u ON u.id = s.etudiant_id LEFT JOIN utilisateurs d ON d.id = r.directeur_actuel_id ORDER BY r.statut = 'attente' DESC, r.id DESC");
    layout_start('Recours', 'memoires', 'Indisponibilités de directeurs et demandes de changement.');
    admin_tabs('recours');
    if (!$rows) echo '<section class="panel">' . empty_state('Aucun recours.', 'fa-scale-balanced') . '</section>';
    else {
        echo '<div class="table-wrap"><table class="table"><thead><tr><th>Sujet</th><th>Étudiant</th><th>Motif</th><th>Directeur actuel</th><th>Reçu le</th><th>Statut</th></tr></thead><tbody>';
        foreach ($rows as $r) echo '<tr data-href="memoires.php?p=sujet&id=' . (int)$r['sujet_id'] . '"><td data-label="Sujet"><a href="memoires.php?p=sujet&id=' . (int)$r['sujet_id'] . '">' . e($r['numero']) . '</a></td><td data-label="Étudiant"><strong>' . e(official_name($r)) . '</strong></td><td data-label="Motif">' . ($r['auteur'] === 'directeur' ? 'Directeur indisponible' : e(MOTIFS_RECOURS[$r['motif']])) . '</td><td data-label="Directeur actuel">' . e($r['actuel'] ?: '—') . '</td><td data-label="Reçu le">' . fdate($r['created_at']) . '</td><td data-label="Statut">' . badge(...STATUTS_RECOURS[$r['statut']]) . '</td></tr>';
        echo '</tbody></table></div>';
    }
    layout_end();
}

function admin_directors(): void
{
    $rows = all("SELECT u.id, u.prenom, u.nom, u.postnom, u.grade, u.specialite, COUNT(s.id) n, COALESCE(SUM(s.statut = 'affecte'), 0) attente, COALESCE(SUM(s.statut IN ('valide', 'modifie', 'definitif')), 0) valides
        FROM utilisateurs u LEFT JOIN sujets s ON s.directeur_id = u.id AND s.annee_id = ? WHERE u.role = 'formateur' AND u.actif = 1 GROUP BY u.id ORDER BY n DESC, u.nom", [annee()['id']]);
    layout_start('Directeurs de mémoire', 'memoires', 'Charge de direction, année ' . e(annee()['libelle']) . '.');
    admin_tabs('directeurs');
    if (!$rows) echo '<section class="panel">' . empty_state('Ajoutez d\'abord des professeurs.', 'fa-chalkboard-user') . '</section>';
    else {
        echo '<div class="table-wrap"><table class="table"><thead><tr><th>Professeur</th><th>Spécialité</th><th>Mémoires</th><th>À valider</th><th>Validés</th></tr></thead><tbody>';
        foreach ($rows as $r) echo '<tr data-href="admin.php?m=professeurs&a=view&id=' . (int)$r['id'] . '"><td data-label="Professeur"><a href="admin.php?m=professeurs&a=view&id=' . (int)$r['id'] . '"><strong>' . e(trim($r['grade'] . ' ' . fullname($r))) . '</strong></a></td><td data-label="Spécialité">' . e($r['specialite'] ?: '—') . '</td><td data-label="Mémoires">' . (int)$r['n'] . '</td><td data-label="À valider">' . (int)$r['attente'] . '</td><td data-label="Validés">' . (int)$r['valides'] . '</td></tr>';
        echo '</tbody></table></div>';
    }
    layout_end();
}

function admin_calendar(): void
{
    layout_start('Calendrier des mémoires', 'memoires', 'Une étape est ouverte quand elle est activée et que la date du jour est dans ses bornes.');
    admin_tabs('calendrier');
    foreach (etapes() as $e): $c = strtolower($e['code']); ?>
      <form method="post" class="panel form" action="memoires.php?a=etape&code=<?= e($e['code']) ?>"><?= csrf_field() ?>
        <div class="panel-head"><h3><?= (int)$e['ordre'] ?>. <?= e($e['intitule']) ?></h3><?= etape_active($e) ? badge('Ouverte') : badge('Fermée', 'mute') ?></div>
        <p class="muted"><?= e($e['activite']) ?>. Responsable : <?= e($e['responsable']) ?>.</p>
        <div class="fields three"><div class="field"><label for="d1-<?= $c ?>">Début</label><input id="d1-<?= $c ?>" type="date" name="date_debut" value="<?= e($e['date_debut']) ?>"></div><div class="field"><label for="d2-<?= $c ?>">Fin</label><input id="d2-<?= $c ?>" type="date" name="date_fin" value="<?= e($e['date_fin']) ?>"></div><label class="check low"><input type="checkbox" name="ouverte" value="1" <?= (int)$e['ouverte'] ? 'checked' : '' ?>> <span>Étape activée</span></label></div>
        <button class="btn btn-line btn-sm">Enregistrer</button>
      </form>
    <?php endforeach;
    layout_end();
}

function admin_entry(array $errors): void
{
    $studs = all("SELECT id, nom, postnom, prenom, matricule FROM utilisateurs WHERE role = 'apprenant' AND actif = 1 AND niveau = 'M2' AND id NOT IN (SELECT etudiant_id FROM sujets WHERE annee_id = ?) ORDER BY nom, postnom", [annee()['id']]);
    layout_start('Saisir une fiche de dépôt', 'memoires', 'Pour un sujet déposé sur papier au secrétariat.', btn('memoires.php', 'Annuler', 'fa-xmark', 'btn btn-line'));
    if ($errors) echo '<div class="alert alert-err"><i class="fa fa-triangle-exclamation"></i><span>' . implode('<br>', array_map('e', $errors)) . '</span></div>';
    if (!$studs) echo '<section class="panel">' . empty_state('Tous les étudiants de Master 2 ont déjà un sujet cette année, ou aucun étudiant n\'est inscrit en Master 2.', 'fa-users') . '</section>';
    else {
        echo '<form method="post" class="panel form" action="memoires.php?a=saisir">' . csrf_field() . '<div class="fields one"><div class="field"><label for="et">Étudiant *</label><select id="et" name="etudiant_id" required><option value="">— Choisir —</option>';
        foreach ($studs as $u) echo '<option value="' . (int)$u['id'] . '"' . ((int)input('etudiant_id') === (int)$u['id'] ? ' selected' : '') . '>' . e(official_name($u) . ' · ' . $u['matricule']) . '</option>';
        echo '</select></div></div>';
        subject_fields($_POST);
        echo '<button class="btn btn-dark">Enregistrer le dépôt</button></form>';
    }
    layout_end();
}
