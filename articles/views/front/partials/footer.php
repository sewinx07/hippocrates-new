<?php
/** FRONT OFFICE du module : fournit le menu et le contenu au gabarit commun. */
$role = (string) ($_SESSION['role'] ?? '');
Hippo::front([
    'titre'       => ($pageTitle ?? 'Articles') . ' — Hippocrates',
    'css'         => ['assets/css/articles.css'],
    'contenu'     => (string) ob_get_clean(),
    'menu'        => array_merge(
        [['articles', 'Articles', 'article_details']],
        $role !== '' ? [['favorites', 'Favoris'], ['profile', 'Mes alertes', 'profile_save']] : [],
        in_array($role, ['professionnel', 'admin'], true) ? [['my_articles', 'Mes articles', 'article_form', 'article_edit', 'article_create', 'article_update']] : [],
        $role === 'admin' ? [['admin_dashboard', 'Administration']] : []
    ),
    'compte'      => [['favorites', 'star', 'Mes favoris'], ['profile', 'bell', 'Mes alertes SMS']],
    'connexion'   => 'login',
    'inscription' => 'register',
    'deconnexion' => 'logout',
    'slogan'      => 'Des conseils fiables, rédigés par des professionnels de santé.',
    'js'          => false,
]);
