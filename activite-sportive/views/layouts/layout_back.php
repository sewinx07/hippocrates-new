<?php
declare(strict_types=1);

/** BACK OFFICE du module (administrateur et professionnel). */
Hippo::back([
    'titre'       => $pageTitle ?? 'Administration',
    'css'         => ['assets/css/activite-sportive.css'],
    'contenu'     => $content ?? '',
    'espace'      => Security::hasRole('admin') ? 'Administration' : 'Espace professionnel',
    'menu'        => [
        'Gestion'    => [['mod6_admin_sports', 'activity', 'Sports'], ['mod6_admin_events', 'calendar', 'Événements']],
        'Navigation' => [['mod6_dashboard', 'home', 'Voir le site']],
    ],
    'deconnexion' => 'mod6_logout',
]);
