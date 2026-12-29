<?php
declare(strict_types=1);

/** FRONT OFFICE du module : fournit le menu et le contenu au gabarit commun. */
$connecte = Security::isAuthenticated();

Hippo::front([
    'titre'       => $pageTitle ?? 'Activité sportive - Hippocrates',
    'css'         => ['assets/css/activite-sportive.css'],
    'contenu'     => $content ?? '',
    'menu'        => array_merge(
        $connecte ? [['mod6_dashboard', 'Tableau de bord']] : [],
        [['mod6_sports', 'Sports'], ['mod6_events', 'Événements', 'mod6_event_details']],
        $connecte ? [['mod6_my_activities', 'Mon suivi']] : [],
        Security::hasAnyRole('admin', 'professionnel') ? [['mod6_admin_events', 'Gestion']] : []
    ),
    'compte'      => [['mod6_my_activities', 'activity', 'Mes séances'], ['mod6_export', 'download', 'Exporter mes séances']],
    'connexion'   => 'mod6_login',
    'inscription' => 'mod6_register',
    'deconnexion' => 'mod6_logout',
    'slogan'      => 'Bougez à votre rythme : des sports, des événements et le suivi de vos séances.',
]);
