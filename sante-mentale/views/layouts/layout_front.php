<?php
declare(strict_types=1);

/** FRONT OFFICE du module : fournit le menu et le contenu au gabarit commun. */
$connecte = Security::isAuthenticated();
ob_start();
require __DIR__ . '/notifications.php';
$scripts = ob_get_clean();

Hippo::front([
    'titre'       => $pageTitle ?? 'Santé mentale — Hippocrates',
    'css'         => ['assets/css/sante-mentale.css'],
    'contenu'     => $content ?? '',
    'menu'        => array_merge(
        $connecte ? [['mh_front', 'Journal d\'humeur'], ['mh_front_exercises', 'Exercices']] : [],
        [['mh_breathing', 'Respiration guidée']],
        Security::hasRole('admin') ? [['mh_admin', 'Administration']] : []
    ),
    'compte'      => [['mh_export', 'download', 'Exporter mon journal']],
    'connexion'   => 'mh_login',
    'inscription' => 'mh_register',
    'deconnexion' => 'mh_logout',
    'slogan'      => 'Prenez quelques minutes par jour pour noter votre humeur et prendre soin de vous.',
    'scripts'     => $scripts,
]);
