<?php
/** BACK OFFICE du module (administrateur). */
Hippo::back([
    'titre'       => $title,
    'css'         => ['assets/css/nutrition.css'],
    'contenu'     => flash_messages() . $content,
    'actions'     => $pageActions ?? '',
    'menu'        => array_map(static fn(array $items): array => array_map(
        static fn(array $i): array => array_merge([$i['action'], $i['icon'], $i['label']], $i['also']), $items), Router::menuGroups()),
    'deconnexion' => 'logout',
    'scripts'     => '<script src="assets/js/validation.js"></script><script src="assets/js/nutrition.js"></script>',
]);
