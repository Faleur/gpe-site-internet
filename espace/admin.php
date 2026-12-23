<?php
/** Back-office administrateur */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/pedago.php';
require __DIR__ . '/inc/academique.php';
require __DIR__ . '/inc/memoires.php';
require __DIR__ . '/inc/boutique.php';
require __DIR__ . '/inc/entities.php';
require __DIR__ . '/inc/crud.php';

$me = require_login(['admin']);
$m = input('m');
$a = input('a', 'list');
$id = (int)input('id', 0) ?: null;

if ($m === '') { dashboard(); exit; }
if ($m === 'parametres') { settings_page(); exit; }

$all = entities();
if (!isset($all[$m])) { flash('Module inconnu.', 'err'); redirect('admin.php'); }
$cfg = $all[$m];

/* Actions propres à un module : toutes en POST, sauf les écrans « import » et « s3 » */
$actions = [
    'candidatures:account' => 'create_account_from_candidature', 'cours:enrol' => 'enrol', 'cours:unenrol' => 'unenrol', 'cours:s3' => 'create_s3_courses',
    'etudiants:import' => 'import_students', 'annees:reinscrire' => 'reenrol', 'contacts:repondre' => 'reply_contact',
    'campagnes:essai' => 'campaign_test', 'campagnes:envoyer' => 'campaign_send',
    'commandes:valider' => 'order_validate', 'commandes:annuler' => 'order_cancel', 'commandes:rembourser' => 'order_refund',
    'utilisateurs:mdp' => 'reset_password', 'etudiants:mdp' => 'reset_password', 'professeurs:mdp' => 'reset_password',
];
if (isset($actions["{$m}:{$a}"])) {
    if (is_post()) csrf_check();
    elseif (!in_array($a, ['import', 's3'], true)) redirect("admin.php?m={$m}" . ($id ? "&a=view&id={$id}" : ''));
    $actions["{$m}:{$a}"]((int)$id);
    exit;
}

switch ($a) {
    case 'view':
        if ($m === 'sessions_examen') redirect("cotes.php?p=session&id={$id}");
        $extra = ['candidatures' => 'extra_candidature', 'cours' => 'extra_cours', 'utilisateurs' => 'extra_utilisateur', 'etudiants' => 'extra_utilisateur', 'professeurs' => 'extra_utilisateur',
            'contacts' => 'extra_contact', 'campagnes' => 'extra_campagne', 'annees' => 'extra_annee', 'ues' => 'extra_ue', 'cours_ligne' => 'extra_cours_ligne', 'commandes' => 'extra_commande'][$m] ?? null;
        if ($m === 'contacts') q("UPDATE contacts SET statut = 'En cours' WHERE id = ? AND statut = 'Nouveau'", [$id]);
        crud_view($m, $cfg, (int)$id, $extra);
        break;
    case 'new':
        if (!($cfg['create'] ?? true)) redirect("admin.php?m={$m}");
        crud_form($m, $cfg, null);
        break;
    case 'edit':
        if (!($cfg['edit'] ?? true)) redirect("admin.php?m={$m}");
        crud_form($m, $cfg, crud_row($cfg, (int)$id));
        break;
    case 'save':
        if (!is_post() || !($cfg[$id ? 'edit' : 'create'] ?? true)) redirect("admin.php?m={$m}");
        crud_save($m, $cfg, $id);
        break;
    case 'delete':
        if (!is_post() || !$id) redirect("admin.php?m={$m}");
        crud_delete($m, $cfg, $id);
        break;
    case 'quick':
        if (!is_post() || !$id) redirect("admin.php?m={$m}");
        csrf_check();
        $col = input('col');
        $val = input('val');
        if (isset($cfg['quick'][$col]) && in_array($val, $cfg['quick'][$col], true)) {
            q("UPDATE {$cfg['table']} SET `{$col}` = ? WHERE id = ?", [$val, $id]);
            log_action($cfg['title'] . ' : ' . $val, '#' . $id);
            flash("Statut mis à jour : {$val}.");
        }
        redirect("admin.php?m={$m}&a=view&id={$id}");
        break;
    case 'note':
        if (!is_post() || !$id || empty($cfg['notes'])) redirect("admin.php?m={$m}");
        csrf_check();
        if (input('texte') !== '') { q('INSERT INTO notes_internes (entite, entite_id, auteur_id, texte) VALUES (?, ?, ?, ?)', [$m, $id, $me['id'], input('texte')]); flash('Note ajoutée.'); }
        redirect("admin.php?m={$m}&a=view&id={$id}");
        break;
    case 'export':
        crud_export($m, $cfg);
        break;
    default:
        if ($m === 'sessions_examen') redirect('cotes.php');
        crud_list($m, $cfg);
}

/* ======================================================================
   Tableau de bord
   ====================================================================== */
