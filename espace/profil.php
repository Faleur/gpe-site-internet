<?php
/** Profil : coordonnées et mot de passe (tous les rôles). */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = require_login();

if (is_post()) {
    csrf_check();
    if (input('form') === 'infos') {
        $prenom = input('prenom'); $nom = input('nom'); $pn = input('postnom') ?: null;
        if ($u['role'] === 'apprenant') [$prenom, $nom, $pn] = [$u['prenom'], $u['nom'], $u['postnom']]; // l'identité figure sur les bulletins
        if ($prenom === '' || $nom === '') flash('Le prénom et le nom sont obligatoires.', 'err');
        else {
            q('UPDATE utilisateurs SET prenom = ?, nom = ?, postnom = ?, telephone = ?, fonction = ? WHERE id = ?', [$prenom, $nom, $pn, input('telephone'), input('fonction'), $u['id']]);
            flash('Vos informations ont été mises à jour.');
        }
    } elseif (input('form') === 'mdp') {
        $cur = (string)($_POST['actuel'] ?? ''); $new = (string)($_POST['nouveau'] ?? '');
        if (!password_verify($cur, $u['mot_de_passe'])) flash('Le mot de passe actuel est incorrect.', 'err');
        elseif ($err = password_ok($new)) flash($err, 'err');
        elseif ($new === $cur) flash('Choisissez un mot de passe différent de l\'actuel.', 'err');
        elseif ($new !== (string)($_POST['confirmation'] ?? '')) flash('Les deux nouveaux mots de passe ne correspondent pas.', 'err');
        else {
            q('UPDATE utilisateurs SET mot_de_passe = ?, doit_changer_mdp = 0 WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
            session_regenerate_id(true);
            flash('Votre mot de passe a été modifié.');
            if ($u['doit_changer_mdp']) redirect(ROLE_HOME[$u['role']]);
        }
    }
    redirect('profil.php');
}
$parcours = parcours_list();
$ro = $u['role'] === 'apprenant' ? ' disabled' : '';
layout_start('Mon profil', 'profil', e(role_label($u['role'])) . ($u['parcours_numero'] ? ' · P' . (int)$u['parcours_numero'] . ' ' . e($parcours[(int)$u['parcours_numero']] ?? '') : ''));
?>
<div class="grid-2">
  <form method="post" class="panel form">
    <?= csrf_field() ?><input type="hidden" name="form" value="infos">
    <h3><i class="fa fa-id-card"></i> Mes informations</h3>
    <div class="fields">
      <div class="field"><label for="p-prenom">Prénom</label><input id="p-prenom" name="prenom" value="<?= e($u['prenom']) ?>" required<?= $ro ?>></div>
      <div class="field"><label for="p-nom">Nom</label><input id="p-nom" name="nom" value="<?= e($u['nom']) ?>" required<?= $ro ?>></div>
      <div class="field"><label for="p-postnom">Postnom</label><input id="p-postnom" name="postnom" value="<?= e($u['postnom']) ?>"<?= $ro ?>></div>
      <?php if ($u['matricule']): ?><div class="field"><label>Matricule</label><input value="<?= e($u['matricule']) ?>" disabled></div><?php endif; ?>
      <div class="field"><label>Adresse électronique</label><input value="<?= e($u['email']) ?>" disabled></div>
      <div class="field"><label for="p-tel">Téléphone</label><input id="p-tel" type="tel" name="telephone" value="<?= e($u['telephone']) ?>"></div>
      <div class="field full"><label for="p-fn">Fonction / organisation</label><input id="p-fn" name="fonction" value="<?= e($u['fonction']) ?>"></div>
    </div>
    <p class="muted small">Pour changer d'adresse électronique<?= $ro ? ' ou corriger votre nom' : '' ?>, écrivez au secrétariat du GPE.</p>
    <div class="form-actions"><button class="btn btn-dark"><i class="fa fa-check"></i><span>Enregistrer</span></button></div>
  </form>
  <form method="post" class="panel form">
    <?= csrf_field() ?><input type="hidden" name="form" value="mdp">
    <h3><i class="fa fa-lock"></i> Changer de mot de passe</h3>
    <div class="fields">
      <div class="field full"><label for="p-cur">Mot de passe actuel</label><input id="p-cur" type="password" name="actuel" required autocomplete="current-password"></div>
      <div class="field"><label for="p-new">Nouveau mot de passe</label><input id="p-new" type="password" name="nouveau" required autocomplete="new-password" placeholder="8 caractères, lettres et chiffres"></div>
      <div class="field"><label for="p-conf">Confirmation</label><input id="p-conf" type="password" name="confirmation" required autocomplete="new-password"></div>
    </div>
    <div class="form-actions"><button class="btn btn-dark"><i class="fa fa-key"></i><span>Modifier le mot de passe</span></button></div>
    <p class="muted small">Dernière connexion : <?= fdate($u['derniere_connexion'], true) ?></p>
  </form>
</div>
<?php layout_end();
