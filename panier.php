<?php
/** Panier : ajout, retrait, récapitulatif. */
require __DIR__ . '/espace/inc/site.php';
if (is_post()) {
    csrf_check();
    $id = (int)input('id');
    $a = input('a');
    if ($a === 'retirer') {
        panier_set(array_diff(panier_ids(), [$id]));
        flash('Cours retiré du panier.');
        redirect(input('vers') === 'paiement' && panier_ids() ? 'paiement.php' : 'panier.php');
    }
    $c = one('SELECT * FROM cours_ligne WHERE id = ? AND publiee = 1', [$id]);
    if (!$c || !achetable($c)) { flash('Ce cours n\'est pas disponible à l\'achat.', 'err'); redirect('catalogue.php'); }
    if (a_acces($id)) { flash('Vous êtes déjà inscrit à ce cours.'); redirect('espace/mes-cours.php?c=' . $id); }
    panier_set(array_merge(panier_ids(), [$id]));
    if ($a === 'acheter') redirect('paiement.php');
    flash('« ' . $c['titre'] . ' » est dans votre panier.');
    redirect('panier.php');
}
$cours = panier();
site_start('Votre panier', '', false);
shop_head('Votre panier', '', [['Catalogue', 'catalogue.php'], ['Panier', '']]);
?>
<section class="shop-sec"><div class="container">
<?php if (!$cours): ?>
  <div class="shop-empty"><i class="fa fa-cart-shopping"></i><h2>Votre panier est vide</h2><p>Parcourez le catalogue pour choisir un cours.</p><a class="shop-btn" href="catalogue.php">Voir le catalogue</a></div>
<?php else: etapes(1); ?>
  <div class="shop-two">
    <ul class="shop-items">
      <?php foreach ($cours as $c): ?><li><img src="<?= e(image_cours($c)) ?>" alt=""><div><h2><a href="cours.php?c=<?= e($c['slug']) ?>"><?= e($c['titre']) ?></a></h2><small><?= e($c['categorie']) ?> · <?= e($c['niveau']) ?><?= $c['duree'] ? ' · ' . e($c['duree']) : '' ?></small></div><strong><?= e(prix($c['prix'])) ?></strong>
        <form method="post" action="panier.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="shop-del" name="a" value="retirer" aria-label="Retirer <?= e($c['titre']) ?>"><i class="fa fa-trash"></i></button></form></li><?php endforeach; ?>
    </ul>
    <aside class="shop-box"><h2>Récapitulatif</h2><p class="shop-line"><span><?= count($cours) ?> cours</span><span><?= e(prix(total($cours))) ?></span></p><p class="shop-line total"><span>Total</span><b><?= e(prix(total($cours))) ?></b></p>
      <a class="shop-btn block" href="paiement.php">Procéder au paiement</a><a class="shop-btn line block" href="catalogue.php">Continuer mes achats</a></aside>
  </div>
<?php endif; ?>
</div></section>
<?php site_end();