function dashboard(): void
{
    $an = (int)annee()['id'];
    $n = fn(string $sql, array $args = []): int => (int)val($sql, $args);
    $todo = array_filter([
        [$n("SELECT COUNT(*) FROM candidatures WHERE statut = 'En attente'"), 'candidature(s) à examiner', 'admin.php?m=candidatures&f_statut=En+attente', 'fa-file-signature'],
        [$n("SELECT COUNT(*) FROM contacts WHERE statut IN ('Nouveau', 'En cours')"), 'message(s) à traiter', 'admin.php?m=contacts', 'fa-envelope'],
        [$n("SELECT COUNT(*) FROM commandes WHERE statut = 'En attente' AND moyen = 'especes'"), 'commande(s) à régler en espèces', 'admin.php?m=commandes&f_moyen=especes&f_statut=' . urlencode('En attente'), 'fa-money-bill-wave'],
        [$n("SELECT COUNT(*) FROM commandes WHERE statut = 'À vérifier'"), 'paiement(s) à vérifier', 'admin.php?m=commandes&f_statut=' . urlencode('À vérifier'), 'fa-receipt'],
        [$n("SELECT COUNT(*) FROM avis_cours WHERE statut = 'En attente'"), 'avis de cours à relire', 'admin.php?m=avis_cours', 'fa-star'],
        [$n("SELECT COUNT(*) FROM sujets WHERE statut = 'soumis' AND annee_id = ?", [$an]), 'sujet(s) de mémoire sans directeur', 'memoires.php?statut=soumis', 'fa-book'],
        [$n("SELECT COUNT(*) FROM sujets_recours WHERE statut = 'attente'"), 'recours à trancher', 'memoires.php?p=recours', 'fa-scale-balanced'],
        [$n("SELECT COUNT(*) FROM jurys WHERE statut = 'clos' AND publie = 0"), 'délibération(s) close(s) à publier', 'cotes.php', 'fa-gavel'],
        [$n('SELECT COUNT(*) FROM cours WHERE actif = 1 AND formateur_id IS NULL'), 'cours sans professeur', 'admin.php?m=cours', 'fa-book-open'],
    ], fn($t) => $t[0] > 0);
    $sessions = all("SELECT s.*, a.libelle annee FROM sessions_examen s JOIN annees a ON a.id = s.annee_id WHERE s.statut = 'ouverte' ORDER BY s.semestre");
    $byStatut = all('SELECT statut, COUNT(*) n FROM candidatures GROUP BY statut ORDER BY n DESC');
    $byParcours = all('SELECT parcours_numero p, COUNT(*) n FROM candidatures GROUP BY parcours_numero ORDER BY parcours_numero');
    $lastCand = all('SELECT id, nom, prenom, parcours_numero, statut, created_at FROM candidatures ORDER BY created_at DESC LIMIT 5');
    $lastMsg = all('SELECT id, nom_prenom, objet, statut, created_at FROM contacts ORDER BY created_at DESC LIMIT 5');
    $journal = all('SELECT * FROM journal ORDER BY id DESC LIMIT 6');
    $parcours = parcours_list();
    $maxP = max(1, ...array_map(fn($r) => (int)$r['n'], $byParcours ?: [['n' => 1]]));

    layout_start('Tableau de bord', 'dashboard', 'Bonjour ' . e(user()['prenom']) . '. Année académique ' . e(annee()['libelle']) . '.');
    ?>
    <div class="stats">
      <?= stat_card('fa-file-signature', $n('SELECT COUNT(*) FROM candidatures'), 'Candidatures', 'admin.php?m=candidatures') ?>
      <?= stat_card('fa-users', $n("SELECT COUNT(*) FROM utilisateurs WHERE role = 'apprenant' AND actif = 1 AND annee_id = ?", [$an]), 'Étudiants de l\'année', 'admin.php?m=etudiants&f_annee_id=' . $an) ?>
      <?= stat_card('fa-chalkboard-user', $n("SELECT COUNT(*) FROM utilisateurs WHERE role = 'formateur' AND actif = 1"), 'Professeurs', 'admin.php?m=professeurs') ?>
      <?= stat_card('fa-book-open', $n('SELECT COUNT(*) FROM cours WHERE actif = 1'), 'Cours actifs', 'admin.php?m=cours') ?>
      <?= stat_card('fa-book', $n("SELECT COUNT(*) FROM sujets WHERE annee_id = ? AND statut <> 'brouillon'", [$an]), 'Sujets de mémoire', 'memoires.php') ?>
      <?= stat_card('fa-envelope', $n('SELECT COUNT(*) FROM contacts'), 'Messages reçus', 'admin.php?m=contacts') ?>
      <?= stat_card('fa-paper-plane', $n('SELECT COUNT(*) FROM newsletter WHERE consentement = 1'), 'Abonnés newsletter', 'admin.php?m=newsletter') ?>
      <?= stat_card('fa-user-graduate', $n('SELECT COUNT(*) FROM alumni'), 'Alumni', 'admin.php?m=alumni') ?>
    </div>
    <div class="grid-2">
      <section class="panel accent">
        <h3>À traiter</h3>
        <?php if (!$todo): ?><p class="muted">Tout est à jour.</p><?php else: ?>
        <ul class="rows"><?php foreach ($todo as [$c, $l, $h, $ic]): ?><li><a href="<?= e($h) ?>"><span class="avatar sm"><i class="fa <?= $ic ?>"></i></span><span class="grow"><strong><?= $c ?> <?= e($l) ?></strong></span><i class="fa fa-chevron-right muted"></i></a></li><?php endforeach; ?></ul>
        <?php endif; ?>
      </section>
      <section class="panel">
        <div class="panel-head"><h3>Sessions d'examen ouvertes</h3><a class="link" href="cotes.php">Cotes et jurys</a></div>
        <?php if (!$sessions): ?><p class="muted">Aucune session ouverte à la saisie des cotes.</p><?php else: ?>
        <div class="stack-sm"><?php foreach ($sessions as $s): $cs = session_courses($s); $ok = count(array_filter($cs, fn($c) => $c['feuille_statut'] === 'soumise')); ?>
          <a class="progress" href="cotes.php?p=session&id=<?= (int)$s['id'] ?>"><span><?= e(session_label($s)) ?></span><b><?= $ok ?>/<?= count($cs) ?></b><i><em style="width:<?= $cs ? round($ok / count($cs) * 100) : 0 ?>%"></em></i><small class="muted">feuilles de cotes soumises</small></a>
        <?php endforeach; ?></div><?php endif; ?>
      </section>
      <section class="panel">
        <div class="panel-head"><h3>Cours en ligne</h3><a class="link" href="admin.php?m=commandes">Commandes</a></div>
        <ul class="kv">
          <li><a href="admin.php?m=cours_ligne"><span>Cours publiés</span><b><?= $n('SELECT COUNT(*) FROM cours_ligne WHERE publiee = 1') ?></b></a></li>
          <li><a href="admin.php?m=commandes&f_statut=<?= urlencode('Payée') ?>&f_test=0"><span>Commandes payées</span><b><?= $n("SELECT COUNT(*) FROM commandes WHERE statut = 'Payée' AND test = 0") ?></b></a></li>
          <li><a href="admin.php?m=commandes&f_statut=<?= urlencode('Payée') ?>&f_test=0"><span>Montant encaissé</span><b><?= number_format((float)val("SELECT COALESCE(SUM(total), 0) FROM commandes WHERE statut = 'Payée' AND test = 0"), 2, ',', ' ') ?> USD</b></a></li>
          <li><a href="admin.php?m=parametres"><span>Paiement</span><b><?= pay_test() ? 'Mode test' : (count(moyens_actifs()) > 1 ? 'Espèces et en ligne' : 'Espèces') ?></b></a></li>
        </ul>
      </section>
      <section class="panel">
        <div class="panel-head"><h3>Dernières candidatures</h3><a class="link" href="admin.php?m=candidatures">Tout voir</a></div>
        <?php if (!$lastCand): echo empty_state('Aucune candidature pour le moment.'); else: ?>
        <ul class="rows">
          <?php foreach ($lastCand as $r): ?>
            <li><a href="admin.php?m=candidatures&a=view&id=<?= (int)$r['id'] ?>"><span class="avatar sm"><?= e(initials($r)) ?></span>
              <span class="grow"><strong><?= e(fullname($r)) ?></strong><small>P<?= (int)$r['parcours_numero'] ?> · <?= e($parcours[(int)$r['parcours_numero']] ?? '') ?></small></span>
              <?= badge($r['statut']) ?><small class="muted"><?= fdate($r['created_at']) ?></small></a></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </section>
      <section class="panel">
        <div class="panel-head"><h3>Derniers messages</h3><a class="link" href="admin.php?m=contacts">Tout voir</a></div>
        <?php if (!$lastMsg): echo empty_state('Aucun message pour le moment.', 'fa-envelope-open'); else: ?>
        <ul class="rows">
          <?php foreach ($lastMsg as $r): ?>
            <li><a href="admin.php?m=contacts&a=view&id=<?= (int)$r['id'] ?>"><span class="avatar sm"><i class="fa fa-envelope"></i></span>
              <span class="grow"><strong><?= e($r['nom_prenom']) ?></strong><small><?= e($r['objet']) ?></small></span>
              <?= badge($r['statut']) ?><small class="muted"><?= fdate($r['created_at']) ?></small></a></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </section>
      <section class="panel">
        <h3>Candidatures par parcours</h3>
        <?php if (!$byParcours): echo empty_state('Pas encore de candidature.', 'fa-chart-simple'); else: ?>
        <div class="bars"><?php foreach ($byParcours as $r): ?><a class="bar" href="admin.php?m=candidatures&f_parcours_numero=<?= (int)$r['p'] ?>" title="<?= e($parcours[(int)$r['p']] ?? '') ?>"><span class="bar-l">P<?= (int)$r['p'] ?></span><span class="bar-t"><i style="width:<?= round($r['n'] / $maxP * 100) ?>%"></i></span><b><?= (int)$r['n'] ?></b></a><?php endforeach; ?></div>
        <ul class="kv" style="margin-top:18px"><?php foreach ($byStatut as $r): ?><li><a href="admin.php?m=candidatures&f_statut=<?= urlencode($r['statut']) ?>"><?= badge($r['statut']) ?><b><?= (int)$r['n'] ?></b></a></li><?php endforeach; ?></ul>
        <?php endif; ?>
      </section>
      <section class="panel">
        <div class="panel-head"><h3>Activité récente</h3><a class="link" href="admin.php?m=journal">Journal</a></div>
        <?php if (!$journal): ?><p class="muted">Les actions importantes s'afficheront ici.</p><?php else: ?>
        <ul class="rows compact"><?php foreach ($journal as $r): ?><li><a href="admin.php?m=journal&a=view&id=<?= (int)$r['id'] ?>"><span class="grow"><strong><?= e($r['action']) ?></strong><small><?= e(($r['auteur'] ?: 'Système') . ($r['detail'] ? ' · ' . $r['detail'] : '')) ?></small></span><small class="muted"><?= fdate($r['created_at'], true) ?></small></a></li><?php endforeach; ?></ul>
        <?php endif; ?>
      </section>
    </div>
    <?php
    layout_end();
}

