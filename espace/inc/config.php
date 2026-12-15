<?php
/**
 * Connexion à la base, partagée par /espace et /api.
 * En ligne : copier db.local.exemple.php en db.local.php et y mettre les accès de l'hébergeur.
 * db.local.php n'est jamais à publier ni à partager.
 */
function db_config(): array
{
    $cfg = [
        'host' => getenv('GPE_DB_HOST') ?: '127.0.0.1',
        'port' => getenv('GPE_DB_PORT') ?: '3306',
        'name' => getenv('GPE_DB_NAME') ?: 'gpe_data',
        'user' => getenv('GPE_DB_USER') ?: 'root',
        'pass' => getenv('GPE_DB_PASS') ?: '',
    ];
    $local = __DIR__ . '/db.local.php';
    return is_file($local) ? array_merge($cfg, (array)require $local) : $cfg;
}
