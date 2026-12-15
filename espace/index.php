<?php
/** Point d'entrée de l'espace : redirige selon le rôle. */
require __DIR__ . '/inc/bootstrap.php';
db();
if (admin_count() === 0) redirect('setup.php');
$u = user();
redirect($u ? ROLE_HOME[$u['role']] : '../connexion.html');