/* ======================================================================
   Compléments des fiches
   ====================================================================== */
function dossier_no(int $id): string
{
    return 'GPE-2027-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
}

function extra_candidature(array $row): void
{
    $acc = one('SELECT id, role FROM utilisateurs WHERE email = ?', [strtolower($row['email'])]);
    $mod = ['apprenant' => 'etudiants', 'formateur' => 'professeurs'][$acc['role'] ?? ''] ?? 'utilisateurs';
    ?>
    <section class="panel accent">
      <h3>Compte de l'espace</h3>
      <?php if ($acc): ?>
        <p>Cette personne possède un compte <?= badge($acc['role']) ?>.</p>
        <a class="btn btn-line btn-sm" href="admin.php?m=<?= $mod ?>&a=view&id=<?= (int)$acc['id'] ?>">Ouvrir le compte</a>
      <?php else: ?>
        <p class="muted">Un mot de passe provisoire sera créé et affiché une seule fois.</p>
      <?php endif; ?>
      <?php if (!$acc || $acc['role'] === 'candidat'): ?>
      <form method="post" action="admin.php?m=candidatures&a=account&id=<?= (int)$row['id'] ?>" class="btn-row"><?= csrf_field() ?>
        <?php if (!$acc): ?><button class="btn btn-line btn-sm" name="role" value="candidat">Compte candidat</button><?php endif; ?>
        <button class="btn btn-dark btn-sm" name="role" value="apprenant"><?= $acc ? 'Admettre et passer en étudiant' : 'Admettre et créer le compte étudiant' ?></button>
      </form>
      <?php endif; ?>
    </section>
    <section class="panel"><h3>Écrire au candidat</h3><a class="btn btn-line btn-sm" href="mailto:<?= e($row['email']) ?>?subject=<?= rawurlencode('Votre candidature au GPE, dossier ' . dossier_no((int)$row['id'])) ?>"><i class="fa fa-envelope"></i><span><?= e($row['email']) ?></span></a></section>
    <?php
}

function extra_contact(array $row): void
{
    $txt = $_SESSION['reponse'][$row['id']] ?? "Bonjour {$row['nom_prenom']},\n\n\n\nLe secrétariat du GPE\nUniversité de Kinshasa";
    unset($_SESSION['reponse'][$row['id']]);
    ?>
    <section class="panel accent">
      <h3>Répondre</h3>
      <form method="post" class="note-form" action="admin.php?m=contacts&a=repondre&id=<?= (int)$row['id'] ?>"><?= csrf_field() ?>
        <textarea name="reponse" rows="8" required aria-label="Votre réponse"><?= e($txt) ?></textarea>
        <div class="btn-row"><button class="btn btn-dark btn-sm">Envoyer la réponse</button><a class="btn btn-line btn-sm" href="mailto:<?= e($row['email']) ?>?subject=<?= rawurlencode('Re : ' . $row['objet'] . ', GPE Kinshasa') ?>&body=<?= rawurlencode($txt) ?>">Ouvrir ma messagerie</a></div>
      </form>
      <p class="muted small">La réponse part de <?= e(param('email_expediteur')) ?>. Une copie est gardée dans le suivi interne.</p>
    </section>
    <?php
}

function extra_campagne(array $row): void
{
    $total = (int)val('SELECT COUNT(*) FROM newsletter WHERE consentement = 1');
    $sent = (int)val('SELECT COUNT(*) FROM campagnes_envois WHERE campagne_id = ?', [$row['id']]);
    $left = campaign_left((int)$row['id']);
    ?>
    <section class="panel accent">
      <div class="panel-head"><h3>Envoi</h3><?= badge($row['statut']) ?></div>
      <?php if ($row['statut'] === 'envoyee'): ?><p>Envoyée à <?= $sent ?> abonné(s) le <?= fdate($row['envoyee_le'], true) ?>.</p>
      <?php else: ?>
        <p class="muted"><?= $row['statut'] === 'en_cours' ? "{$sent} envoyé(s), {$left} restant(s)." : $total . ' abonné(s) ont donné leur consentement.' ?> Un lien de désabonnement est ajouté en bas de chaque lettre.</p>
        <div class="btn-row">
          <form method="post" action="admin.php?m=campagnes&a=essai&id=<?= (int)$row['id'] ?>"><?= csrf_field() ?><button class="btn btn-line btn-sm">M'envoyer un essai</button></form>
          <?php if ($left): ?><form method="post" action="admin.php?m=campagnes&a=envoyer&id=<?= (int)$row['id'] ?>" <?= $row['statut'] === 'brouillon' ? 'data-confirm="Envoyer cette newsletter à ' . $left . ' abonné(s) ? Elle ne pourra plus être modifiée."' : '' ?>><?= csrf_field() ?><button class="btn btn-dark btn-sm"><?= $row['statut'] === 'en_cours' ? 'Continuer l\'envoi' : 'Envoyer aux abonnés' ?></button></form><?php endif; ?>
        </div>
      <?php endif; ?>
    </section>
    <?php
}

