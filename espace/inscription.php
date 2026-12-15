<?php
/** Création d'un compte candidat (libre) pour suivre sa candidature. */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
db();
if ($u = user()) redirect(apres_connexion(ROLE_HOME[$u['role']]));
$achat = !empty($_SESSION['retour']);

$errors = [];
if (is_post()) {
    csrf_check();
    $d = ['prenom' => input('prenom'), 'nom' => input('nom'), 'email' => strtolower((string)input('email')), 'telephone' => input('telephone')];
    $p = (string)($_POST['mot_de_passe'] ?? '');
    if ($d['prenom'] === '' || $d['nom'] === '') $errors[] = 'Renseignez votre prénom et votre nom.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Adresse électronique invalide.';
    elseif (val('SELECT id FROM utilisateurs WHERE email = ?', [$d['email']])) $errors[] = 'Un compte existe déjà avec cette adresse. Connectez-vous.';
    if ($err = password_ok($p)) $errors[] = $err;
    if ($p !== (string)($_POST['confirmation'] ?? '')) $errors[] = 'Les deux mots de passe ne correspondent pas.';
    if (empty($_POST['consentement'])) $errors[] = 'Merci d\'accepter l\'utilisation de vos données pour le suivi de votre candidature.';
    if (!$errors) {
        $cand = val('SELECT id FROM candidatures WHERE email = ? ORDER BY created_at DESC LIMIT 1', [$d['email']]) ?: null;
        q("INSERT INTO utilisateurs (prenom, nom, email, telephone, mot_de_passe, role, candidature_id) VALUES (?, ?, ?, ?, ?, 'candidat', ?)",
            [$d['prenom'], $d['nom'], $d['email'], $d['telephone'], password_hash($p, PASSWORD_DEFAULT), $cand]);
        login_user(one('SELECT * FROM utilisateurs WHERE email = ?', [$d['email']]));
        if (!$achat) flash('Votre espace candidat est créé.');
        redirect(apres_connexion('candidat.php'));
    }
}
$achat ? auth_start('Créer mon compte', 'Cours en ligne', 'Votre panier est conservé. Après la création du compte, vous revenez directement au paiement.')
    : auth_start('Créer mon espace candidat', 'Admissions 2027', 'Suivez votre pré-candidature, son statut et les prochaines étapes jusqu\'à la rentrée d\'octobre 2027.');
?>
<h2>Créer mon compte</h2>
<p class="muted">Déjà inscrit ? <a href="../connexion.html">Se connecter</a></p>
<?php if ($errors): ?><div class="alert alert-err"><i class="fa fa-triangle-exclamation"></i><span><?= implode('<br>', array_map('e', $errors)) ?></span></div><?php endif; ?>
<form method="post" class="form" novalidate>
  <?= csrf_field() ?>
  <div class="fields">
    <div class="field"><label for="prenom">Prénom *</label><input id="prenom" name="prenom" value="<?= e(input('prenom')) ?>" required autocomplete="given-name"></div>
    <div class="field"><label for="nom">Nom *</label><input id="nom" name="nom" value="<?= e(input('nom')) ?>" required autocomplete="family-name"></div>
    <div class="field"><label for="email">Adresse électronique *</label><input id="email" type="email" name="email" value="<?= e(input('email')) ?>" required autocomplete="email"></div>
    <div class="field"><label for="tel">Téléphone</label><input id="tel" type="tel" name="telephone" value="<?= e(input('telephone')) ?>" autocomplete="tel"></div>
    <div class="field"><label for="mdp">Mot de passe *</label><input id="mdp" type="password" name="mot_de_passe" required autocomplete="new-password" placeholder="8 caractères, lettres et chiffres"></div>
    <div class="field"><label for="mdp2">Confirmation *</label><input id="mdp2" type="password" name="confirmation" required autocomplete="new-password"></div>
    <label class="check full"><input type="checkbox" name="consentement" value="1" <?= input('consentement') ? 'checked' : '' ?>> <span>J'accepte que mes données soient utilisées pour <?= $achat ? 'la gestion de mon compte et de mes commandes' : 'le suivi de ma candidature' ?> (<a href="../confidentialite.html" target="_blank">politique de confidentialité</a>).</span></label>
  </div>
  <button class="btn btn-dark btn-block"><i class="fa fa-user-plus"></i><span>Créer mon espace</span></button>
</form>
<?php if (!$achat): ?><p class="muted small">Utilisez la même adresse que pour votre pré-candidature : elle sera reliée automatiquement à votre compte.</p><?php endif; ?>
<?php auth_end();
