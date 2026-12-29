<?php
declare(strict_types=1);

/** BACK OFFICE du module : administrateur ou médecin selon le rôle. */
require_once __DIR__ . '/helpers.php';

$estAdmin = Security::hasRole('admin');
ob_start();
render_toasts($toasts ?? []);

Hippo::back([
    'titre'       => $pageTitle ?? 'Administration',
    'css'          => ['assets/css/rendez-vous.css'],
    'avant'       => ob_get_clean(),
    'contenu'     => $content ?? '',
    'espace'      => $estAdmin ? 'Administration' : 'Espace professionnel',
    'menu'        => $estAdmin ? [
        'Vue d\'ensemble' => [['grv_admin_dashboard', 'grid', 'Tableau de bord'], ['grv_admin_stats', 'chart', 'Statistiques']],
        'Gestion' => [
            ['grv_admin', 'calendar', 'Rendez-vous'], ['grv_admin_doctors', 'stetho', 'Médecins'], ['grv_admin_patients', 'users', 'Patients'],
            ['grv_admin_reminders', 'clock', 'Rappels'], ['grv_admin_locations', 'pin', 'Localisations'],
        ],
        'Système' => [['grv_admin_accounts', 'shield', 'Administrateurs'], ['grv_admin_settings', 'settings', 'Paramètres']],
    ] : [
        'Consultations' => [['grv_doctor_dashboard', 'grid', 'Tableau de bord'], ['grv_doctor_appointments', 'calendar', 'Mes rendez-vous']],
        'Outils' => [['grv_map', 'pin', 'Carte des cabinets'], ['grv_profile', 'settings', 'Mes coordonnées']],
    ],
    'entete'      => $estAdmin ? '<form class="top-search" method="get" action="index.php" role="search"><input type="hidden" name="action" value="grv_admin">' . icon('search')
        . '<input type="search" name="q" placeholder="Rechercher un rendez-vous (patient, médecin, motif)…" aria-label="Rechercher un rendez-vous"></form>' : '',
    'actions'     => $pageActions ?? '',
    'compte'      => $estAdmin ? 'grv_admin_settings' : 'grv_profile',
    'deconnexion' => 'grv_logout',
]);