function extra_utilisateur(array $row): void
{
    $uid = (int)$row['id'];
    $an = (int)annee()['id'];
    $mod = input('m');
    if ($row['role'] === 'formateur') {
        $cours = all('SELECT id, code, titre FROM cours WHERE formateur_id = ? ORDER BY code', [$uid]);
        $mem = all(SUJET_SELECT . ' WHERE s.directeur_id = ? ORDER BY s.id DESC', [$uid]);
    } elseif ($row['role'] === 'apprenant') {
        $cours = all('SELECT c.id, c.code, c.titre FROM inscriptions i JOIN cours c ON c.id = i.cours_id WHERE i.apprenant_id = ? AND i.annee_id = ? ORDER BY c.code', [$uid, $an]);
        $mem = all(SUJET_SELECT . ' WHERE s.etudiant_id = ? ORDER BY s.id DESC', [$uid]);
        $del = all('SELECT d.*, j.publie FROM deliberations d JOIN jurys j ON j.id = d.jury_id WHERE d.etudiant_id = ? ORDER BY d.id DESC', [$uid]);
    }
    if (isset($cours)): ?>
    <section class="panel">
      <h3><?= $row['role'] === 'formateur' ? 'Cours enseignés' : 'Cours suivis, ' . e(annee()['libelle']) ?></h3>
      <?php if (!$cours): echo '<p class="muted">Aucun cours pour le moment.</p>'; else: ?>
        <ul class="rows compact"><?php foreach ($cours as $c): ?><li><a href="admin.php?m=cours&a=view&id=<?= (int)$c['id'] ?>"><span class="tag"><?= e($c['code']) ?></span><span class="grow"><strong><?= e($c['titre']) ?></strong></span></a></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </section>
    <?php endif; if (!empty($del)): ?>
    <section class="panel"><h3>Résultats</h3><ul class="rows compact"><?php foreach ($del as $d): $r = json_decode($d['detail'], true); ?>
      <li><a href="imprimer.php?doc=bulletin&jury=<?= (int)$d['jury_id'] ?>&etudiant=<?= $uid ?>"><span class="grow"><strong><?= e($r['session']) ?></strong><small><?= fnum($d['moyenne']) ?>/20 · <?= (int)$d['credits'] ?>/<?= (int)$d['credits_total'] ?> crédits<?= $d['publie'] ? '' : ' · non publié' ?></small></span><?= badge($d['decision'], $d['decision'] === 'V' ? 'ok' : 'ko') ?></a></li><?php endforeach; ?></ul></section>
    <?php endif; if (!empty($mem)): ?>
    <section class="panel"><h3><?= $row['role'] === 'formateur' ? 'Mémoires dirigés' : 'Mémoire' ?></h3><ul class="rows compact"><?php foreach ($mem as $s): ?>
      <li><a href="memoires.php?p=sujet&id=<?= (int)$s['id'] ?>"><span class="grow"><strong class="wrap"><?= e(sujet_titre($s)) ?></strong><small><?= e($row['role'] === 'formateur' ? official_name($s) : $s['annee']) ?></small></span><?= badge(...STATUTS_SUJET[$s['statut']]) ?></a></li><?php endforeach; ?></ul></section>
    <?php endif; if ($uid !== (int)user()['id']): ?>
    <section class="panel"><h3>Mot de passe oublié</h3><p class="muted">Crée un mot de passe provisoire, affiché une seule fois. La personne devra le changer à sa première connexion.</p>
      <form method="post" action="admin.php?m=<?= e($mod) ?>&a=mdp&id=<?= $uid ?>" data-confirm="Remplacer le mot de passe de ce compte ?"><?= csrf_field() ?><button class="btn btn-line btn-sm">Créer un mot de passe provisoire</button></form></section>
    <?php endif;
}

function extra_ue(array $row): void
{
    $cours = all('SELECT id, code, titre, credits FROM cours WHERE ue_id = ? ORDER BY code', [$row['id']]);
    echo '<section class="panel"><div class="panel-head"><h3>Cours de l\'UE</h3><b>' . array_sum(array_column($cours, 'credits')) . ' crédits</b></div>';
    if (!$cours) echo '<p class="muted">Rattachez un cours à cette UE depuis la fiche du cours.</p>';
    else {
        echo '<ul class="rows compact">';
        foreach ($cours as $c) echo '<li><a href="admin.php?m=cours&a=view&id=' . (int)$c['id'] . '"><span class="tag">' . e($c['code']) . '</span><span class="grow"><strong>' . e($c['titre']) . '</strong></span><small class="muted">' . (int)$c['credits'] . ' cr.</small></a></li>';
        echo '</ul>';
    }
    echo '</section>';
}

/** Réinscription : les étudiants des années précédentes rejoignent l'année en cours. */
function extra_annee(array $row): void
{
    if (!(int)$row['courante']) return;
    $old = all("SELECT id, nom, postnom, prenom, matricule, niveau FROM utilisateurs WHERE role = 'apprenant' AND actif = 1 AND COALESCE(annee_id, 0) <> ? ORDER BY niveau, nom", [$row['id']]);
    echo '<section class="panel accent"><h3>Réinscrire les étudiants</h3>';
    if (!$old) { echo '<p class="muted">Tous les étudiants actifs sont inscrits dans l\'année en cours.</p></section>'; return; }
    echo '<form method="post" action="admin.php?m=annees&a=reinscrire&id=' . (int)$row['id'] . '">' . csrf_field() . '<div class="checks">';
    foreach ($old as $u) echo '<label class="check"><input type="checkbox" name="uids[]" value="' . (int)$u['id'] . '"> <span>' . e(official_name($u)) . ' <small class="muted">' . e($u['matricule'] . ' · ' . $u['niveau']) . '</small></span></label>';
    echo '</div><div class="btn-row"><button class="btn btn-dark btn-sm" name="niveau" value="M2">Inscrire en Master 2</button><button class="btn btn-line btn-sm" name="niveau" value="">Garder le même niveau</button></div></form></section>';
}

