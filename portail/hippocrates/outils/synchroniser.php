<?php
declare(strict_types=1);

/**
 * Recopie le dossier commun/ de la racine dans chaque module présent.
 * À lancer après chaque modification de commun/ :   php outils/synchroniser.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$source = dirname(__DIR__) . '/commun';
foreach (glob(dirname(__DIR__) . '/modules/*', GLOB_ONLYDIR) ?: [] as $module) {
    $n = 0;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS)) as $fichier) {
        $nom = substr($fichier->getPathname(), strlen($source) + 1);
        if ($nom === 'socle.sql') { continue; } // déjà inclus dans le database.sql de chaque module
        $cible = "$module/commun/$nom";
        if (!is_dir(dirname($cible))) { mkdir(dirname($cible), 0775, true); }
        copy($fichier->getPathname(), $cible);
        $n++;
    }
    echo basename($module) . " : $n fichiers copiés\n";
}
