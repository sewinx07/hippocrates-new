<?php
declare(strict_types=1);

/**
 * INSTALLATION : crée la base et importe le database.sql de chaque module présent.
 * Utilisable seulement depuis l'ordinateur qui héberge le site. Ne supprime aucune donnée.
 */
require_once __DIR__ . '/outils/connexion.php';
Hippo::init('portail');

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    Hippo::message('Accès refusé', 'L\'installation se lance uniquement depuis l\'ordinateur qui héberge le site.');
    exit;
}

$installes = array_values(array_intersect(array_keys(Hippo::MODULES), Hippo::modulesInstalles()));
$resultats = [];
$erreur    = '';
try {
    $pdo = connexion(false);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals(Hippo::csrf(), (string)($_POST['csrf_token'] ?? ''))) {
            $erreur = 'Le formulaire a expiré, recommencez.';
        } else {
            foreach ($installes as $m) {
                try {
                    importerSql($pdo, __DIR__ . "/modules/$m/database.sql");
                    $resultats[$m] = '';
                } catch (Throwable $e) {
                    $resultats[$m] = $e->getMessage();
                    $pdo = connexion(false);
                }
            }
        }
    }
} catch (PDOException $e) {
    $erreur = 'Connexion à MySQL impossible : ' . $e->getMessage() . '. Démarrez MySQL dans XAMPP. Si MySQL a un mot de passe, copiez config.local.exemple.php sous le nom config.local.php et indiquez-le.';
}
$etat = [];
try { $etat = modulesImportes(connexion()); } catch (PDOException) { /* base pas encore créée */ }

ob_start();
?>
<div class="page-title"><h1>Installation</h1><p>Crée la base « <?= Hippo::e(Hippo::configBase()['name']) ?> » et importe les tables de chaque module présent. Rien n'est supprimé : vous pouvez relancer cette page à tout moment.</p></div>
<?php if ($erreur !== ''): ?><div class="alert alert-danger"><?= Hippo::e($erreur) ?></div><?php endif; ?>
<?php if ($resultats !== [] && array_filter($resultats) === []): ?><div class="alert alert-success">Installation terminée. <a href="index.php"><strong>Ouvrir Hippocrates</strong></a></div><?php endif; ?>
<section class="card">
    <table class="data-table"><thead><tr><th>Module</th><th>Dossier</th><th>Base de données</th></tr></thead><tbody>
    <?php foreach (Hippo::MODULES as $m => [$titre]): $present = in_array($m, $installes, true); ?>
        <tr><td><strong><?= Hippo::e($titre) ?></strong></td>
            <td><span class="badge <?= $present ? 'success' : 'muted' ?>"><?= $present ? 'Présent' : 'Absent' ?></span> <small>modules/<?= $m ?></small></td>
            <td><?php if (!empty($resultats[$m])): ?><span class="badge danger">Erreur</span> <small><?= Hippo::e($resultats[$m]) ?></small>
                <?php elseif (!$present): ?><small>Module absent</small>
                <?php else: ?><span class="badge <?= !empty($etat[$m]) ? 'success' : 'warning' ?>"><?= !empty($etat[$m]) ? 'Importée' : 'À importer' ?></span><?php endif; ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
</section>
<form method="post" class="btn-row"><input type="hidden" name="csrf_token" value="<?= Hippo::csrf() ?>">
    <button type="submit" class="btn btn-primary"<?= $installes === [] ? ' disabled' : '' ?>>Installer ou mettre à jour la base</button>
    <a class="btn btn-outline" href="index.php">Retour à l'accueil</a></form>
<section class="card" style="margin-top:24px"><h2>Comptes de démonstration</h2><p>Mot de passe de tous les comptes : <code>Hippocrates2026!</code></p>
    <dl class="details"><dt>Administrateur</dt><dd>admin</dd><dt>Professionnels</dt><dd>dr_bensalah, dr_trabelsi</dd><dt>Patients</dt><dd>sophie_m, karim_b, ines_t</dd></dl></section>
<?php
Hippo::front(['titre' => 'Installation de Hippocrates', 'contenu' => (string)ob_get_clean(), 'url_deconnexion' => 'deconnexion.php']);