/** Niveau attendu pour un cours : S1 et S2 en Master 1, S3 et S4 en Master 2. */
function course_level(array $c): string
{
    return in_array($c['semestre'], ['S1', 'S2'], true) ? 'M1' : 'M2';
}
function course_targets(array $c): array
{
    return all("SELECT id, prenom, nom, postnom, parcours_numero, niveau FROM utilisateurs WHERE role = 'apprenant' AND actif = 1 AND annee_id = ? AND niveau = ? AND (? = 0 OR parcours_numero = ?)
        AND id NOT IN (SELECT apprenant_id FROM inscriptions WHERE cours_id = ? AND annee_id = ?)", [annee()['id'], course_level($c), (int)$c['parcours_numero'], (int)$c['parcours_numero'], $c['id'], annee()['id']]);
}
function extra_cours(array $row): void
{
    $an = (int)annee()['id'];
    $inscrits = course_students((int)$row['id']);
    $dispo = all("SELECT id, prenom, nom, postnom, parcours_numero, niveau FROM utilisateurs WHERE role = 'apprenant' AND actif = 1 AND annee_id = ? AND id NOT IN (SELECT apprenant_id FROM inscriptions WHERE cours_id = ? AND annee_id = ?) ORDER BY (parcours_numero = ?) DESC, nom", [$an, $row['id'], $an, (int)$row['parcours_numero']]);
    $cible = count(course_targets($row));
    ?>
    <section class="panel accent">
      <h3>Étudiants inscrits (<?= count($inscrits) ?>), <?= e(annee()['libelle']) ?></h3>
      <?php if ($dispo): ?>
      <form method="post" action="admin.php?m=cours&a=enrol&id=<?= (int)$row['id'] ?>" class="enrol"><?= csrf_field() ?>
        <?php if ($cible): ?><button class="btn btn-dark btn-sm btn-block" name="tous" value="1">Inscrire les <?= $cible ?> étudiant(s) de <?= course_level($row) === 'M1' ? 'Master 1' : 'Master 2' ?><?= $row['parcours_numero'] ? ', parcours P' . (int)$row['parcours_numero'] : '' ?></button><?php endif; ?>
        <details><summary>Choisir les étudiants un par un</summary><div class="checks">
          <?php foreach ($dispo as $d): ?><label class="check"><input type="checkbox" name="uids[]" value="<?= (int)$d['id'] ?>"> <span><?= e(official_name($d)) ?> <small class="muted"><?= e($d['niveau']) ?><?= $d['parcours_numero'] ? ' · P' . (int)$d['parcours_numero'] : '' ?></small></span></label><?php endforeach; ?>
        </div><button class="btn btn-line btn-sm">Inscrire la sélection</button></details>
      </form>
      <?php else: ?><p class="muted">Tous les étudiants de l'année sont déjà inscrits à ce cours.</p><?php endif; ?>
      <ul class="rows compact">
        <?php foreach ($inscrits as $i): ?>
          <li><a href="admin.php?m=etudiants&a=view&id=<?= (int)$i['id'] ?>"><span class="grow"><strong><?= e(official_name($i)) ?></strong><small><?= e($i['matricule'] ?: $i['email']) ?></small></span></a>
            <form method="post" action="admin.php?m=cours&a=unenrol&id=<?= (int)$row['id'] ?>" data-confirm="Retirer cet étudiant du cours ?"><?= csrf_field() ?><input type="hidden" name="uid" value="<?= (int)$i['id'] ?>"><button class="icon-btn danger" title="Retirer"><i class="fa fa-user-minus"></i></button></form></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php
}

/* ======================================================================
   Actions métier
   ====================================================================== */
function create_account_from_candidature(int $id): void
{
    $c = one('SELECT * FROM candidatures WHERE id = ?', [$id]);
    if (!$c) redirect('admin.php?m=candidatures');
    $role = input('role') === 'apprenant' ? 'apprenant' : 'candidat';
    $back = "admin.php?m=candidatures&a=view&id={$id}";
    $email = strtolower(trim($c['email']));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('L\'adresse électronique de cette candidature est invalide. Corrigez-la d\'abord.', 'err'); redirect($back); }
    $acc = one('SELECT * FROM utilisateurs WHERE email = ?', [$email]);
    if ($acc && !($acc['role'] === 'candidat' && $role === 'apprenant')) { flash('Un compte existe déjà avec cette adresse.', 'err'); redirect($back); }
    if ($acc) {
        q("UPDATE utilisateurs SET role = 'apprenant', parcours_numero = ?, candidature_id = ? WHERE id = ?", [$c['parcours_numero'], $id, $acc['id']]);
        $uid = (int)$acc['id'];
        flash('Candidature admise : le compte est maintenant un compte étudiant.');
    } else {
        $tmp = temp_password();
        q('INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, role, parcours_numero, candidature_id, doit_changer_mdp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)',
            [$c['nom'], $c['prenom'], $email, $c['telephone'], password_hash($tmp, PASSWORD_DEFAULT), $role, $c['parcours_numero'], $id]);
        $uid = (int)db()->lastInsertId();
        flash("Compte créé pour {$email}. Mot de passe provisoire à transmettre : {$tmp} (il ne sera plus affiché).");
    }
    if ($role === 'apprenant') { q("UPDATE candidatures SET statut = 'Admis' WHERE id = ?", [$id]); ensure_student($uid); log_action('Candidature admise', dossier_no($id)); }
    redirect($back);
}

function reset_password(int $id): void
{
    $back = 'admin.php?m=' . input('m') . '&a=view&id=' . $id;
    $u = one('SELECT id, email FROM utilisateurs WHERE id = ?', [$id]);
    if (!$u || $id === (int)user()['id']) redirect($back);
    $tmp = temp_password();
    q('UPDATE utilisateurs SET mot_de_passe = ?, doit_changer_mdp = 1 WHERE id = ?', [password_hash($tmp, PASSWORD_DEFAULT), $id]);
    log_action('Mot de passe réinitialisé', 'Compte #' . $id);
    flash("Mot de passe provisoire pour {$u['email']} : {$tmp} (il ne sera plus affiché).");
    redirect($back);
}

function enrol(int $coursId): void
{
    $cours = one('SELECT * FROM cours WHERE id = ?', [$coursId]);
    if (!$cours) redirect('admin.php?m=cours');
    $ids = input('tous') === '1' ? array_column(course_targets($cours), 'id') : array_map('intval', (array)($_POST['uids'] ?? []));
    $n = 0;
    foreach ($ids as $uid) {
        if (val("SELECT id FROM utilisateurs WHERE id = ? AND role = 'apprenant' AND actif = 1", [$uid])) $n += q('INSERT IGNORE INTO inscriptions (cours_id, apprenant_id, annee_id) VALUES (?, ?, ?)', [$coursId, $uid, annee()['id']])->rowCount();
    }
    flash($n ? "{$n} étudiant(s) inscrit(s)." : 'Aucun étudiant sélectionné.', $n ? 'ok' : 'err');
    redirect("admin.php?m=cours&a=view&id={$coursId}");
}

function unenrol(int $coursId): void
{
    $uid = (int)input('uid');
    $has = val('SELECT COUNT(*) FROM cotes k JOIN feuilles_cotes f ON f.id = k.feuille_id JOIN sessions_examen s ON s.id = f.session_id WHERE f.cours_id = ? AND k.etudiant_id = ? AND s.annee_id = ? AND COALESCE(k.tp, k.td, k.examen) IS NOT NULL', [$coursId, $uid, annee()['id']]);
    if ($has) flash('Impossible : cet étudiant a déjà des cotes dans ce cours cette année.', 'err');
    else { q('DELETE FROM inscriptions WHERE cours_id = ? AND apprenant_id = ? AND annee_id = ?', [$coursId, $uid, annee()['id']]); flash('Étudiant retiré du cours.'); }
    redirect("admin.php?m=cours&a=view&id={$coursId}");
}

/** Crée les cours du semestre 3 à partir des modules décrits dans chaque parcours du site. */
function create_s3_courses(int $x): void
{
    $plan = [];
    foreach (all('SELECT numero, nom_court_fr, modules_s3_json FROM parcours ORDER BY numero') as $p) {
        foreach ((array)json_decode($p['modules_s3_json'], true) as $i => $mod) {
            if (empty($mod['nom'])) continue;
            $titre = mb_substr($mod['nom'], 0, 255);
            $plan[(int)$p['numero']][] = ['P' . $p['numero'] . '-S3-' . ($i + 1), $titre, (int)($mod['credits'] ?? 0), (bool)val("SELECT id FROM cours WHERE parcours_numero = ? AND semestre = 'S3' AND titre = ?", [$p['numero'], $titre])];
        }
    }
    if (is_post()) {
        $n = 0;
        foreach (array_map('intval', (array)($_POST['parcours'] ?? [])) as $num) foreach ($plan[$num] ?? [] as [$code, $titre, $cr, $exists]) {
            if ($exists || val('SELECT id FROM cours WHERE code = ?', [$code])) continue;
            q("INSERT INTO cours (code, titre, parcours_numero, semestre, credits) VALUES (?, ?, ?, 'S3', ?)", [$code, $titre, $num, $cr]);
            $n++;
        }
        if ($n) log_action('Cours du S3 créés', "{$n} cours");
        flash($n ? "{$n} cours créés. Attribuez maintenant les professeurs." : 'Aucun nouveau cours à créer.', $n ? 'ok' : 'err');
        redirect('admin.php?m=cours&f_semestre=S3');
    }
    layout_start('Créer les cours du semestre 3', 'cours', 'À partir des modules publiés sur les pages des parcours. Les cours déjà créés sont ignorés.', btn('admin.php?m=cours', 'Annuler', 'fa-xmark', 'btn btn-line'));
    echo '<form method="post" class="panel" action="admin.php?m=cours&a=s3">' . csrf_field() . '<div class="checks tall">';
    foreach ($plan as $num => $mods) {
        $new = count(array_filter($mods, fn($r) => !$r[3]));
        echo '<label class="check"><input type="checkbox" name="parcours[]" value="' . $num . '" ' . ($new ? 'checked' : 'disabled') . '> <span><b>P' . $num . ' · ' . e(parcours_list()[$num] ?? '') . '</b><br><small class="muted">' . ($new ? "{$new} cours à créer, " . array_sum(array_column($mods, 2)) . ' crédits au total' : 'Cours déjà créés') . '</small></span></label>';
    }
    echo '</div><button class="btn btn-dark">Créer les cours</button></form>';
    layout_end();
}

