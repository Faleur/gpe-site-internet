<?php
/** Cours en ligne achetés : liste, lecture des leçons, progression, avis. */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/boutique.php';

$me = require_login();
$id = (int)input('c');
if (!$id) { liste($me); exit; }

$c = one(SQL_COURS . ' WHERE c.id = ?', [$id]);
if (!$c) { flash('Ce cours n\'existe plus.', 'err'); redirect('mes-cours.php'); }
$lecons = all('SELECT * FROM lecons WHERE cours_id = ? ORDER BY ordre, id', [$id]);
$ouvert = a_acces($id) || $me['role'] === 'admin' || ((int)$c['formateur_id'] === (int)$me['id']);
$l = null;
foreach ($lecons as $x) if ((int)$x['id'] === (int)input('l')) $l = $x;
if (!$ouvert && !($l && (int)$l['apercu'])) { flash('Ce cours s\'ouvre après le paiement.', 'err'); redirect((int)$c['publiee'] ? '../cours.php?c=' . $c['slug'] : 'mes-cours.php'); }

if (is_post()) {
    csrf_check();
    if (!a_acces($id)) { flash('Réservé aux personnes inscrites à ce cours.', 'err'); redirect('mes-cours.php?c=' . $id); }
    if (input('a') === 'vue' && $l) {
        q('INSERT IGNORE INTO lecons_vues (lecon_id, utilisateur_id) VALUES (?, ?)', [$l['id'], $me['id']]);
        $next = null;
        foreach ($lecons as $i => $x) if ($x['id'] === $l['id']) $next = $lecons[$i + 1] ?? null;
        if (!$next) flash('Dernière leçon terminée. Vous pouvez donner votre avis sur ce cours.');
        redirect('mes-cours.php?c=' . $id . ($next ? '&l=' . $next['id'] : ''));
    }
    if (input('a') === 'avis') {
        $n = (int)input('note');
        if ($n < 1 || $n > 5) flash('Choisissez une note de 1 à 5.', 'err');
        else {
            q("INSERT INTO avis_cours (cours_id, utilisateur_id, note, commentaire) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE note = VALUES(note), commentaire = VALUES(commentaire), statut = 'En attente'",
                [$id, $me['id'], $n, mb_substr((string)input('commentaire'), 0, 2000)]);
            flash('Merci. Votre avis sera publié après relecture par le GPE.');
        }
    }
    redirect('mes-cours.php?c=' . $id);
}

