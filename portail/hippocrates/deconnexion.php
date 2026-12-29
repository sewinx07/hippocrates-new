<?php
declare(strict_types=1);

/** Déconnexion depuis le portail : ferme la session commune à tous les modules. */
require_once __DIR__ . '/commun/Hippo.php';
Hippo::init('portail');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals(Hippo::csrf(), (string)($_POST['csrf_token'] ?? ''))) {
    $_SESSION = [];
    session_regenerate_id(true);
}
header('Location: index.php');
