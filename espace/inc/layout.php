<?php
/** Gabarit commun des pages de l'espace (barre latérale + en-tête). */

function nav_items(array $u): array
{
    switch ($u['role']) {
        case 'admin':
            $nouveaux = (int)val("SELECT COUNT(*) FROM contacts WHERE statut = 'Nouveau'");
            $attente  = (int)val("SELECT COUNT(*) FROM candidatures WHERE statut = 'En attente'");
            $recours  = (int)val("SELECT COUNT(*) FROM sujets_recours WHERE statut = 'attente'") + (int)val("SELECT COUNT(*) FROM sujets WHERE statut = 'soumis'");
            return [
                ['', [
                    ['admin.php', 'fa-gauge-high', 'Tableau de bord', 'dashboard'],
                ]],
                ['Admissions et messages', [
                    ['admin.php?m=candidatures', 'fa-file-signature', 'Candidatures', 'candidatures', $attente],
                    ['admin.php?m=contacts', 'fa-envelope-open-text', 'Messages', 'contacts', $nouveaux],
                    ['admin.php?m=campagnes', 'fa-paper-plane', 'Newsletters', 'campagnes'],
                    ['admin.php?m=newsletter', 'fa-address-book', 'Abonnés', 'newsletter'],
                    ['admin.php?m=annonces', 'fa-bullhorn', 'Annonces', 'annonces'],
                ]],
                ['Scolarité', [
                    ['admin.php?m=etudiants', 'fa-users', 'Étudiants', 'etudiants'],
                    ['admin.php?m=professeurs', 'fa-chalkboard-user', 'Professeurs', 'professeurs'],
                    ['admin.php?m=cours', 'fa-book-open', 'Cours', 'cours'],
                    ['admin.php?m=ues', 'fa-layer-group', 'Unités d\'enseignement', 'ues'],
                    ['cotes.php', 'fa-file-pen', 'Cotes et jurys', 'cotes'],
                    ['memoires.php', 'fa-book', 'Sujets de mémoire', 'memoires', $recours],
                    ['admin.php?m=alumni', 'fa-user-graduate', 'Alumni', 'alumni'],
                ]],
                ['Cours en ligne', [
                    ['admin.php?m=cours_ligne', 'fa-store', 'Catalogue payant', 'cours_ligne'],
                    ['admin.php?m=commandes', 'fa-receipt', 'Commandes', 'commandes', (int)val("SELECT COUNT(*) FROM commandes WHERE statut = 'À vérifier'")],
                    ['admin.php?m=avis_cours', 'fa-star', 'Avis', 'avis_cours', (int)val("SELECT COUNT(*) FROM avis_cours WHERE statut = 'En attente'")],
                ]],
                ['Contenus du site', [
                    ['admin.php?m=actualites', 'fa-newspaper', 'Actualités', 'actualites'],
                    ['admin.php?m=parcours', 'fa-route', 'Parcours', 'parcours'],
                    ['admin.php?m=certificats', 'fa-certificate', 'Certificats', 'certificats'],
                    ['admin.php?m=laboratoires', 'fa-flask', 'Laboratoires', 'laboratoires'],
                    ['admin.php?m=chatbot_faq', 'fa-robot', 'Assistant (FAQ)', 'chatbot_faq'],
                ]],
                ['Réglages', [
                    ['admin.php?m=utilisateurs', 'fa-user-lock', 'Comptes et rôles', 'utilisateurs'],
                    ['admin.php?m=annees', 'fa-calendar-days', 'Années académiques', 'annees'],
                    ['admin.php?m=parametres', 'fa-sliders', 'Paramètres', 'parametres'],
                    ['admin.php?m=journal', 'fa-clock-rotate-left', 'Journal d\'activité', 'journal'],
                ]],
            ];
        case 'formateur':
            $items = [];
            foreach (all('SELECT id, code, titre FROM cours WHERE formateur_id = ? AND actif = 1 ORDER BY code', [$u['id']]) as $c) {
                $items[] = ['professeur.php?cours=' . $c['id'], 'fa-book-open', $c['code'], 'cours-' . $c['id']];
            }
            $aValider = (int)val("SELECT COUNT(*) FROM sujets WHERE directeur_id = ? AND statut = 'affecte'", [$u['id']]);
            return array_merge([['', [
                ['professeur.php', 'fa-gauge-high', 'Tableau de bord', 'dashboard'],
                ['cotes.php', 'fa-file-pen', 'Cotes et jurys', 'cotes'],
                ['memoires.php', 'fa-book', 'Mémoires dirigés', 'memoires', $aValider],
            ]]], $items ? [['Mes cours', $items]] : []);
        case 'apprenant':
            $items = [
                ['etudiant.php', 'fa-gauge-high', 'Tableau de bord', 'dashboard'],
                ['etudiant.php?p=cours', 'fa-book-open', 'Mes cours', 'cours'],
                ['etudiant.php?p=devoirs', 'fa-list-check', 'Devoirs', 'devoirs'],
                ['etudiant.php?p=notes', 'fa-chart-simple', 'Notes de cours', 'notes'],
                ['cotes.php', 'fa-award', 'Résultats et bulletins', 'resultats'],
                ['memoires.php', 'fa-book', 'Mon mémoire', 'memoires'],
            ];
            return [['Ma formation', $items], nav_boutique()];
        default:
            return [['Candidature', [
                ['candidat.php', 'fa-file-signature', 'Ma candidature', 'dashboard'],
            ]], nav_boutique()];
    }
}

