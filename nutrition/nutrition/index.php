<?php
declare(strict_types=1);

/**
 * MODULE NUTRITION : contrôleur frontal (seul fichier appelé par le navigateur).
 *   1. session commune   2. en-têtes de sécurité   3. classes   4. routage (app/routes/*.php)
 */
require_once __DIR__ . '/commun/Hippo.php';
Hippo::init('nutrition');

header('X-Frame-Options: DENY');                      // anti clickjacking
header('X-Content-Type-Options: nosniff');            // pas de MIME-sniffing
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; "
     . "img-src 'self' data:; font-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");

require_once __DIR__ . '/app/bootstrap.php';

// Le rôle et le statut du compte sont relus à chaque page : un compte bloqué perd aussitôt son accès.
Hippo::verifierCompte(Database::getConnexion());

Router::boot(__DIR__ . '/app/routes');

$action = $_GET['action'] ?? 'home';
Router::dispatch(is_string($action) && $action !== '' ? $action : 'home', $_SERVER['REQUEST_METHOD']);