/** Import d'étudiants. Le fichier renvoyé contient le résultat de chaque ligne et les mots de passe provisoires. */
function import_students(int $x): void
{
    $head = ['Nom', 'Postnom', 'Prénom', 'Email', 'Téléphone', 'Matricule', 'Niveau', 'Parcours'];
    if (input('modele')) csv_out('modele-etudiants', $head, []);
    if (is_post()) {
        $rows = csv_in('fichier');
        if (!$rows || !array_key_exists('email', $rows[0]) || !array_key_exists('nom', $rows[0])) { flash('Fichier illisible. Utilisez le modèle CSV, sans changer la première ligne.', 'err'); redirect('admin.php?m=etudiants&a=import'); }
        $out = []; $n = 0;
        foreach (array_slice($rows, 0, 1000) as $r) {
            $email = strtolower($r['email']); $mat = ($r['matricule'] ?? '') ?: null; $par = (int)preg_replace('/\D/', '', $r['parcours'] ?? '');
            $niv = preg_match('/2/', $r['niveau'] ?? '') ? 'M2' : 'M1';
            $err = '';
            if ($r['nom'] === '' || ($r['prenom'] ?? '') === '') $err = 'Nom ou prénom manquant';
            elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Adresse électronique invalide';
            elseif (val('SELECT id FROM utilisateurs WHERE email = ?', [$email])) $err = 'Adresse déjà utilisée';
            elseif ($mat && val('SELECT id FROM utilisateurs WHERE matricule = ?', [$mat])) $err = 'Matricule déjà utilisé';
            elseif ($par && !isset(parcours_list()[$par])) $err = 'Parcours inconnu';
            $tmp = '';
            if (!$err) {
                $tmp = temp_password();
                try {
                    q("INSERT INTO utilisateurs (nom, postnom, prenom, email, telephone, matricule, niveau, parcours_numero, annee_id, mot_de_passe, role, doit_changer_mdp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'apprenant', 1)",
                        [$r['nom'], ($r['postnom'] ?? '') ?: null, $r['prenom'], $email, ($r['telephone'] ?? '') ?: null, $mat, $niv, $par ?: null, annee()['id'], password_hash($tmp, PASSWORD_DEFAULT)]);
                    $uid = (int)db()->lastInsertId();
                    ensure_student($uid);
                    $mat = val('SELECT matricule FROM utilisateurs WHERE id = ?', [$uid]);
                    $n++;
                } catch (PDOException $e) { $err = db_error($e); $tmp = ''; }
            }
            $out[] = [$r['nom'], $r['postnom'] ?? '', $r['prenom'] ?? '', $email, $mat, $err ?: 'Compte créé', $tmp];
        }
        log_action('Import d\'étudiants', "{$n} compte(s) créé(s) sur " . count($out));
        csv_out('resultat-import-etudiants', ['Nom', 'Postnom', 'Prénom', 'Email', 'Matricule', 'Résultat', 'Mot de passe provisoire'], $out);
    }
    layout_start('Importer des étudiants', 'etudiants', 'Créez plusieurs comptes à partir d\'un fichier Excel enregistré en CSV.', btn('admin.php?m=etudiants', 'Retour', 'fa-arrow-left', 'btn btn-line'));
    ?>
    <div class="grid-2">
      <section class="panel"><h3>1. Remplir le modèle</h3><p class="muted">Une ligne par étudiant. Nom, prénom et adresse électronique sont obligatoires. Niveau : M1 ou M2. Parcours : 1 à 10. Le matricule est créé s'il est vide.</p><?= btn('admin.php?m=etudiants&a=import&modele=1', 'Télécharger le modèle', 'fa-file-csv', 'btn btn-line') ?></section>
      <form method="post" enctype="multipart/form-data" class="panel form" action="admin.php?m=etudiants&a=import"><?= csrf_field() ?><h3>2. Importer</h3>
        <div class="fields one"><div class="field"><label for="f">Fichier CSV (2 Mo au maximum)</label><input id="f" type="file" name="fichier" accept=".csv,text/csv" required></div></div>
        <p class="muted small">Un fichier de résultat se télécharge aussitôt : il contient les mots de passe provisoires à remettre à chaque étudiant. Gardez-le en lieu sûr, il ne sera plus disponible.</p>
        <button class="btn btn-dark">Importer les étudiants</button></form>
    </div>
    <?php
    layout_end();
}

function reenrol(int $id): void
{
    $niv = input('niveau') === 'M2' ? 'M2' : null;
    $n = 0;
    if ($id === (int)annee()['id']) foreach (array_map('intval', (array)($_POST['uids'] ?? [])) as $uid)
        $n += q("UPDATE utilisateurs SET annee_id = ?, niveau = COALESCE(?, niveau) WHERE id = ? AND role = 'apprenant'", [$id, $niv, $uid])->rowCount();
    if ($n) log_action('Réinscription', "{$n} étudiant(s), " . annee()['libelle']);
    flash($n ? "{$n} étudiant(s) réinscrit(s)." : 'Cochez au moins un étudiant.', $n ? 'ok' : 'err');
    redirect("admin.php?m=annees&a=view&id={$id}");
}

function reply_contact(int $id): void
{
    $c = one('SELECT * FROM contacts WHERE id = ?', [$id]);
    $txt = (string)input('reponse');
    if (!$c || $txt === '') redirect("admin.php?m=contacts&a=view&id={$id}");
    if (send_mail($c['email'], 'Re : ' . $c['objet'] . ', GPE Kinshasa', $txt . "\n\n---\nVotre message du " . fdate($c['created_at']) . " :\n" . $c['message'])) {
        q("UPDATE contacts SET statut = 'Traité' WHERE id = ?", [$id]);
        q("INSERT INTO notes_internes (entite, entite_id, auteur_id, texte) VALUES ('contacts', ?, ?, ?)", [$id, user()['id'], "Réponse envoyée :\n" . $txt]);
        log_action('Réponse à un message', '#' . $id);
        flash('Réponse envoyée. Le message est classé « Traité ».');
    } else {
        $_SESSION['reponse'][$id] = $txt;
        flash('Ce serveur n\'a pas pu envoyer le courriel. Votre texte est conservé : utilisez « Ouvrir ma messagerie ».', 'err');
    }
    redirect("admin.php?m=contacts&a=view&id={$id}");
}

