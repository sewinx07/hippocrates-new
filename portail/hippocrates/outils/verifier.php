<?php
declare(strict_types=1);

/**
 * Vérifie le projet avant un envoi sur GitHub ou une présentation.
 * Utilisation, à la racine du projet :   php outils/verifier.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/connexion.php';

$racine = dirname(__DIR__);
$echecs = 0;
$dire = static function (bool $ok, string $texte, string $aide = '') use (&$echecs): void {
    if (!$ok) { $echecs++; }
    echo ($ok ? '  [OK]     ' : '  [ERREUR] ') . $texte . (!$ok && $aide !== '' ? "\n           -> $aide" : '') . "\n";
};
/** @return array<string, string> chemin relatif => empreinte */
$empreintes = static function (string $dossier): array {
    $r = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dossier, FilesystemIterator::SKIP_DOTS)) as $f) {
        $nom = str_replace('\\', '/', substr($f->getPathname(), strlen($dossier) + 1));
        // Les fins de ligne peuvent changer entre Windows et Linux : elles ne comptent pas.
        if ($nom !== 'socle.sql') { $r[$nom] = md5(str_replace("\r\n", "\n", (string)file_get_contents($f->getPathname()))); }
    }
    ksort($r);
    return $r;
};

echo "\nServeur\n";
$dire(PHP_VERSION_ID >= 80100, 'PHP ' . PHP_VERSION, 'PHP 8.1 ou plus récent est nécessaire : installez une version récente de XAMPP.');
foreach (['pdo_mysql', 'mbstring'] as $ext) { $dire(extension_loaded($ext), "Extension $ext", "Activez extension=$ext dans php.ini."); }

$reference = $empreintes($racine . '/commun');
$presents  = [];
foreach (array_keys(Hippo::MODULES) as $m) {
    $dossier = "$racine/modules/$m";
    echo "\nModule $m\n";
    if (!is_dir($dossier)) { echo "  [ABSENT] Dossier modules/$m pas encore ajouté\n"; continue; }
    $presents[] = $m;
    foreach (['index.php', 'database.sql', 'README.md', 'GUIDE_GITHUB.md', 'commun/Hippo.php'] as $f) {
        if (!is_file("$dossier/$f")) { $dire(false, $f, 'Fichier absent : vérifiez que le dossier n\'a pas été copié en double (modules/' . $m . '/' . $m . ').'); }
    }
    $differents = is_dir("$dossier/commun") ? array_keys(array_diff_assoc($reference, $empreintes("$dossier/commun")) + array_diff_assoc($empreintes("$dossier/commun"), $reference)) : ['tout'];
    $dire($differents === [], 'Dossier commun/ identique à celui de la racine', 'Fichiers différents : ' . implode(', ', $differents) . '. Lancez : php outils/synchroniser.php');
    $fautes = [];
    $nombre = 0;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dossier, FilesystemIterator::SKIP_DOTS)) as $f) {
        if ($f->getExtension() !== 'php') { continue; }
        $nombre++;
        try { token_get_all((string)file_get_contents($f->getPathname()), TOKEN_PARSE); }
        catch (ParseError $e) { $fautes[] = substr($f->getPathname(), strlen($dossier) + 1) . ' ligne ' . $e->getLine(); }
    }
    $dire($fautes === [], "Syntaxe de $nombre fichiers PHP", implode(', ', $fautes));
}

echo "\nBase de données\n";
try {
    $etat = modulesImportes(connexion());
    $dire(true, 'Connexion à la base ' . Hippo::configBase()['name']);
    foreach ($presents as $m) { $dire($etat[$m], "Tables du module $m", 'Ouvrez installer.php dans le navigateur, ou importez modules/' . $m . '/database.sql dans phpMyAdmin.'); }
} catch (PDOException $e) {
    $dire(false, 'Connexion à la base', 'Démarrez MySQL, puis ouvrez installer.php. Détail : ' . $e->getMessage());
}

echo "\n" . ($echecs === 0 ? 'Tout est en ordre.' : "$echecs problème(s) à corriger.") . ' Modules présents : ' . count($presents) . " sur 7.\n\n";
exit($echecs === 0 ? 0 : 1);
