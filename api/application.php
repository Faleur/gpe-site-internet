<?php
/** Lien de téléchargement de l'application, réglé dans Admin > Paramètres. Vide tant que l'application n'existe pas. */
require __DIR__ . '/config.php';
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: public, max-age=600');
try { $l = (string)getDBConnection()->query("SELECT valeur FROM parametres WHERE cle = 'lien_application'")->fetchColumn(); }
catch (Throwable $e) { $l = ''; }
echo json_encode(['lien' => preg_match('~^https://~', $l) ? $l : '']);
