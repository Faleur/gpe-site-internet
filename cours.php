<?php
/** Fiche d'un cours en ligne. */
require __DIR__ . '/espace/inc/site.php';
$c = cours_par_slug((string)(is_string($_GET['c'] ?? null) ? $_GET['c'] : ''));
if (!$c) {
    http_response_code(404);
    site_start('Cours introuvable', '', false);
    echo '<section class="shop-sec"><div class="container"><div class="shop-empty"><i class="fa fa-book-open"></i><h1>Ce cours n\'est plus disponible</h1><p>Il a peut-être été retiré du catalogue.</p><a class="shop-btn" href="catalogue.php">Voir le catalogue</a></div></div></section>';
    site_end();
    exit;
}
$id = (int)$c['id'];
$modules = [];
foreach (all('SELECT id, module, titre, type, apercu, contenu, lien FROM lecons WHERE cours_id = ? ORDER BY ordre, id', [$id]) as $l) $modules[$l['module']][] = $l;
$nb = array_sum(array_map('count', $modules));
$avis = all("SELECT a.*, u.prenom, u.nom FROM avis_cours a JOIN utilisateurs u ON u.id = a.utilisateur_id WHERE a.cours_id = ? AND a.statut = 'Publié' ORDER BY a.created_at DESC LIMIT 30", [$id]);
$autres = all(SQL_COURS . ' WHERE c.publiee = 1 AND c.id <> ? ORDER BY c.categorie = ? DESC, c.id LIMIT 4', [$id, $c['categorie']]);
$objectifs = lignes($c['objectifs']);
$prerequis = lignes($c['prerequis']);
$inclus = lignes($c['inclus']);
if ($nb) array_unshift($inclus, $nb . ' leçon' . ($nb > 1 ? 's' : ''));
if ($c['duree']) array_unshift($inclus, 'Durée : ' . $c['duree']);
if ($c['certificat']) $inclus[] = 'Certificat délivré par le GPE';
$inclus[] = 'Accès depuis votre espace personnel';
$demande = 'contact.html?objet=' . rawurlencode('Cours en ligne : ' . $c['titre']);
$tags = array_filter(array_map('trim', explode(',', (string)$c['mots_cles'])));
$icones = ['texte' => 'fa-file-lines', 'video' => 'fa-circle-play', 'document' => 'fa-file-arrow-down'];
site_start($c['titre'], $c['resume']);
shop_head($c['titre'], $c['resume'], [['Catalogue', 'catalogue.php'], [$c['titre'], '']]);
?>
<section class="shop-sec"><div class="container shop-course">
  <div class="shop-course-main">
    <div class="shop-course-img"><img src="<?= e(image_cours($c)) ?>" alt=""><span><?= e($c['niveau']) ?></span><span><?= e($c['categorie']) ?></span></div>
    <p class="shop-by"><span class="shop-avatar"><i class="fa fa-chalkboard-user"></i></span><span><small>Proposé par</small><b><?= e(prof_cours($c)) ?></b></span>
      <?php if ($c['nb_avis']): ?><span class="shop-by-note"><?= etoiles($c['moyenne']) ?> <?= e(str_replace('.', ',', $c['moyenne'])) ?> (<?= (int)$c['nb_avis'] ?> avis)</span><?php endif; ?></p>
    <div class="shop-tabs" data-tabs>
      <div class="shop-tablist" role="tablist" aria-label="Détails du cours">
        <?php foreach (['vue' => 'Vue d\'ensemble', 'programme' => 'Programme', 'instructeur' => 'Instructeur', 'avis' => 'Avis'] as $k => $l): ?><button type="button" role="tab" id="t-<?= $k ?>" aria-controls="p-<?= $k ?>" aria-selected="<?= $k === 'vue' ? 'true' : 'false' ?>"<?= $k === 'vue' ? '' : ' tabindex="-1"' ?>><?= $l ?></button><?php endforeach; ?>
      </div>
      <div role="tabpanel" id="p-vue" aria-labelledby="t-vue">
        <?php if ($objectifs): ?><h2>Ce que vous allez apprendre</h2><ul class="shop-checks"><?php foreach ($objectifs as $o): ?><li><i class="fa fa-check"></i><?= e($o) ?></li><?php endforeach; ?></ul><?php endif; ?>
        <h2>Description</h2><p><?= nl2br(e($c['description'] ?: $c['resume'])) ?></p>
        <?php if ($tags): ?><p class="shop-tags"><?php foreach ($tags as $t): ?><a href="catalogue.php?q=<?= rawurlencode($t) ?>"><?= e($t) ?></a><?php endforeach; ?></p><?php endif; ?>
        <h2>Prérequis</h2><?php if ($prerequis): ?><ul class="shop-list"><?php foreach ($prerequis as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul><?php else: ?><p>Aucun prérequis indiqué pour ce cours.</p><?php endif; ?>
      </div>
      <div role="tabpanel" id="p-programme" aria-labelledby="t-programme">
        <h2>Programme du cours</h2>
        <?php if (!$modules): ?><p>Le programme détaillé sera publié prochainement.</p><?php endif; ?>
        <?php foreach ($modules as $m => $ls): ?><details class="shop-mod" open><summary><?= e($m) ?><small><?= count($ls) ?> leçon<?= count($ls) > 1 ? 's' : '' ?></small></summary><ul>
          <?php foreach ($ls as $l): $libre = (int)$l['apercu'] && (trim((string)$l['contenu']) !== '' || $l['lien']); ?><li><i class="fa <?= $icones[$l['type']] ?>"></i><span><?= e($l['titre']) ?></span><?php if ($libre): ?><a href="espace/mes-cours.php?c=<?= $id ?>&amp;l=<?= (int)$l['id'] ?>">Aperçu gratuit</a><?php else: ?><i class="fa fa-lock" title="Réservé aux inscrits"></i><?php endif; ?></li><?php endforeach; ?>
        </ul></details><?php endforeach; ?>
      </div>
      <div role="tabpanel" id="p-instructeur" aria-labelledby="t-instructeur">
        <h2><?= e(prof_cours($c)) ?></h2>
        <p><?= e($c['prof_specialite'] ?: 'Programme de Formation en Gestion de la Politique Économique, Université de Kinshasa.') ?></p>
        <p><a class="shop-btn line" href="enseignants.html">Voir nos enseignants</a></p>
      </div>
      <div role="tabpanel" id="p-avis" aria-labelledby="t-avis">
        <h2>Avis des inscrits</h2>
        <?php if (!$avis): ?><p>Pas encore d'avis. Les personnes inscrites à ce cours peuvent en déposer un depuis leur espace.</p><?php endif; ?>
        <?php foreach ($avis as $a): ?><article class="shop-review"><p><?= etoiles($a['note']) ?> <b><?= e($a['prenom'] . ' ' . mb_substr($a['nom'], 0, 1)) ?>.</b> <small><?= fdate($a['created_at']) ?></small></p><p><?= nl2br(e($a['commentaire'])) ?></p></article><?php endforeach; ?>
      </div>
    </div>
  </div>
  <aside class="shop-box">
    <p class="shop-price"><?= e(prix_cours($c)) ?></p>
    <?php if (a_acces($id)): ?>
      <p>Vous êtes inscrit à ce cours.</p><a class="shop-btn block" href="espace/mes-cours.php?c=<?= $id ?>">Ouvrir le cours</a>
    <?php elseif (!achetable($c)): ?>
      <p>Le tarif de ce cours vous est communiqué sur demande.</p><a class="shop-btn block" href="<?= e($demande) ?>">Demander le tarif</a>
    <?php else: ?>
      <form method="post" action="panier.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
        <button class="shop-btn block" name="a" value="acheter">S'inscrire maintenant</button>
        <?php if (in_array($id, panier_ids(), true)): ?><a class="shop-btn line block" href="panier.php"><i class="fa fa-check"></i>Voir le panier</a>
        <?php else: ?><button class="shop-btn line block" name="a" value="ajouter"><i class="fa fa-cart-plus"></i>Ajouter au panier</button><?php endif; ?>
      </form>
    <?php endif; ?>
    <h2>Ce cours comprend</h2>
    <ul class="shop-checks one"><?php foreach ($inclus as $i): ?><li><i class="fa fa-check"></i><?= e($i) ?></li><?php endforeach; ?></ul>
    <p class="shop-help">Une question ? <a href="<?= e($demande) ?>">Écrire au GPE</a></p>
  </aside>
</div></section>
<?php if ($autres): ?><section class="shop-sec alt"><div class="container"><h2 class="shop-h2">Cours similaires</h2><div class="shop-grid four"><?php foreach ($autres as $a) carte_cours($a); ?></div></div></section><?php endif; ?>
<?php site_end();