$vues = array_column(all('SELECT lecon_id FROM lecons_vues WHERE utilisateur_id = ?', [$me['id']]), 'lecon_id');
$fait = count(array_intersect(array_column($lecons, 'id'), $vues));
$avis = one('SELECT * FROM avis_cours WHERE cours_id = ? AND utilisateur_id = ?', [$id, $me['id']]);
layout_start($c['titre'], 'mes-cours', e(prof_cours($c)), btn('mes-cours.php', 'Mes cours en ligne', 'fa-arrow-left', 'btn btn-line'));
?>
<div class="grid-2 wide-left">
  <div class="stack">
  <?php if ($l): ?>
    <section class="panel"><small class="muted"><?= e($l['module']) ?></small><h2><?= e($l['titre']) ?></h2>
      <?php $yt = preg_match('~^https://(?:www\.)?(?:youtube\.com/watch\?v=|youtu\.be/)([\w-]{11})~', (string)$l['lien'], $mm) ? $mm[1] : null;
      if ($yt): ?><div class="lecon-video"><iframe src="https://www.youtube-nocookie.com/embed/<?= e($yt) ?>" title="<?= e($l['titre']) ?>" allowfullscreen loading="lazy"></iframe></div>
      <?php elseif (preg_match('~^https?://~', (string)$l['lien'])): ?><p><a class="btn btn-dark" href="<?= e($l['lien']) ?>" target="_blank" rel="noopener"><i class="fa <?= $l['type'] === 'video' ? 'fa-circle-play' : 'fa-file-arrow-down' ?>"></i><span><?= $l['type'] === 'video' ? 'Regarder la vidéo' : 'Ouvrir le document' ?></span></a></p><?php endif; ?>
      <?php if (trim((string)$l['contenu']) !== ''): ?><div class="pre"><?= nl2br(e($l['contenu'])) ?></div><?php elseif (!$l['lien']): ?><p class="muted">Le contenu de cette leçon n'est pas encore publié.</p><?php endif; ?>
      <?php if (a_acces($id)): ?><form method="post" action="mes-cours.php?c=<?= $id ?>&amp;l=<?= (int)$l['id'] ?>"><?= csrf_field() ?><button class="btn btn-dark" name="a" value="vue"><i class="fa fa-check"></i><span><?= in_array($l['id'], $vues) ? 'Leçon suivante' : 'Leçon terminée' ?></span></button></form>
      <?php elseif (!$ouvert): ?><div class="btn-row"><?= btn('../cours.php?c=' . $c['slug'], 'S\'inscrire à ce cours', 'fa-cart-plus', 'btn btn-dark') ?></div><?php endif; ?>
    </section>
  <?php else: ?>
    <section class="panel"><h3>Présentation</h3><p><?= nl2br(e($c['description'] ?: $c['resume'])) ?></p>
      <?php if ($lecons): $n = null; foreach ($lecons as $x) if (!in_array($x['id'], $vues)) { $n = $x; break; } ?>
      <?= btn('mes-cours.php?c=' . $id . '&l=' . (int)($n ?? $lecons[0])['id'], $n ? ($fait ? 'Continuer' : 'Commencer') : 'Revoir le cours', 'fa-play', 'btn btn-dark') ?><?php else: ?><p class="muted">Les leçons seront publiées prochainement.</p><?php endif; ?>
    </section>
    <?php if (a_acces($id)): ?>
    <section class="panel"><h3>Votre avis</h3>
      <?php if ($avis): ?><p class="muted small"><?= ['En attente' => 'Votre avis attend sa relecture par le GPE.', 'Publié' => 'Votre avis est publié. Une modification sera relue à nouveau.', 'Refusé' => 'Votre avis n\'a pas été publié. Vous pouvez le reformuler.'][$avis['statut']] ?></p><?php endif; ?>
      <form method="post" class="form" action="mes-cours.php?c=<?= $id ?>"><?= csrf_field() ?><div class="fields one"><div class="field"><label for="note">Note</label><select id="note" name="note"><option value="">Choisir</option><?php foreach ([5 => 'Excellent', 4 => 'Très bien', 3 => 'Bien', 2 => 'Moyen', 1 => 'Insuffisant'] as $k => $t): ?><option value="<?= $k ?>" <?= (int)($avis['note'] ?? 0) === $k ? 'selected' : '' ?>><?= $k ?> sur 5 · <?= $t ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="com">Commentaire</label><textarea id="com" name="commentaire" rows="4" maxlength="2000"><?= e($avis['commentaire'] ?? '') ?></textarea></div></div><button class="btn btn-dark" name="a" value="avis">Envoyer mon avis</button></form>
    </section><?php endif; ?>
  <?php endif; ?>
  </div>
  <section class="panel"><h3>Programme</h3>
    <?php if ($lecons && a_acces($id)): ?><div class="progress"><span>Progression</span><b><?= $fait ?>/<?= count($lecons) ?></b><i><em style="width:<?= round($fait / count($lecons) * 100) ?>%"></em></i></div><?php endif; ?>
    <ul class="rows"><?php foreach ($lecons as $x): $ok = $ouvert || (int)$x['apercu']; $ic = in_array($x['id'], $vues) ? 'fa-check' : ($ok ? ['texte' => 'fa-file-lines', 'video' => 'fa-circle-play', 'document' => 'fa-file-arrow-down'][$x['type']] : 'fa-lock'); ?>
      <li><?php if ($ok): ?><a href="mes-cours.php?c=<?= $id ?>&amp;l=<?= (int)$x['id'] ?>"<?= $l && $l['id'] === $x['id'] ? ' aria-current="true"' : '' ?>><?php endif; ?><span class="avatar sm<?= in_array($x['id'], $vues) ? ' gold' : '' ?>"><i class="fa <?= $ic ?>"></i></span><span class="grow"><strong><?= e($x['titre']) ?></strong><small><?= e($x['module']) ?></small></span><?php if ($ok): ?></a><?php endif; ?></li><?php endforeach; ?></ul>
  </section>
</div>
<?php layout_end();

function liste(array $me): void
{
    $cours = mes_cours_ligne((int)$me['id']);
    layout_start('Mes cours en ligne', 'mes-cours', 'Les cours que vous avez achetés.', btn('../catalogue.php', 'Voir le catalogue', 'fa-store', 'btn btn-dark'));
    if (!$cours): ?><section class="panel"><?= empty_state('Vous n\'avez pas encore de cours en ligne. Choisissez-en un dans le catalogue : il apparaîtra ici dès le paiement confirmé.', 'fa-laptop') ?></section>
    <?php else: ?><div class="shop-tiles"><?php foreach ($cours as $c): [$f, $n] = progression((int)$c['id'], (int)$me['id']); ?>
      <a class="panel" href="mes-cours.php?c=<?= (int)$c['id'] ?>"><img src="<?= e(image_cours($c, '../')) ?>" alt="" loading="lazy"><h3><?= e($c['titre']) ?></h3><div class="progress"><span><?= e($c['duree']) ?></span><b><?= $f ?>/<?= $n ?></b><i><em style="width:<?= $n ? round($f / $n * 100) : 0 ?>%"></em></i></div></a><?php endforeach; ?></div><?php endif;
    panneau_cours();
    layout_end();
}
