<?php
/** Simulation du prestataire de paiement. Disponible seulement en mode test (ordinateur local ou administrateur). */
require __DIR__ . '/espace/inc/site.php';
$u = user();
$p = $u ? one("SELECT p.*, m.reference, m.total, m.moyen FROM paiements p JOIN commandes m ON m.id = p.commande_id WHERE p.ref_marchand = ? AND m.utilisateur_id = ? AND p.prestataire = 'simulation' AND p.test = 1 AND m.test = 1", [(string)input('t'), $u['id']]) : null;
if (!$p || pay_provider() !== 'simulation' || !pay_open()) redirect('panier.php');
$vers = 'commande.php?ref=' . $p['reference'];
if ($p['statut'] !== 'initié') redirect($vers);
if (is_post()) {
    csrf_check();
    $s = ['ok' => 'SUCCESS', 'ko' => 'FAILED'][(string)input('r')] ?? 'CANCELLED';
    $st = q("UPDATE paiements SET statut = ?, transaction_id = ? WHERE id = ? AND statut = 'initié'", [$s, 'TEST-' . strtoupper(bin2hex(random_bytes(4))), $p['id']]);
    if ($st->rowCount()) {
        if ($s === 'SUCCESS') commande_payee((int)$p['commande_id']);
        else q("UPDATE commandes SET statut = 'Échouée' WHERE id = ? AND statut = 'En attente'", [$p['commande_id']]);
    }
    redirect($vers);
}
site_start('Paiement simulé', '', false);
?>
<section class="shop-sec"><div class="container shop-narrow"><div class="shop-block shop-result">
  <i class="fa fa-flask"></i><h1>Paiement simulé</h1>
  <p>Cette page remplace celle du prestataire pendant les essais. N'entrez aucune information bancaire : choisissez simplement le résultat à tester.</p>
  <p class="shop-line"><span>Commande</span><b><?= e($p['reference']) ?></b></p><p class="shop-line"><span>Moyen choisi</span><b><?= e(MOYENS[$p['moyen']] ?? '') ?></b></p><p class="shop-line total"><span>Montant fictif</span><b><?= e(prix($p['total'])) ?></b></p>
  <form method="post" action="paiement-test.php"><?= csrf_field() ?><input type="hidden" name="t" value="<?= e($p['ref_marchand']) ?>">
    <button class="shop-btn block" name="r" value="ok">Paiement accepté</button><button class="shop-btn line block" name="r" value="ko">Paiement refusé</button><button class="shop-btn line block" name="r" value="annule">Annuler et revenir</button></form>
</div></div></section>
<?php site_end();
