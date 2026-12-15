<?php
/** Première installation : création du compte administrateur principal. */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
db();
if (admin_count() > 0) redirect(user() ? ROLE_HOME[user()['role']] : '../connexion.html');

$errors = [];
if (is_post()) {
    csrf_check();
    $d = ['prenom' => input('prenom'), 'nom' => input('nom'), 'email' => strtolower((string)input('email'))];
    $p = (string)($_POST['mot_de_passe'] ?? '');
    if ($d['prenom'] === '' || $d['nom'] === '') $errors[] = 'Renseignez votre prénom et votre nom.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Adresse électronique invalide.';
    if ($err = password_ok($p)) $errors[] = $err;
    if ($p !== (string)($_POST['confirmation'] ?? '')) $errors[] = 'Les deux mots de passe ne correspondent pas.';
    if (!$errors) {
        q("INSERT INTO utilisateurs (prenom, nom, email, mot_de_passe, role, fonction) VALUES (?, ?, ?, ?, 'admin', 'Administrateur du site')",
            [$d['prenom'], $d['nom'], $d['email'], password_hash($p, PASSWORD_DEFAULT)]);
        login_user(one('SELECT * FROM utilisateurs WHERE email = ?', [$d['email']]));
        flash('Compte administrateur créé. Bienvenue dans l\'espace GPE.');
        redirect('admin.php');
    }
}
auth_start('Installer l\'espace GPE', 'Première connexion', 'Créez le compte administrateur principal. Vous pourrez ensuite ajouter les professeurs, les étudiants et d\'autres administrateurs.');
?>
<h2>Compte administrateur</h2>
<p class="muted">Cette page n'est disponible qu'une seule fois, tant qu'aucun administrateur n'existe.</p>
<?php if ($errors): ?><div class="alert alert-err"><i class="fa fa-triangle-exclamation"></i><span><?= implode('<br>', array_map('e', $errors)) ?></span></div><?php endif; ?>
<form method="post" class="form" novalidate>
  <?= csrf_field() ?>
  <div class="fields">
    <div class="field"><label for="prenom">Prénom *</label><input id="prenom" name="prenom" value="<?= e(input('prenom')) ?>" required autocomplete="given-name"></div>
    <div class="field"><label for="nom">Nom *</label><input id="nom" name="nom" value="<?= e(input('nom')) ?>" required autocomplete="family-name"></div>
    <div class="field full"><label for="email">Adresse électronique *</label><input id="email" type="email" name="email" value="<?= e(input('email')) ?>" required autocomplete="email"></div>
    <div class="field"><label for="mdp">Mot de passe *</label><input id="mdp" type="password" name="mot_de_passe" required autocomplete="new-password" placeholder="8 caractères, lettres et chiffres"></div>
    <div class="field"><label for="mdp2">Confirmation *</label><input id="mdp2" type="password" name="confirmation" required autocomplete="new-password"></div>
  </div>
  <button class="btn btn-dark btn-block"><i class="fa fa-shield-halved"></i><span>Créer le compte et entrer</span></button>
</form>
<?php auth_end();
