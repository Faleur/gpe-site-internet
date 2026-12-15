<?php
/** Étape 2 : vérification de la commande, choix du moyen de paiement, envoi vers le prestataire. */
require __DIR__ . '/espace/inc/site.php';
$cours = panier();
if (!$cours) { flash('Votre panier est vide.', 'err'); redirect('panier.php'); }
$u = user();
if (!$u) $_SESSION['retour'] = 'paiement.php';
elseif (!empty($u['doit_changer_mdp'])) { flash('Choisissez un mot de passe personnel pour continuer.', 'err'); redirect('espace/profil.php'); }
$total = total($cours);
$ouvert = $u && ($total == 0.0 || pay_open());
$err = '';
$moyen = isset(MOYENS[(string)input('moyen')]) ? input('moyen') : 'carte';

if (is_post()) {
    csrf_check();
    if (!$u) redirect('paiement.php');
    if (empty($_POST['accord'])) $err = 'Cochez la case d\'accord pour continuer.';
    elseif (abs((float)input('total') - $total) > 0.004) $err = 'Le contenu ou le prix de votre commande a changé. Vérifiez le nouveau total avant de payer.';
    elseif (!$ouvert) $err = 'Le paiement en ligne n\'est pas encore ouvert.';
    else {
        $cmd = creer_commande($u, $cours, $moyen);
        if ($total == 0.0) { commande_payee((int)$cmd['id']); redirect('commande.php?ref=' . $cmd['reference']); }
        try { redirect(pay_start($cmd, $u)); }
        catch (RuntimeException $x) { $err = $x->getMessage() . ' Aucun montant n\'a été débité. Réessayez dans quelques minutes.'; }
    }
}
site_start('Finaliser votre inscription', '', false);
shop_head('Finaliser votre inscription', '', [['Panier', 'panier.php'], ['Paiement', '']]);
?>
<section class="shop-sec"><div class="container">
  <?php etapes(2); if ($err): ?><p class="shop-flash err" role="alert"><i class="fa fa-triangle-exclamation"></i><span><?= e($err) ?></span></p><?php endif; ?>
  <div class="shop-two">
    <div class="shop-stack">
      <section class="shop-block"><header><b>1</b><h2>Votre commande</h2><a href="panier.php">Modifier le panier</a></header>
        <ul class="shop-items small"><?php foreach ($cours as $c): ?><li><img src="<?= e(image_cours($c)) ?>" alt=""><div><h3><?= e($c['titre']) ?></h3><small><?= e($c['niveau']) ?><?= $c['duree'] ? ' · ' . e($c['duree']) : '' ?></small></div><strong><?= e(prix($c['prix'])) ?></strong>
          <form method="post" action="panier.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="vers" value="paiement"><button class="shop-del" name="a" value="retirer" aria-label="Retirer <?= e($c['titre']) ?>"><i class="fa fa-trash"></i></button></form></li><?php endforeach; ?></ul>
      </section>
      <?php if (!$u): ?>
      <section class="shop-block"><header><b>2</b><h2>Votre compte</h2></header>
        <p>Connectez-vous ou créez un compte : vos cours y seront accessibles après le paiement. Votre panier est conservé.</p>
        <p class="shop-actions"><a class="shop-btn" href="connexion.html?retour=paiement">Se connecter</a><a class="shop-btn line" href="espace/inscription.php">Créer un compte</a></p>
      </section>
      <?php elseif ($total > 0): ?>
      <section class="shop-block"><header><b>2</b><h2>Mode de paiement</h2></header>
        <div class="shop-pay" role="radiogroup" aria-label="Mode de paiement">
          <label><input type="radio" name="moyen" value="carte" form="payer" <?= $moyen === 'carte' ? 'checked' : '' ?>><i class="fa fa-credit-card"></i><span><b>Carte bancaire</b><small>Visa, Mastercard</small></span></label>
          <label><input type="radio" name="moyen" value="mobile" form="payer" <?= $moyen === 'mobile' ? 'checked' : '' ?>><i class="fa fa-mobile-screen-button"></i><span><b>Mobile Money</b><small>M-Pesa, Airtel Money, Orange Money</small></span></label>
        </div>
        <p class="shop-note"><i class="fa fa-lock"></i><span>Vous payez sur la page du prestataire. Le GPE ne voit et ne conserve ni numéro de carte ni code Mobile Money.</span></p>
        <details class="shop-guide"><summary>Guide de paiement</summary><ol><li>Choisissez la carte ou Mobile Money, puis cliquez sur « Payer ».</li><li>Sur la page du prestataire, entrez votre numéro de carte ou de téléphone.</li><li>Validez sur votre téléphone ou avec le code envoyé par votre banque.</li><li>Vous revenez ici : le cours s'ouvre dès que le paiement est confirmé.</li></ol></details>
      </section>
      <?php endif; ?>
    </div>
    <aside class="shop-box"><h2>Récapitulatif</h2>
      <?php foreach ($cours as $c): ?><p class="shop-line"><span><?= e($c['titre']) ?></span><span><?= e(prix($c['prix'])) ?></span></p><?php endforeach; ?>
      <p class="shop-line total"><span>Total à payer</span><b><?= e(prix($total)) ?></b></p>
      <?php if ($u): ?><form id="payer" method="post" action="paiement.php"><?= csrf_field() ?><input type="hidden" name="total" value="<?= e($total) ?>">
        <p class="shop-who"><small>Commande au nom de</small><b><?= e(fullname($u)) ?></b><small><?= e($u['email']) ?></small></p>
        <label class="shop-ok"><input type="checkbox" name="accord" value="1" required><span>J'ai vérifié ma commande et j'accepte que mes données servent à la traiter (<a href="confidentialite.html" target="_blank" rel="noopener">confidentialité</a>).</span></label>
        <?php if ($ouvert): ?><button class="shop-btn block"><?= $total > 0 ? 'Payer ' . e(prix($total)) : 'Confirmer l\'inscription' ?></button>
        <?php else: ?><p class="shop-flash err"><i class="fa fa-clock"></i><span>Le paiement en ligne ouvrira bientôt. Pour vous inscrire dès maintenant, écrivez-nous.</span></p><a class="shop-btn block" href="contact.html?objet=<?= rawurlencode('Inscription à un cours en ligne') ?>">Écrire au GPE</a><?php endif; ?>
      </form><?php endif; ?>
    </aside>
  </div>
</div></section>
<?php site_end();
