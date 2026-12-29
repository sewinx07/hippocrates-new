<?php
declare(strict_types=1);

/** FRONT OFFICE du module : fournit le menu et le contenu au gabarit commun. */
$menu = Security::currentUserId() > 0
    ? [['mod1_account', 'Mon compte']]
    : [['mod1_login', 'Connexion'], ['mod1_register', 'Inscription']];

Hippo::front([
    'titre'       => $pageTitle ?? 'Hippocrates',
    'contenu'     => $content ?? '',
    'menu'        => $menu,
    'compte'      => [['mod1_account', 'settings', 'Mon compte']],
    'connexion'   => 'mod1_login',
    'inscription' => 'mod1_register',
    'deconnexion' => 'mod1_logout',
    'slogan'      => 'Un seul compte pour tous les services du site.',
]);
