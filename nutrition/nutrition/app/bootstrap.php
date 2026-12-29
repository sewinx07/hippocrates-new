<?php
/**
 * app/bootstrap.php
 * Chargement des helpers et de l'autoloader (classes core, Models, Controllers).
 * La session et les en-têtes de sécurité sont dans index.php.
 */
require_once __DIR__ . '/core/helpers.php';
require_once __DIR__ . '/config/database.php';

spl_autoload_register(function (string $class): void {
    foreach (['core', 'Models', 'Controllers'] as $dir) {
        $file = __DIR__ . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});
