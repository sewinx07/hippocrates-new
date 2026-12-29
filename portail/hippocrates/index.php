<?php
declare(strict_types=1);

/**
 * PORTAIL HIPPOCRATES : page d'accueil commune. Elle détecte les modules présents dans « modules/ ».
 * Aucun module n'en dépend : chacun fonctionne aussi sans ce fichier.
 */
require_once __DIR__ . '/commun/Hippo.php';
require_once __DIR__ . '/outils/connexion.php';
Hippo::init('portail');

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:");

$installes = array_values(array_intersect(array_keys(Hippo::MODULES), Hippo::modulesInstalles()));
$baseOk = true;
$aImporter = [];
try {
    $pdo = connexion();
    $etat = modulesImportes($pdo);
    $aImporter = array_filter($installes, static fn(string $m): bool => !$etat[$m]);
    if ($aImporter === [] && $installes !== []) { Hippo::verifierCompte($pdo); }
} catch (PDOException $e) {
    $baseOk = false;
}
$connecte = !empty($_SESSION['user_id']);
$local    = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);

ob_start();
?>
<section class="hero"><div class="shell">
    <h1>Votre santé, réunie en un seul endroit</h1>
    <p>Dossier médical, rendez-vous, nutrition, sport, santé mentale et conseils de prévention.</p>
    <div class="btn-row">
        <?php if ($connecte): ?><span class="portail-bonjour">Bonjour <?= Hippo::e(Hippo::nomAffiche()) ?>, choisissez un espace.</span>
        <?php elseif (in_array('utilisateurs', $installes, true)): ?>
            <a class="btn btn-lg portail-clair" href="<?= Hippo::e(Hippo::urlInscription('')) ?>">Créer mon compte</a>
            <a class="btn btn-lg portail-contour" href="<?= Hippo::e(Hippo::urlConnexion('')) ?>">Se connecter</a>
        <?php endif; ?>
    </div>
</div></section>

<div class="shell section">
    <?php if ((!$baseOk || $aImporter !== []) && $local): ?>
        <div class="alert alert-warning">La base de données n'est pas encore prête<?= $aImporter !== [] ? ' pour : ' . Hippo::e(implode(', ', $aImporter)) : '' ?>.
            <a href="installer.php"><strong>Lancer l'installation</strong></a></div>
    <?php endif; ?>
    <div class="services">
        <?php foreach (Hippo::MODULES as $slug => [$titre, $icone, $description]): ?>
            <?php if (in_array($slug, $installes, true)): ?>
                <a class="service" href="<?= Hippo::e(Hippo::urlModule($slug)) ?>"><span class="ico"><?= Hippo::icone($icone, 24) ?></span><h3><?= Hippo::e($titre) ?></h3><p class="muted"><?= Hippo::e($description) ?></p></a>
            <?php elseif ($local): ?>
                <div class="service portail-absent"><span class="ico"><?= Hippo::icone($icone, 24) ?></span><h3><?= Hippo::e($titre) ?></h3><p class="muted">Module pas encore installé dans <code>modules/<?= Hippo::e($slug) ?></code></p></div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>
<div class="portail-fin"></div>
<?php
$contenu = (string)ob_get_clean();
Hippo::front([
    'titre'           => 'Hippocrates, votre espace santé',
    'css'             => ['outils/portail.css'],
    'contenu'         => $contenu,
    'pleine_largeur'  => true,
    'connexion'       => in_array('utilisateurs', $installes, true) ? 'x' : null,
    'inscription'     => in_array('utilisateurs', $installes, true) ? 'x' : null,
    'url_deconnexion' => 'deconnexion.php',
]);
