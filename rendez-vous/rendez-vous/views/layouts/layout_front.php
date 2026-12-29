<?php
declare(strict_types=1);

/** FRONT OFFICE du module (visiteurs et patients) : fournit le menu et le contenu au gabarit commun. */
require_once __DIR__ . '/helpers.php';

$patient = Security::hasRole('user');
$menu = [['home', 'Accueil'], ['grv_doctors', 'Trouver un médecin', 'grv_doctor', 'grv_book']];
if ($patient) {
    $menu[] = ['grv_front', 'Mes rendez-vous'];
    $menu[] = ['grv_reminders', 'Mes rappels'];
}
$menu[] = ['grv_map', 'Carte', 'locate_doctor'];
$cloche = '';
if ($patient) {
    $n = GrvController::countSoonReminders(Security::currentUserId());
    $cloche = '<a class="icon-btn" href="index.php?action=grv_notifications" aria-label="Notifications (' . $n . ' rappel(s) proche(s))">'
        . icon('bell', 20) . ($n > 0 ? '<span class="count">' . $n . '</span>' : '') . '</a>';
}
if (Security::hasRole('professionnel')) {
    $menu = [['grv_doctor_dashboard', 'Espace médecin'], ['grv_doctors', 'Médecins', 'grv_doctor'], ['grv_map', 'Carte', 'locate_doctor']];
}
ob_start();
render_toasts($toasts ?? []);

Hippo::front([
    'titre'          => $pageTitle ?? 'Hippocrates',
    'css'          => ['assets/css/rendez-vous.css'],
    'avant'          => ob_get_clean(),
    'contenu'        => $content ?? '',
    'menu'           => $menu,
    'compte'         => $patient
        ? [['grv_dashboard', 'grid', 'Mon espace'], ['grv_calendar', 'calendar', 'Mon calendrier'], ['grv_chart', 'chart', 'Mon activité'], ['grv_profile', 'settings', 'Mes coordonnées']]
        : [['grv_profile', 'settings', 'Mes coordonnées']],
    'actions'        => $cloche,
    'connexion'      => 'grv_login',
    'inscription'    => 'grv_register',
    'deconnexion'    => 'grv_logout',
    'pleine_largeur' => $fullWidth ?? false,
    'slogan'         => 'Prenez rendez-vous avec un médecin en Tunisie et ne manquez plus aucune consultation.',
]);
