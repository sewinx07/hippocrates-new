<?php
declare(strict_types=1);

/** FRONT OFFICE du module : fournit le menu et le contenu au gabarit commun. */
$menu = Security::currentUserId() > 0
    ? [['mod1_profile', 'Mon profil santé', 'mod1_consultation_edit']]
    : [['mod1_login', 'Connexion'], ['mod1_register', 'Inscription']];
if (Security::currentRole() === 'professionnel') { $menu[] = ['mod1_pro_consultations', 'Espace professionnel']; }

Hippo::front([
    'titre'       => $pageTitle ?? 'Hippocrates',
    'contenu'     => $content ?? '',
    'menu'        => $menu,
    'compte'      => [['mod1_profile', 'heart', 'Mon profil santé']],
    'connexion'   => 'mod1_login',
    'inscription' => 'mod1_register',
    'deconnexion' => 'mod1_logout',
    'slogan'      => 'Votre dossier santé, vos consultations et vos prescriptions au même endroit.',
]);
