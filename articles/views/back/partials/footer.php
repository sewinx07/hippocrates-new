<?php
/** BACK OFFICE du module (administrateur). */
Hippo::back([
    'titre'       => $pageTitle ?? 'Administration',
    'css'         => ['assets/css/articles.css'],
    'contenu'     => (string) ob_get_clean(),
    'actions'     => $pageActions ?? '',
    'menu'        => [
        'Articles'   => [['admin_dashboard', 'grid', 'Tableau de bord'], ['admin_articles', 'book', 'Articles', 'article_form', 'article_edit', 'article_create', 'article_update'],
            ['admin_comments', 'message', 'Commentaires'], ['admin_categories', 'tag', 'Catégories', 'admin_category_save'], ['admin_sms', 'phone', 'SMS', 'admin_sms_send']],
        'Navigation' => [['articles', 'home', 'Voir le site']],
    ],
    'deconnexion' => 'logout',
    'js'          => false,
]);
