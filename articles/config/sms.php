<?php
declare(strict_types=1);

/**
 * Configuration des SMS.
 *  - driver « log »    (défaut) : les SMS sont SIMULÉS et enregistrés dans la table sms_log
 *                      (visibles dans Back Office > SMS). Idéal pour la démonstration.
 *  - driver « twilio » : envoi réel via l'API Twilio (compte Twilio nécessaire).
 *
 * Ne JAMAIS écrire de clés secrètes dans ce fichier versionné : créer `config/sms.local.php`
 * (ignoré par git) qui retourne un tableau avec les mêmes clés, ou définir des variables d'environnement.
 */
$config = [
    'driver' => getenv('SMS_DRIVER') ?: 'log',
    'twilio' => [
        'sid'   => getenv('TWILIO_SID') ?: '',
        'token' => getenv('TWILIO_TOKEN') ?: '',
        'from'  => getenv('TWILIO_FROM') ?: '',
    ],
];

$local = __DIR__ . '/sms.local.php';
if (is_file($local)) {
    $override = require $local;
    if (is_array($override)) {
        $config = array_replace_recursive($config, $override);
    }
}
return $config;
