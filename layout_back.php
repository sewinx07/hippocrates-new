<?php
declare(strict_types=1);

/** BACK OFFICE du module (administrateur ou professionnel selon le rôle). */
$estAdmin = Security::currentRole() === 'admin';
Hippo::back([
    'titre'       => $pageTitle ?? 'Administration',
    'contenu'     => $content ?? '',
    'espace'      => $estAdmin ? 'Administration' : 'Espace professionnel',
    'menu'        => $estAdmin
        ? ['Gestion' => [['mod1_admin_consultations', 'stetho', 'Consultations']]]
        : ['Patients' => [['mod1_pro_consultations', 'stetho', 'Mes consultations', 'mod1_pro_consultation_edit']],
           'Espace personnel' => [['mod1_profile', 'heart', 'Mon profil santé']]],
    'actions'     => $pageActions ?? '',
    'deconnexion' => 'mod1_logout',
]);