/* ---------- Newsletters ---------- */
function campaign_left(int $id): int
{
    return (int)val('SELECT COUNT(*) FROM newsletter n WHERE n.consentement = 1 AND NOT EXISTS (SELECT 1 FROM campagnes_envois e WHERE e.campagne_id = ? AND e.abonne_id = n.id)', [$id]);
}
function campaign_body(array $c, string $jeton): string
{
    return $c['contenu'] . "\n\n---\nProgramme GPE, Université de Kinshasa\nSe désabonner : " . rtrim(param('url_site'), '/') . '/api/desabonnement.php?j=' . $jeton;
}
function campaign_test(int $id): void
{
    $c = one('SELECT * FROM campagnes WHERE id = ?', [$id]);
    $ok = $c && send_mail(user()['email'], '[Essai] ' . $c['objet'], campaign_body($c, 'essai'));
    flash($ok ? 'Essai envoyé à ' . user()['email'] . '.' : 'Ce serveur n\'a pas pu envoyer le courriel. L\'envoi fonctionnera chez un hébergeur avec messagerie.', $ok ? 'ok' : 'err');
    redirect("admin.php?m=campagnes&a=view&id={$id}");
}
/** Envoi par lots de 40 pour rester dans les limites des hébergeurs. */
function campaign_send(int $id): void
{
    $c = one('SELECT * FROM campagnes WHERE id = ?', [$id]);
    $back = "admin.php?m=campagnes&a=view&id={$id}";
    if (!$c || $c['statut'] === 'envoyee') redirect($back);
    $sent = 0; $fail = 0;
    foreach (all('SELECT * FROM newsletter n WHERE n.consentement = 1 AND NOT EXISTS (SELECT 1 FROM campagnes_envois e WHERE e.campagne_id = ? AND e.abonne_id = n.id) ORDER BY n.id LIMIT 40', [$id]) as $n) {
        if (!$n['jeton']) { $n['jeton'] = bin2hex(random_bytes(16)); q('UPDATE newsletter SET jeton = ? WHERE id = ?', [$n['jeton'], $n['id']]); }
        if (send_mail($n['email'], $c['objet'], campaign_body($c, $n['jeton']))) { q('INSERT IGNORE INTO campagnes_envois (campagne_id, abonne_id) VALUES (?, ?)', [$id, $n['id']]); $sent++; }
        elseif (++$fail >= 3) break;
    }
    if ($sent) q("UPDATE campagnes SET statut = 'en_cours' WHERE id = ?", [$id]);
    $left = campaign_left($id);
    if ($sent && !$left) { q("UPDATE campagnes SET statut = 'envoyee', envoyee_le = NOW() WHERE id = ?", [$id]); log_action('Newsletter envoyée', $c['objet']); }
    if (!$sent) flash('Aucun courriel n\'est parti : ce serveur n\'a pas de messagerie. L\'envoi fonctionnera chez un hébergeur avec messagerie.', 'err');
    else flash("{$sent} courriel(s) envoyé(s)." . ($left ? " Il reste {$left} abonné(s) : cliquez sur « Continuer l'envoi »." : ' Envoi terminé.'));
    redirect($back);
}

/* ======================================================================
   Paramètres
   ====================================================================== */
function settings_page(): void
{
    $fields = [
        'Cotes' => ['poids_tp' => ['Pondération TP (%)', 'number'], 'poids_td' => ['Pondération TD (%)', 'number'], 'poids_examen' => ['Pondération examen (%)', 'number'], 'seuil_rachat' => ['Note minimale pour compenser un cours dans son UE (/20)', 'number']],
        'Cours en ligne et application' => [
            'paiement_prestataire' => ['Prestataire de paiement', 'select', PRESTATAIRES], 'paiement_mode' => ['Mode', 'select', ['test' => 'Test', 'production' => 'Production (vrais paiements)']],
            'taux_cdf' => ['Taux : 1 USD en francs congolais (CinetPay)', 'text'], 'lien_application' => ['Lien de téléchargement de l\'application (vide : « Bientôt disponible »)', 'text']],
        'Documents et courriels' => ['directeur_gpe' => ['Directeur du GPE (signature des documents)', 'text'], 'email_expediteur' => ['Adresse d\'envoi des courriels', 'email'], 'url_site' => ['Adresse du site', 'url']],
    ];
    if (is_post()) {
        csrf_check();
        $v = [];
        foreach ($fields as $g) foreach ($g as $k => $f) $v[$k] = str_replace(',', '.', (string)input($k));
        foreach (['directeur_gpe', 'lien_application'] as $k) $v[$k] = (string)input($k);
        $w = array_map('intval', [$v['poids_tp'], $v['poids_td'], $v['poids_examen']]);
        if (array_sum($w) !== 100 || min($w) < 0) flash('Le total des trois pondérations doit être égal à 100 %.', 'err');
        elseif (!is_numeric($v['seuil_rachat']) || $v['seuil_rachat'] < 0 || $v['seuil_rachat'] > 10) flash('La note minimale de compensation doit être comprise entre 0 et 10.', 'err');
        elseif (!filter_var($v['email_expediteur'], FILTER_VALIDATE_EMAIL)) flash('Adresse d\'envoi invalide.', 'err');
        elseif (!isset(PRESTATAIRES[$v['paiement_prestataire']]) || !in_array($v['paiement_mode'], ['test', 'production'], true)) flash('Choisissez un prestataire et un mode de paiement.', 'err');
        elseif ($v['taux_cdf'] !== '' && (!is_numeric($v['taux_cdf']) || $v['taux_cdf'] <= 0)) flash('Le taux en francs congolais doit être un nombre positif.', 'err');
        elseif ($v['lien_application'] !== '' && !preg_match('~^https://[^\s]+$~', $v['lien_application'])) flash('Le lien de l\'application doit commencer par https://', 'err');
        elseif (!preg_match('~^https?://[^\s]+$~', $v['url_site'])) flash('L\'adresse du site doit commencer par https://', 'err');
        else {
            foreach ($v as $k => $x) q('UPDATE parametres SET valeur = ? WHERE cle = ?', [$x, $k]);
            log_action('Paramètres modifiés');
            flash('Paramètres enregistrés.');
        }
        redirect('admin.php?m=parametres');
    }
    layout_start('Paramètres', 'parametres', 'Règles de calcul et informations reprises sur les documents.');
    echo '<form method="post" class="form" action="admin.php?m=parametres">' . csrf_field();
    foreach ($fields as $g => $list) {
        echo '<section class="panel"><h3>' . e($g) . '</h3><div class="fields">';
        foreach ($list as $k => $def) { [$l, $t] = $def;
            if ($t === 'select') {
                echo '<div class="field"><label for="' . $k . '">' . e($l) . '</label><select id="' . $k . '" name="' . $k . '">';
                foreach ($def[2] as $o => $ol) echo '<option value="' . e($o) . '"' . (param($k) === (string)$o ? ' selected' : '') . '>' . e($ol) . '</option>';
                echo '</select></div>';
                continue;
            }
            echo '<div class="field"><label for="' . $k . '">' . e($l) . '</label><input id="' . $k . '" name="' . $k . '" type="' . $t . '"' . ($t === 'number' ? ' min="0" max="100" step="any"' : '') . ' value="' . e(param($k)) . '"' . (in_array($k, ['taux_cdf', 'lien_application'], true) ? '' : ' required') . '></div>';
        }
        if ($g === 'Cours en ligne et application') echo pay_notice();
        echo '</div>' . ($g === 'Cotes' ? '<p class="muted small">La pondération s\'applique aux nouvelles feuilles de cotes ; chaque professeur peut l\'ajuster pour son cours. Le seuil s\'applique aux jurys encore ouverts.</p>' : '') . '</section>';
    }
    echo '<button class="btn btn-dark">Enregistrer</button></form>';
    layout_end();
}

