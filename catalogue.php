<?php
/** Catalogue des cours en ligne : recherche, filtres, tri. */
require __DIR__ . '/espace/inc/site.php';
$f = [];
foreach (['q', 'categorie', 'niveau', 'prix', 'tri'] as $k) $f[$k] = is_string($_GET[$k] ?? '') ? trim($_GET[$k] ?? '') : '';
$cours = catalogue($f);
$cats = array_column(all('SELECT DISTINCT categorie FROM cours_ligne WHERE publiee = 1 ORDER BY categorie'), 'categorie');
$sel = function (string $k, string $label, array $opts) use ($f) {
    echo '<label class="sr-only" for="f-' . $k . '">' . $label . '</label><select id="f-' . $k . '" name="' . $k . '">';
    foreach ($opts as $v => $l) echo '<option value="' . e($v) . '"' . ((string)$v === $f[$k] ? ' selected' : '') . '>' . e($l) . '</option>';
    echo '</select>';
};
site_start('Catalogue des cours en ligne', 'Cours en ligne du GPE : marchés publics, finances publiques, PPP, énergie, numérique et management public.');
shop_head('Catalogue des cours en ligne', 'Choisissez un cours, ajoutez-le au panier et suivez-le depuis votre espace personnel.', [['Catalogue', '']]);
?>
<section class="shop-sec"><div class="container">
  <form class="shop-filters" method="get" action="catalogue.php" role="search">
    <label class="shop-search"><i class="fa fa-magnifying-glass"></i><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Rechercher un cours" aria-label="Rechercher un cours"></label>
    <?php
    $sel('categorie', 'Domaine', ['' => 'Tous les domaines'] + ($cats ? array_combine($cats, $cats) : []));
    $sel('niveau', 'Niveau', ['' => 'Tous les niveaux'] + array_combine(NIVEAUX_COURS, NIVEAUX_COURS));
    $sel('prix', 'Prix', ['' => 'Tous les prix', 'gratuit' => 'Gratuit', '100' => 'Jusqu\'à 100 USD', '150' => 'De 100 à 150 USD', 'plus' => 'Plus de 150 USD']);
    $sel('tri', 'Trier', ['' => 'Plus populaires', 'recents' => 'Plus récents', 'prix-asc' => 'Prix croissant', 'prix-desc' => 'Prix décroissant', 'titre' => 'Ordre alphabétique']);
    ?>
    <button class="shop-btn">Rechercher</button>
  </form>
  <p class="shop-count" role="status"><b><?= count($cours) ?></b> cours<?php if (array_filter($f)): ?> <a href="catalogue.php">Effacer les filtres</a><?php endif; ?></p>
  <?php if (!$cours): ?>
    <div class="shop-empty"><i class="fa fa-magnifying-glass"></i><h2>Aucun cours ne correspond</h2><p>Essayez un autre mot ou retirez un filtre.</p><a class="shop-btn" href="catalogue.php">Voir tous les cours</a></div>
  <?php else: ?><div class="shop-grid"><?php foreach ($cours as $c) carte_cours($c); ?></div><?php endif; ?>
</div></section>
<?php site_end();
