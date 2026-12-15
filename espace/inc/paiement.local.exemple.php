<?php
// Copier ce fichier en paiement.local.php sur le serveur, puis y mettre les clés remises par le prestataire.
// Ne jamais publier ni envoyer paiement.local.php.
return [
    'cinetpay' => [ // compte marchand RDC
        'test'       => ['api_key' => '', 'api_password' => ''],
        'production' => ['api_key' => '', 'api_password' => ''],
    ],
    'maxicash' => [
        'test'       => ['merchant_id' => '', 'merchant_password' => ''],
        'production' => ['merchant_id' => '', 'merchant_password' => ''],
    ],
];