/* ======================================================================
   Cours en ligne : programme, commandes, état du paiement
   ====================================================================== */
function pay_notice(): string
{
    $miss = pay_missing(pay_provider());
    $txt = 'Paiement en espèces au secrétariat : la commande reste « En attente » jusqu\'à ce qu\'un administrateur la valide. '
        . (pay_provider() === 'simulation' ? 'Mobile Money et carte affichent « Disponible bientôt » tant qu\'aucun prestataire n\'est choisi.' : ($miss ? 'Mobile Money et carte restent fermés : ' . $miss . '.' : 'Mobile Money et carte sont ouverts.'))
        . (pay_test() ? ' Mode test : seuls cet ordinateur et les administrateurs peuvent commander, et les commandes sont des essais.' : '');
    $ex = (int)val('SELECT COUNT(*) FROM cours_ligne WHERE publiee = 1 AND prix_exemple = 1');
    return '<p class="muted small" style="grid-column:1/-1;margin:0">' . e($txt) . ($ex ? ' ' . $ex . ' cours ont encore un prix d\'exemple : en production, ils s\'affichent « Prix sur demande » jusqu\'à confirmation dans leur fiche.' : '') . ' FreshPay n\'est pas proposé ici : sa documentation technique est remise avec le contrat.</p>';
}

function extra_cours_ligne(array $c): void
{
    $ls = all('SELECT * FROM lecons WHERE cours_id = ? ORDER BY ordre, id', [$c['id']]); ?>
    <section class="panel">
      <div class="panel-head"><h3>Programme</h3><?= btn('admin.php?m=lecons&a=new&cours_id=' . (int)$c['id'], 'Ajouter une leçon', 'fa-plus', 'btn btn-dark btn-sm') ?></div>
      <?php if (!$ls): ?><p class="muted">Aucune leçon.</p><?php else: ?><ul class="rows"><?php foreach ($ls as $l): $vide = trim((string)$l['contenu']) === '' && !$l['lien']; ?>
        <li><a href="admin.php?m=lecons&a=edit&id=<?= (int)$l['id'] ?>"><span class="avatar sm"><?= (int)$l['ordre'] ?></span><span class="grow"><strong><?= e($l['titre']) ?></strong><small><?= e($l['module']) ?><?= (int)$l['apercu'] ? ' · aperçu gratuit' : '' ?></small></span><?= $vide ? badge('À compléter', 'wait') : '' ?></a></li><?php endforeach; ?></ul><?php endif; ?>
      <div class="btn-row"><?php if ((int)$c['publiee']) echo btn('../cours.php?c=' . $c['slug'], 'Voir la fiche publique', 'fa-globe', 'btn btn-line btn-sm'); echo btn('mes-cours.php?c=' . (int)$c['id'], 'Voir comme un inscrit', 'fa-eye', 'btn btn-line btn-sm'); ?></div>
    </section>
    <?php
}

function extra_commande(array $m): void
{
    $essais = all('SELECT * FROM paiements WHERE commande_id = ? ORDER BY id DESC', [$m['id']]);
    $form = fn(string $a, string $label, string $msg, string $cls) => '<form method="post" class="inline" action="admin.php?m=commandes&a=' . $a . '&id=' . (int)$m['id'] . '" data-confirm="' . e($msg) . '" data-titre="' . e($label) . ' ?" data-ok="' . e($label) . '">' . csrf_field() . '<button class="btn ' . $cls . '">' . e($label) . '</button></form>'; ?>
    <section class="panel accent"><h3>Cours commandés</h3>
      <ul class="kv"><?php foreach (lignes_commande((int)$m['id']) as $l): ?><li><a href="admin.php?m=cours_ligne&a=view&id=<?= (int)$l['cours_id'] ?>"><span><?= e($l['titre']) ?></span><b class="nowrap"><?= e(prix($l['prix'])) ?></b></a></li><?php endforeach; ?></ul>
      <div class="btn-row"><?php
        echo btn('mes-commandes.php?ref=' . $m['reference'], 'Voir le reçu', 'fa-receipt', 'btn btn-line');
        if (in_array($m['statut'], ['En attente', 'À vérifier', 'Échouée'], true)) {
            echo $form('valider', $m['moyen'] === 'especes' ? 'Espèces reçues' : 'Valider le paiement', $m['moyen'] === 'especes' ? 'Confirmez que ' . prix($m['total']) . ' ont été reçus en espèces. Les cours seront ouverts au client.' : 'Vérifiez d\'abord que l\'argent est bien arrivé. Les cours seront ouverts au client.', 'btn-dark');
            echo $form('annuler', 'Annuler la commande', 'Le client ne pourra plus la payer.', 'btn-line');
        } elseif ($m['statut'] === 'Payée') echo $form('rembourser', 'Marquer remboursée', 'L\'accès aux cours sera fermé. Le remboursement lui-même se fait chez le prestataire de paiement.', 'btn-line');
      ?></div>
    </section>
    <section class="panel"><h3>Tentatives de paiement</h3><?php if (!$essais): ?><p class="muted">Aucune.</p><?php else: ?><ul class="rows"><?php foreach ($essais as $p): ?><li><span class="avatar sm"><i class="fa fa-credit-card"></i></span><span class="grow"><strong><?= e(PRESTATAIRES[$p['prestataire']] ?? $p['prestataire']) ?> · <?= e(number_format((float)$p['montant'], 2, ',', ' ') . ' ' . $p['devise']) ?></strong><small><?= e($p['ref_marchand']) ?><?= $p['transaction_id'] ? ' · ' . e($p['transaction_id']) : '' ?> · <?= fdate($p['created_at'], true) ?></small></span><?= badge($p['statut'], $p['statut'] === 'SUCCESS' ? 'ok' : 'mute') ?></li><?php endforeach; ?></ul><?php endif; ?></section>
    <?php
}
function order_back(int $id): void
{
    redirect('admin.php?m=commandes&a=view&id=' . $id);
}
function order_validate(int $id): void
{
    $m = one("SELECT * FROM commandes WHERE id = ? AND statut IN ('En attente', 'À vérifier', 'Échouée')", [$id]);
    if ($m && commande_payee($id)) { log_action('Paiement validé à la main', $m['reference']); flash('Paiement validé. Les cours sont ouverts au client.'); }
    else flash('Cette commande ne peut pas être validée.', 'err');
    order_back($id);
}
function order_cancel(int $id): void
{
    $st = q("UPDATE commandes SET statut = 'Annulée' WHERE id = ? AND statut IN ('En attente', 'À vérifier', 'Échouée')", [$id]);
    if ($st->rowCount()) { log_action('Commande annulée', '#' . $id); flash('Commande annulée.'); }
    order_back($id);
}
function order_refund(int $id): void
{
    $st = q("UPDATE commandes SET statut = 'Remboursée' WHERE id = ? AND statut = 'Payée'", [$id]);
    if ($st->rowCount()) { log_action('Commande remboursée', '#' . $id); flash('Commande marquée remboursée. L\'accès aux cours est fermé.'); }
    order_back($id);
}
