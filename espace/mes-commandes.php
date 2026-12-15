<?php
/** Commandes de cours en ligne et reçus imprimables. */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/boutique.php';

$me = require_login();
if ($ref = (string)input('ref')) {
    // Un administrateur peut ouvrir le reçu de n'importe quelle commande
    $m = $me['role'] === 'admin' ? one('SELECT * FROM commandes WHERE reference = ?', [$ref]) : ma_commande($ref);
    if (!$m) { flash('Commande introuvable.', 'err'); redirect('mes-commandes.php'); }
    $p = one("SELECT * FROM paiements WHERE commande_id = ? ORDER BY statut = 'SUCCESS' DESC, id DESC LIMIT 1", [$m['id']]);
    $paid = in_array($m['statut'], ['Payée', 'Remboursée'], true);
    layout_start($paid ? 'Reçu ' . $m['reference'] : 'Commande ' . $m['reference'], 'mes-commandes', '', btn($me['role'] === 'admin' ? 'admin.php?m=commandes&a=view&id=' . $m['id'] : 'mes-commandes.php', 'Retour', 'fa-arrow-left', 'btn btn-line') . '<button class="btn btn-dark" type="button" onclick="window.print()"><i class="fa fa-print"></i><span>Imprimer</span></button>');
    ?>
    <section class="panel recu">
      <div class="recu-head"><img src="../assets/img/logo-gpe.png" alt="" width="64" height="64"><div><strong>Programme de Formation en Gestion de la Politique Économique</strong><small>Université de Kinshasa</small></div></div>
      <?php if ($m['test']): ?><p class="alert alert-err keep"><i class="fa fa-flask"></i><span>Essai sans valeur : aucun montant n'a été encaissé.</span></p><?php endif; ?>
      <dl class="dl"><dt>Référence</dt><dd><?= e($m['reference']) ?></dd><dt>Statut</dt><dd><?= badge_commande($m['statut']) ?></dd><dt>Client</dt><dd><?= e($m['client']) ?><br><small class="muted"><?= e($m['email']) ?></small></dd><dt>Date de commande</dt><dd><?= fdate($m['created_at'], true) ?></dd>
        <?php if ($m['payee_le']): ?><dt>Payée le</dt><dd><?= fdate($m['payee_le'], true) ?></dd><?php endif; ?><dt>Moyen de paiement</dt><dd><?= e(MOYENS[$m['moyen']] ?? '—') ?></dd><?php if ($p && $p['transaction_id']): ?><dt>Transaction</dt><dd><?= e($p['transaction_id']) ?></dd><?php endif; ?></dl>
      <table class="table recu-t"><thead><tr><th>Cours</th><th class="right">Prix</th></tr></thead><tbody><?php foreach (lignes_commande((int)$m['id']) as $l): ?><tr><td><?= e($l['titre']) ?></td><td class="right nowrap"><?= e(prix($l['prix'])) ?></td></tr><?php endforeach; ?></tbody><tfoot><tr><th>Total</th><th class="right nowrap"><?= e(prix($m['total'])) ?></th></tr></tfoot></table>
      <?php if (!$paid): ?><p class="muted small">Ce document n'est pas un reçu : la commande n'est pas payée.</p><?php endif; ?>
    </section>
    <?php layout_end();
    exit;
}
$cmds = all('SELECT m.*, (SELECT COUNT(*) FROM commande_lignes l WHERE l.commande_id = m.id) n FROM commandes m WHERE utilisateur_id = ? ORDER BY id DESC', [$me['id']]);
layout_start('Mes commandes', 'mes-commandes', 'Vos achats de cours en ligne et vos reçus.', btn('../catalogue.php', 'Voir le catalogue', 'fa-store', 'btn btn-dark'));
if (!$cmds): echo '<section class="panel">' . empty_state('Aucune commande pour le moment.', 'fa-receipt') . '</section>'; else: ?>
<div class="table-wrap"><table class="table"><thead><tr><th>Référence</th><th>Date</th><th>Cours</th><th>Total</th><th>Statut</th><th class="right">Actions</th></tr></thead><tbody>
<?php foreach ($cmds as $m): ?><tr data-href="mes-commandes.php?ref=<?= e($m['reference']) ?>"><td data-label="Référence"><code class="nowrap"><?= e($m['reference']) ?></code></td><td data-label="Date"><?= fdate($m['created_at']) ?></td><td data-label="Cours"><?= (int)$m['n'] ?></td><td data-label="Total"><?= e(prix($m['total'])) ?></td><td data-label="Statut"><?= badge_commande($m['statut']) ?><?= $m['test'] ? ' <small class="muted">essai</small>' : '' ?></td><td class="right nowrap"><a class="icon-btn" title="Voir" href="mes-commandes.php?ref=<?= e($m['reference']) ?>"><i class="fa fa-eye"></i></a></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif;
layout_end();