function nav_boutique(): array
{
    return ['Cours en ligne', [
        ['mes-cours.php', 'fa-laptop', 'Mes cours en ligne', 'mes-cours'],
        ['mes-commandes.php', 'fa-receipt', 'Mes commandes', 'mes-commandes'],
        ['../catalogue.php', 'fa-store', 'Catalogue', 'catalogue'],
    ]];
}

function layout_start(string $title, string $active = '', string $subtitle = '', string $actions = ''): void
{
    $u = user();
    ?><!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> · <?= APP_NAME ?></title>
  <link rel="icon" type="image/png" href="../assets/img/logo-gpe.png">
  <link href="../assets/vendor/fonts/lexend.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/vendor/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="assets/app.css?v=<?= filemtime(dirname(__DIR__) . '/assets/app.css') ?>">
</head>
<body>
<div class="app">
  <aside class="side" id="side">
    <a class="side-brand" href="<?= e(ROLE_HOME[$u['role']]) ?>">
      <img src="../assets/img/logo-gpe.png" alt="">
      <span><strong>Espace GPE</strong><small><?= e(role_label($u['role'])) ?></small></span>
    </a>
    <nav class="side-nav">
      <?php foreach (nav_items($u) as [$group, $items]): ?>
        <?php if ($group): ?><p class="side-group"><?= e($group) ?></p><?php endif; ?>
        <?php foreach ($items as $it): $badge = $it[4] ?? 0; ?>
          <a href="<?= e($it[0]) ?>" class="<?= $active === $it[3] ? 'on' : '' ?>">
            <i class="fa <?= e($it[1]) ?>"></i><span><?= e($it[2]) ?></span>
            <?php if ($badge): ?><b class="pill"><?= (int)$badge ?></b><?php endif; ?>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>
      <p class="side-group">Compte</p>
      <a href="profil.php" class="<?= $active === 'profil' ? 'on' : '' ?>"><i class="fa fa-user-gear"></i><span>Mon profil</span></a>
      <a href="../index.html"><i class="fa fa-globe"></i><span>Voir le site</span></a>
    </nav>
    <form method="post" action="logout.php" class="side-out" data-confirm="Vous devrez vous reconnecter pour revenir dans votre espace." data-titre="Se déconnecter ?" data-ok="Se déconnecter">
      <?= csrf_field() ?>
      <button type="submit"><i class="fa fa-right-from-bracket"></i><span>Se déconnecter</span></button>
    </form>
  </aside>
  <div class="main">
    <header class="top">
      <button class="burger" type="button" aria-label="Menu" onclick="document.body.classList.toggle('nav-open')"><i class="fa fa-bars"></i></button>
      <div class="top-title">
        <h1><?= e($title) ?></h1>
        <?php if ($subtitle): ?><p><?= $subtitle ?></p><?php endif; ?>
      </div>
      <div class="top-actions"><?= $actions ?></div>
      <a class="me" href="profil.php" title="Mon profil"><span class="avatar"><?= e(initials($u)) ?></span><span class="me-txt"><strong><?= e(fullname($u)) ?></strong><small><?= e($u['email']) ?></small></span></a>
    </header>
    <div class="content">
      <?php foreach (flash() as [$type, $msg]): ?>
        <div class="alert alert-<?= e($type) ?>"><i class="fa <?= $type === 'ok' ? 'fa-circle-check' : 'fa-triangle-exclamation' ?>"></i><span><?= e($msg) ?></span></div>
      <?php endforeach; ?>
<?php
}

