<?php
declare(strict_types=1);

/** BACK OFFICE du module (administrateur). */
ob_start();
require __DIR__ . '/notifications.php';
$scripts = ob_get_clean();

Hippo::back([
    'titre'       => $pageTitle ?? 'Administration',
    'css'         => ['assets/css/sante-mentale.css'],
    'contenu'     => $content ?? '',
    'menu'        => [
        'Santé mentale' => [['mh_admin', 'mind', 'Journal d\'humeur'], ['mh_admin_exercises', 'activity', 'Exercices']],
        'Navigation'    => [['mh_front', 'home', 'Voir le site']],
    ],
    'deconnexion' => 'mh_logout',
    'scripts'     => $scripts,
]);
