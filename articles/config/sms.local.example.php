<?php
// Copier ce fichier en `sms.local.php` (ignoré par git) pour activer l'envoi réel via Twilio.
return [
    'driver' => 'twilio',
    'twilio' => ['sid' => 'ACxxxxxxxx', 'token' => 'xxxxxxxx', 'from' => '+1XXXXXXXXXX'],
];
