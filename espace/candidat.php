<?php
/** Espace candidat : suivi de la pré-candidature. */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/boutique.php';

$me = require_login(['candidat']);
$cands = all('SELECT * FROM candidatures WHERE email = ? ORDER BY created_at DESC', [strtolower($me['email'])]);
$parcours = parcours_list();
$steps = ['En attente' => 'Dossier reçu', 'Étude du dossier' => 'Étude du dossier', 'Entretien' => 'Entretien', 'Admis' => 'Décision'];
$order = array_keys($steps);

layout_start('Ma candidature', 'dashboard', 'Rentrée d\'octobre 2027 · Master en politique économique',
    btn('../espace-candidat.html#dossier', $cands ? 'Nouvelle pré-candidature' : 'Déposer ma pré-candidature', 'fa-file-signature', 'btn btn-dark'));

annonces_panel('candidat');
if (!$cands): ?>
  <section class="panel hero-panel">
    <span class="eyebrow">Étape 1</span>
    <h2>Déposez votre pré-candidature</h2>
    <p>Aucun dossier n'est encore relié à <b><?= e($me['email']) ?></b>. Remplissez le formulaire de pré-candidature avec cette même adresse : il apparaîtra ici automatiquement, avec son statut.</p>
    <div class="btn-row"><?= btn('../espace-candidat.html#dossier', 'Déposer ma pré-candidature', 'fa-arrow-right', 'btn btn-dark') ?><?= btn('../admissions.html', 'Conditions d\'admission', 'fa-circle-info', 'btn btn-line') ?></div>
  </section>
<?php else: foreach ($cands as $c):
    $refused = $c['statut'] === 'Refusé';
    $pos = $refused ? count($order) - 1 : (int)array_search($c['statut'], $order, true); ?>
  <section class="panel">
    <div class="panel-head"><h3>Dossier <code>GPE-2027-<?= str_pad((string)$c['id'], 4, '0', STR_PAD_LEFT) ?></code></h3><?= badge($c['statut']) ?></div>
    <ol class="track">
      <?php $i = 0; foreach ($steps as $k => $lab): $state = $i < $pos ? 'done' : ($i === $pos ? 'now' : ''); ?>
        <li class="<?= $state ?><?= $refused && $i === $pos ? ' ko' : '' ?>"><span><?= $i < $pos ? '<i class="fa fa-check"></i>' : $i + 1 ?></span><b><?= e($i === $pos && $k === 'Admis' || ($refused && $i === $pos) ? $c['statut'] : $lab) ?></b></li>
      <?php $i++; endforeach; ?>
    </ol>
    <dl class="dl cols">
      <dt>Parcours</dt><dd>P<?= (int)$c['parcours_numero'] ?> · <?= e($parcours[(int)$c['parcours_numero']] ?? $c['parcours_nom']) ?></dd>
      <dt>Profil</dt><dd><?= e($c['profil']) ?></dd>
      <dt>Demande de bourse</dt><dd><?= e($c['demande_bourse']) ?></dd>
      <dt>Déposé le</dt><dd><?= fdate($c['created_at']) ?></dd>
    </dl>
    <p class="muted small">
      <?php switch ($c['statut']) {
          case 'Admis': echo 'Félicitations ! Le secrétariat vous contactera pour l\'inscription administrative et l\'ouverture de votre espace étudiant.'; break;
          case 'Entretien': echo 'Vous serez convoqué à un entretien. Surveillez votre messagerie et votre téléphone.'; break;
          case 'Refusé': echo 'Votre dossier n\'a pas été retenu cette année. Vous pouvez candidater à nouveau à la prochaine session ou à un certificat exécutif.'; break;
          case 'Étude du dossier': echo 'Votre dossier est en cours d\'examen par la commission pédagogique.'; break;
          default: echo 'Votre dossier est bien reçu. Il sera examiné après la clôture des dépôts.';
      } ?>
    </p>
  </section>
<?php endforeach; endif; ?>
<div class="grid-2">
  <section class="panel"><h3><i class="fa fa-calendar-days"></i> Calendrier</h3><p class="muted">Dates des dépôts, des entretiens et de la rentrée.</p><?= btn('../admissions.html#calendrier', 'Voir le calendrier', 'fa-arrow-right', 'btn btn-line btn-sm') ?></section>
  <section class="panel"><h3><i class="fa fa-headset"></i> Une question ?</h3><p class="muted">Le service des admissions vous répond sous deux jours ouvrables.</p><?= btn('../contact.html?objet=Candidature', 'Écrire aux admissions', 'fa-envelope', 'btn btn-line btn-sm') ?></section>
</div>
<?php panneau_cours(); layout_end();
