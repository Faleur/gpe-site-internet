<?php
/**
 * Désactivé : ce script public rejouait sql/gpe_data.sql et effaçait les candidatures et les messages.
 * La base s'installe maintenant seule, à la première visite de /espace/ (voir espace/inc/schema.php).
 */
require_once __DIR__ . '/config.php';
sendResponse(false, "Installation désactivée. Ouvrez /espace/ pour initialiser une base vide.", null, 403);
