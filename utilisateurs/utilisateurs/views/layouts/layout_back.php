<?php
declare(strict_types=1);

/** BACK OFFICE du module (administrateur ou professionnel selon le rôle). */
$estAdmin = Security::currentRole() === 'admin';
$menu = $estAdmin ? ['Gestion' => [['mod1_admin_users', 'users', 'Utilisateurs']]] : [];
$menu['Espace personnel'] = [['mod1_account', 'settings', 'Mon compte']];
Hippo::back([
    'titre'       => $pageTitle ?? 'Administration',
    'contenu'     => $content ?? '',
    'espace'      => $estAdmin ? 'Administration' : 'Espace professionnel',
    'menu'        => $menu,
    'compte'      => 'mod1_account',
    'actions'     => $pageActions ?? '',
    'deconnexion' => 'mod1_logout',
]);
