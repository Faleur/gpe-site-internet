<?php
/** Étape 3 : résultat du paiement. Le statut vient de la base ou du prestataire, jamais de l'adresse de retour. */
require __DIR__ . '/espace/inc/site.php';
$ref = (string)(is_string($_GET['ref'] ?? null) ? $_GET['ref'] : '');
if (!user()) {
    if (preg_match('/^GPE-\d{6}-[0-9A-F]{6}$/', $ref)) $_SESSION['retour'] = 'commande.php?ref=' . $ref;
    redirect('connexion.html?retour=espace');
}
$m = ma_commande($ref);
if (!$m) { flash('Commande introuvable.', 'err'); redirect('panier.php'); }
$p = one('SELECT * FROM paiements WHERE commande_id = ? ORDER BY id DESC LIMIT 1', [$m['id']]);
if ($p && in_array($m['statut'], ['En attente', 'Échouée'], true)) {
    if (is_string($_GET['t'] ?? null)) pay_claim($p, $_GET['t']);
    else try { pay_refresh($p); } catch (RuntimeException $x) { /* le statut reste en attente */ }
    $m = ma_commande($ref);
}
$l = lignes_commande((int)$m['id']);
$paid = $m['statut'] === 'Payée';
if ($paid) panier_set(array_diff(panier_ids(), array_map('intval', array_column($l, 'cours_id'))));
[$ic, $h, $txt] = [
    'Payée' => ['fa-circle-check', 'Inscription confirmée', 'Votre paiement est confirmé. Vos cours sont ouverts dans votre espace personnel.'],
    'En attente' => $m['moyen'] === 'especes' ? ['fa-money-bill-wave', 'Commande enregistrée', 'Réglez le montant ci-dessous en espèces au secrétariat du GPE, en indiquant la référence de la commande. Vos cours s\'ouvriront dans votre espace dès que le GPE aura enregistré votre paiement.']
        : ['fa-clock', 'Paiement en attente', 'Nous attendons la confirmation du prestataire. Si vous venez de payer, actualisez cette page dans quelques instants.'],
    'À vérifier' => ['fa-clock', 'Paiement en cours de vérification', 'Le prestataire nous a signalé votre paiement. Le GPE le vérifie avant d\'ouvrir vos cours.'],
    'Échouée' => ['fa-circle-xmark', 'Le paiement n\'a pas abouti', 'Votre panier est conservé : vous pouvez réessayer ou choisir un autre moyen de paiement.'],
    'Annulée' => ['fa-circle-xmark', 'Commande annulée', 'Cette commande a été annulée.'],
    'Remboursée' => ['fa-rotate-left', 'Commande remboursée', 'Cette commande a été remboursée.'],
][$m['statut']];
site_start($h, '', false);
shop_head($paid ? 'Merci !' : 'Votre commande', '', [['Catalogue', 'catalogue.php'], ['Confirmation', '']]);
?>
<section class="shop-sec"><div class="container shop-narrow">
  <?php etapes($paid || $m['moyen'] === 'especes' ? 4 : 3); ?>
  <div class="shop-block shop-result"><i class="fa <?= $ic ?>"></i><h2><?= e($h) ?></h2><p><?= e($txt) ?></p>
    <p class="shop-line"><span>Référence</span><b><?= e($m['reference']) ?></b></p>
    <?php foreach ($l as $x): ?><p class="shop-line"><span><?= e($x['titre']) ?></span><span><?= e(prix($x['prix'])) ?></span></p><?php endforeach; ?>
    <p class="shop-line total"><span>Total</span><b><?= e(prix($m['total'])) ?></b></p>
    <p class="shop-actions center"><?php if ($paid): ?><a class="shop-btn" href="espace/mes-cours.php">Ouvrir mes cours</a><a class="shop-btn line" href="espace/mes-commandes.php?ref=<?= e($m['reference']) ?>">Voir le reçu</a>
      <?php elseif ($m['statut'] === 'Échouée'): ?><a class="shop-btn" href="<?= panier_ids() ? 'paiement.php' : 'catalogue.php' ?>">Réessayer</a><a class="shop-btn line" href="contact.html">Demander de l'aide</a>
      <?php elseif ($m['statut'] === 'En attente' && $m['moyen'] === 'especes'): ?><a class="shop-btn" href="espace/mes-commandes.php">Mes commandes</a><a class="shop-btn line" href="contact.html">Où se trouve le secrétariat ?</a>
      <?php elseif ($m['statut'] === 'En attente'): ?><a class="shop-btn" href="commande.php?ref=<?= e($m['reference']) ?>">Actualiser</a><a class="shop-btn line" href="paiement.php">Revenir au paiement</a>
      <?php else: ?><a class="shop-btn" href="espace/mes-commandes.php">Mes commandes</a><?php endif; ?></p>
  </div>
</div></section>
<?php site_end();
