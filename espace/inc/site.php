<?php
/**
 * Gabarit des pages PHP publiques (catalogue, cours, panier, paiement).
 * L'en-tête et le pied de page sont lus dans faq.html : une modification du menu du site suffit pour toutes les pages.
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/boutique.php';

function site_parts(): array
{
    static $p = null;
    if ($p) return $p;
    $h = (string)file_get_contents(dirname(__DIR__, 2) . '/faq.html');
    $a = strpos($h, '<header class="sw-header"');
    $b = strpos($h, '</header>', (int)$a) + 9;
    $f = strpos($h, '<footer class="footer">');
    $head = str_replace([' is-current"', ' aria-current="page"'], ['"', ''], substr($h, $a, $b - $a));
    $head = str_replace('<a class="sw-link" href="catalogue.php"', '<a class="sw-link is-current" href="catalogue.php"', $head);
    if (user()) $head = preg_replace('~(<a class="sw-cta[^"]*" href=")connexion\.html("><span) data-i18n="btn_login">Connexion~', '$1espace/index.php$2><i class="lg">Mon </i>espace', $head);
    return $p = [$head, substr($h, (int)$f)];
}

function site_start(string $title, string $desc = '', bool $index = true): void
{
    $v = fn(string $f) => $f . '?v=' . filemtime(dirname(__DIR__, 2) . '/' . $f);
    ?><!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title) ?> · GPE Kinshasa</title>
  <?php if ($desc): ?><meta name="description" content="<?= e($desc) ?>"><?php endif; if (!$index): ?><meta name="robots" content="noindex"><?php endif; ?>
  <link rel="icon" type="image/png" href="assets/img/logo-gpe.png">
  <link href="assets/vendor/fonts/lexend.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="css/site.css">
  <link rel="stylesheet" href="css/inner.css">
  <link rel="stylesheet" href="css/structure.css?v=20261208b">
  <link rel="stylesheet" href="css/chatbot.css">
  <script>window.GPE_BASE = "";</script>
  <link rel="stylesheet" href="<?= $v('css/sw-menu.css') ?>">
  <link rel="stylesheet" href="<?= $v('css/boutique.css') ?>">
</head>
<body class="home inner shop">
<a class="sr-only" href="#contenu">Aller au contenu</a>
<?= site_parts()[0] ?>
<main id="contenu">
<?php if (pay_test()): ?>
<p class="shop-test"><i class="fa fa-flask"></i><span><b>Mode test.</b> Les prix affichés sont des exemples et aucun paiement réel n'est effectué.</span></p>
<?php endif;
    foreach (flash() as [$type, $msg]) echo '<div class="container"><p class="shop-flash ' . ($type === 'ok' ? '' : 'err') . '" role="status"><i class="fa ' . ($type === 'ok' ? 'fa-circle-check' : 'fa-triangle-exclamation') . '"></i><span>' . e($msg) . '</span></p></div>';
}
function site_end(): void
{
    echo "</main>\n" . site_parts()[1];
}
/** Bandeau de titre compact avec fil d'Ariane : [[libellé, lien], …] */
function shop_head(string $h1, string $lead, array $crumbs): void
{
    echo '<section class="shop-head"><div class="container"><nav class="shop-crumbs" aria-label="Fil d\'Ariane"><a href="index.html">Accueil</a>';
    foreach ($crumbs as [$l, $u]) echo '<i class="fa fa-chevron-right" aria-hidden="true"></i>' . ($u ? '<a href="' . e($u) . '">' . e($l) . '</a>' : '<span aria-current="page">' . e($l) . '</span>');
    echo '</nav><h1>' . e($h1) . '</h1>' . ($lead ? '<p>' . e($lead) . '</p>' : '') . '</div></section>';
}
function carte_cours(array $c): void
{
    $url = 'cours.php?c=' . $c['slug'];
    $in = in_array((int)$c['id'], panier_ids(), true); ?>
    <article class="shop-card">
      <a class="shop-card-img" href="<?= e($url) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e(image_cours($c)) ?>" alt="" loading="lazy"><span><?= e($c['niveau']) ?></span></a>
      <div class="shop-card-body">
        <small class="shop-card-prof"><?= e(prof_cours($c)) ?></small>
        <h3><a href="<?= e($url) ?>"><?= e($c['titre']) ?></a></h3>
        <p class="shop-card-meta"><?php if ($c['nb_avis']): ?><span><?= etoiles($c['moyenne']) ?> <?= e(str_replace('.', ',', $c['moyenne'])) ?> (<?= (int)$c['nb_avis'] ?>)</span><?php endif; ?><?php if ($c['duree']): ?><span><i class="fa fa-clock"></i><?= e($c['duree']) ?></span><?php endif; if ($c['inscrits']): ?><span><i class="fa fa-users"></i><?= (int)$c['inscrits'] ?> inscrit<?= $c['inscrits'] > 1 ? 's' : '' ?></span><?php endif; ?></p>
        <div class="shop-card-foot"><strong><?= e(prix_cours($c)) ?></strong>
        <?php if (a_acces((int)$c['id'])): ?><a class="shop-btn" href="espace/mes-cours.php?c=<?= (int)$c['id'] ?>">Ouvrir</a>
        <?php elseif (!achetable($c)): ?><a class="shop-btn" href="contact.html?objet=<?= rawurlencode('Cours en ligne : ' . $c['titre']) ?>">Demander</a>
        <?php elseif ($in): ?><a class="shop-btn line" href="panier.php"><i class="fa fa-check"></i>Au panier</a>
        <?php else: ?><form method="post" action="panier.php"><?= csrf_field() ?><input type="hidden" name="a" value="ajouter"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="shop-btn" aria-label="Ajouter au panier : <?= e($c['titre']) ?>"><i class="fa fa-cart-plus"></i>Ajouter</button></form><?php endif; ?></div>
      </div>
    </article>
<?php
}
function etapes(int $n): void
{
    echo '<ol class="shop-steps" aria-label="Étapes de la commande">';
    foreach (['Panier', 'Paiement', 'Confirmation'] as $i => $l) echo '<li class="' . ($i + 1 < $n ? 'done' : ($i + 1 === $n ? 'now' : '')) . '"' . ($i + 1 === $n ? ' aria-current="step"' : '') . '><b>' . ($i + 1 < $n ? '<i class="fa fa-check"></i>' : $i + 1) . '</b><span>' . $l . '</span></li>';
    echo '</ol>';
}
