<?php
/** FRONT OFFICE du module : fournit le menu et le contenu ($content) au gabarit commun. */
Hippo::front([
    'titre'       => $title . ' — Hippocrates',
    'css'         => ['assets/css/nutrition.css'],
    'contenu'     => flash_messages() . $content,
    'menu'        => array_map(static fn(array $i): array => array_merge([$i['action'], $i['label']], $i['also']), Router::menu('front')),
    'compte'      => [['nutrition.profile', 'food', 'Mon profil nutritionnel'], ['nutrition.export', 'download', 'Exporter mes repas']],
    'connexion'   => 'login',
    'inscription' => 'register',
    'deconnexion' => 'logout',
    'slogan'      => 'Mangez mieux, un repas à la fois.',
    'scripts'     => '<script src="assets/js/validation.js"></script><script src="assets/js/nutrition.js"></script>',
]);