function role_label(string $r): string
{
    return ROLES[$r] ?? $r;
}

function layout_end(): void
{
    ?>
    </div>
  </div>
</div>
<div class="nav-veil" onclick="document.body.classList.remove('nav-open')"></div>
<script src="assets/app.js?v=<?= filemtime(dirname(__DIR__) . '/assets/app.js') ?>"></script>
</body>
</html>
<?php
}

/** Petits composants d'interface */
function badge(string $txt, string $tone = ''): string
{
    if ($tone === '') {
        $map = [
            'En attente' => 'wait', 'Nouveau' => 'wait', 'Étude du dossier' => 'info', 'En cours' => 'info',
            'Entretien' => 'info', 'Admis' => 'ok', 'Traité' => 'ok', 'Refusé' => 'ko', 'Archivé' => 'mute',
            'Planifiée' => 'mute', 'Ouverte' => 'ok', 'Clôturée' => 'dark', 'brouillon' => 'mute', 'en_cours' => 'info', 'envoyee' => 'ok',
            'admin' => 'dark', 'formateur' => 'info', 'apprenant' => 'ok', 'candidat' => 'wait',
        ];
        $tone = $map[$txt] ?? 'mute';
    }
    $label = ROLES[$txt] ?? ['brouillon' => 'Brouillon', 'en_cours' => 'Envoi en cours', 'envoyee' => 'Envoyée'][$txt] ?? $txt;
    return '<span class="badge b-' . e($tone) . '">' . e($label) . '</span>';
}
function stat_card(string $icon, $num, string $label, string $href = '', string $tone = ''): string
{
    $tag = $href ? 'a href="' . e($href) . '"' : 'div';
    $end = $href ? 'a' : 'div';
    return "<{$tag} class=\"stat {$tone}\"><span class=\"stat-ic\"><i class=\"fa {$icon}\"></i></span><strong>" . e($num) . "</strong><span>" . e($label) . "</span></{$end}>";
}
function empty_state(string $txt, string $icon = 'fa-inbox'): string
{
    return '<div class="empty"><i class="fa ' . e($icon) . '"></i><p>' . e($txt) . '</p></div>';
}
function btn(string $href, string $label, string $icon = '', string $cls = 'btn'): string
{
    return '<a class="' . e($cls) . '" href="' . e($href) . '">' . ($icon ? '<i class="fa ' . e($icon) . '"></i>' : '') . '<span>' . e($label) . '</span></a>';
}

/** Annonces publiées par l'administration pour ce rôle */
function annonces_panel(string $role): void
{
    foreach (all("SELECT * FROM annonces WHERE publiee = 1 AND cible IN ('tous', ?) ORDER BY created_at DESC LIMIT 3", [$role]) as $a)
        echo '<section class="panel accent annonce"><div class="panel-head"><h3>' . e($a['titre']) . '</h3><small class="muted">' . fdate($a['created_at']) . '</small></div><p>' . nl2br(e($a['contenu'])) . '</p></section>';
}

/** Gabarit des pages d'accès (installation, inscription) */
function auth_start(string $title, string $eyebrow, string $lead): void
{
    ?><!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> · <?= APP_NAME ?></title>
  <link rel="icon" type="image/png" href="../assets/img/logo-gpe.png">
  <link href="../assets/vendor/fonts/lexend.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/vendor/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="assets/app.css?v=<?= filemtime(dirname(__DIR__) . '/assets/app.css') ?>">
</head>
<body class="auth">
  <div class="auth-visual"><img src="../assets/img/visuel-dossier.jpg" alt="">
    <div class="auth-visual-txt"><a href="../index.html" class="auth-brand"><img src="../assets/img/logo-gpe.png" alt=""><span><strong>GPE</strong><small>Université de Kinshasa</small></span></a>
      <p class="eyebrow"><?= e($eyebrow) ?></p><h1><?= e($title) ?></h1><p><?= e($lead) ?></p></div>
  </div>
  <main class="auth-main"><div class="auth-card">
<?php
}
function auth_end(): void
{
    ?>
  </div></main>
<script src="assets/app.js?v=<?= filemtime(dirname(__DIR__) . '/assets/app.js') ?>"></script>
</body>
</html>
<?php
}
