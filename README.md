# gpe-site-internet

Site internet du GPE Kinshasa : https://gpekinshasa.cd

## Site public (Netlify)

Les pages `.html` de la racine, avec `css/`, `js/`, `assets/`, `formations/` et `actualites/`, forment un site statique, sans étape de compilation. Netlify le publie depuis la racine du dépôt (voir `netlify.toml`).

`netlify.toml` renvoie une erreur 404 pour `espace/`, `api/`, `sql/` et les fichiers `.php` : Netlify n'exécute pas PHP, et ces sources ne doivent pas être servies.

## Back-office et cours en ligne (PHP)

- `espace/` : back-office et espaces personnels (administration, professeurs, étudiants, candidats), cotes, mémoires
- `catalogue.php`, `cours.php`, `panier.php`, `paiement.php`, `commande.php` : cours en ligne payants et panier
- `api/` : formulaires du site, chatbot, notifications de paiement
- `sql/` : structure de la base, créée à la première visite de `/espace/`

Cette partie demande un hébergement PHP 8.1 ou plus avec MySQL 8 ou MariaDB, en HTTPS. Voir `espace/README.md`.

Les accès ne sont pas dans le dépôt. Sur le serveur :

1. Copier `espace/inc/db.local.exemple.php` en `espace/inc/db.local.php` et y mettre les accès MySQL. On peut aussi définir les variables `GPE_DB_HOST`, `GPE_DB_PORT`, `GPE_DB_NAME`, `GPE_DB_USER` et `GPE_DB_PASS`.
2. Pour les paiements, copier `espace/inc/paiement.local.exemple.php` en `espace/inc/paiement.local.php` et y mettre les clés du prestataire.
3. Ouvrir `/espace/setup.php` pour créer le compte administrateur.

Ces fichiers `*.local.php` sont exclus par `.gitignore` : ne jamais les ajouter au dépôt.
