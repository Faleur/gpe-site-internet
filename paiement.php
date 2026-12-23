<?php
/** Étape 2 : vérification de la commande, choix du moyen de paiement, envoi vers le prestataire. */
require __DIR__ . '/espace/inc/site.php';
$cours = panier();
if (!$cours) { flash('Votre panier est vide.', 'err'); redirect('panier.php'); }
$u = user();
if (!$u) $_SESSION['retour'] = 'paiement.php';
elseif (!empty($u['doit_changer_mdp'])) { flash('Choisissez un mot de passe personnel pour continuer.', 'err'); redirect('espace/profil.php'); }
$total = total($cours);
$actifs = moyens_actifs();
$ouvert = $u && ($total == 0.0 || shop_open());
$err = '';
$moyen = in_array((string)input('moyen'), $actifs, true) ? (string)input('moyen') : $actifs[0];

if (is_post()) {
    csrf_check();
    if (!$u) redirect('paiement.php');
    if (empty($_POST['accord'])) $err = 'Cochez la case d\'accord pour continuer.';
    elseif (abs((float)input('total') - $total) > 0.004) $err = 'Le contenu ou le prix de votre commande a changé. Vérifiez le nouveau total avant de payer.';
    elseif (!$ouvert) $err = 'Les inscriptions en ligne ne sont pas encore ouvertes.';
    elseif ($total > 0 && !in_array((string)input('moyen'), $actifs, true)) $err = 'Ce moyen de paiement sera disponible bientôt. Choisissez le paiement en espèces.';
    else {
        $cmd = creer_commande($u, $cours, $moyen);
        if ($total == 0.0) { commande_payee((int)$cmd['id']); redirect('commande.php?ref=' . $cmd['reference']); }
        if ($moyen === 'especes') {
            panier_set([]);
            if (!$cmd['test']) send_mail($cmd['email'], 'Votre commande ' . $cmd['reference'], "Bonjour,\n\nVotre commande {$cmd['reference']} est enregistrée. Montant à régler en espèces au secrétariat du GPE : " . prix($cmd['total'])
                . ".\nIndiquez cette référence au moment du paiement. Vos cours s'ouvriront dans votre espace dès que le GPE aura enregistré votre paiement.\n\nGPE Kinshasa");
            log_action('Commande en espèces', $cmd['reference'] . ' · ' . prix($cmd['total']));
            redirect('commande.php?ref=' . $cmd['reference']);
        }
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
          <?php foreach (['especes' => ['fa-money-bill-wave', 'Au secrétariat du GPE'], 'mobile' => ['fa-mobile-screen-button', 'M-Pesa, Airtel Money, Orange Money'], 'carte' => ['fa-credit-card', 'Visa, Mastercard']] as $k => [$ic, $sous]): $on = in_array($k, $actifs, true); ?>
          <label<?= $on ? '' : ' class="off"' ?>><input type="radio" name="moyen" value="<?= $k ?>" form="payer" <?= $on ? ($moyen === $k ? 'checked' : '') : 'disabled' ?>><i class="fa <?= $ic ?>"></i><span><b><?= e(MOYENS[$k] === 'Espèces au GPE' ? 'Espèces' : MOYENS[$k]) ?></b><small><?= $on ? e($sous) : 'Disponible bientôt' ?></small></span></label>
          <?php endforeach; ?>
        </div>
        <?php if (count($actifs) > 1): ?><p class="shop-note"><i class="fa fa-lock"></i><span>Pour la carte et Mobile Money, vous payez sur la page du prestataire. Le GPE ne voit et ne conserve ni numéro de carte ni code Mobile Money.</span></p><?php endif; ?>
        <details class="shop-guide"<?= count($actifs) > 1 ? '' : ' open' ?>><summary>Payer en espèces</summary><ol><li>Cliquez sur « Commander » : votre commande reçoit une référence.</li><li>Réglez le montant en espèces au secrétariat du GPE, en indiquant cette référence.</li><li>Le GPE enregistre votre paiement et vos cours s'ouvrent dans votre espace personnel.</li></ol></details>
      </section>
      <?php endif; ?>
    </div>
    <aside class="shop-box"><h2>Récapitulatif</h2>
      <?php foreach ($cours as $c): ?><p class="shop-line"><span><?= e($c['titre']) ?></span><span><?= e(prix($c['prix'])) ?></span></p><?php endforeach; ?>
      <p class="shop-line total"><span>Total à payer</span><b><?= e(prix($total)) ?></b></p>
      <?php if ($u): ?><form id="payer" method="post" action="paiement.php"><?= csrf_field() ?><input type="hidden" name="total" value="<?= e($total) ?>">
        <p class="shop-who"><small>Commande au nom de</small><b><?= e(fullname($u)) ?></b><small><?= e($u['email']) ?></small></p>
        <label class="shop-ok"><input type="checkbox" name="accord" value="1" required><span>J'ai vérifié ma commande et j'accepte que mes données servent à la traiter (<a href="confidentialite.html" target="_blank" rel="noopener">confidentialité</a>).</span></label>
        <?php if ($ouvert): ?><button class="shop-btn block" data-especes="Commander · <?= e(prix($total)) ?>" data-ligne="Payer <?= e(prix($total)) ?>"><?= $total == 0.0 ? 'Confirmer l\'inscription' : ($moyen === 'especes' ? 'Commander · ' : 'Payer ') . e(prix($total)) ?></button>
        <?php else: ?><p class="shop-flash err"><i class="fa fa-clock"></i><span>Les inscriptions en ligne ouvriront bientôt. Pour vous inscrire dès maintenant, écrivez-nous.</span></p><a class="shop-btn block" href="contact.html?objet=<?= rawurlencode('Inscription à un cours en ligne') ?>">Écrire au GPE</a><?php endif; ?>
      </form><?php endif; ?>
    </aside>
  </div>
</div></section>
<?php site_end();
