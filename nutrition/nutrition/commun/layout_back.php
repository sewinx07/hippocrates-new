<?php
/**
 * Gabarit commun du BACK OFFICE (administrateur et espace professionnel). Appelé par Hippo::back($p).
 *
 * $p['menu']     groupes du menu latéral : ['Titre du groupe' => [[action, icône, libellé, autres actions actives...], ...]]
 * $p['espace']   « Administration » (défaut) ou « Espace professionnel »
 * $p['entete']   HTML placé dans la barre du haut (recherche, etc.)
 * $p['actions']  boutons à droite du titre
 * $p['compte']   action du lien vers son compte (facultatif)
 * Autres clés (titre, contenu, deconnexion, css, scripts, avant, js) : voir layout_front.php.
 */
$espace = (string)($p['espace'] ?? 'Administration');
$titre  = trim((string)preg_replace('/\s*[-—–|]\s*(Administration|Hippocrates|Espace professionnel|Espace médecin|Back Office).*$/u', '', (string)($p['titre'] ?? 'Administration')));
$nom    = self::nomAffiche();
$voisins = array_values(array_filter(self::modulesInstalles(), static fn(string $m): bool => $m !== self::$module));
$role   = ($_SESSION['role'] ?? '') === 'admin' ? 'Administrateur' : 'Professionnel';
?>
<!DOCTYPE html>
<html lang="fr">
<head><?= self::head((string)($p['titre'] ?? 'Administration'), $p['css'] ?? []) ?></head>
<body class="back">
<a class="skip-link" href="#main-content">Aller au contenu principal</a>
<?= $p['avant'] ?? '' ?>
<input type="checkbox" id="menu-back" class="menu-case" aria-label="Ouvrir le menu">
<aside class="sidebar">
    <a class="brand" href="<?= self::e(self::urlPortail() ?? 'index.php') ?>"><?= self::logo() ?><span>Hippocrates<small><?= self::e($espace) ?></small></span></a>
    <nav aria-label="<?= self::e($espace) ?>">
        <?php foreach ($p['menu'] ?? [] as $groupe => $liens): ?>
            <div class="sidebar-group"><?= self::e($groupe) ?></div>
            <?php foreach ($liens as $lien): ?>
                <a href="index.php?action=<?= self::e($lien[0]) ?>"<?= self::actif(array_merge([$lien[0]], array_slice($lien, 3))) ?>><?= self::icone($lien[1]) ?> <?= self::e($lien[2]) ?></a>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <?php if ($voisins !== []): ?>
            <div class="sidebar-group">Autres modules</div>
            <?php foreach ($voisins as $m): ?>
                <a href="<?= self::e(self::urlModule($m)) ?>"><?= self::icone(self::MODULES[$m][1]) ?> <?= self::e($m === 'utilisateurs' && $role !== 'Administrateur' ? 'Mon compte' : self::MODULES[$m][0]) ?></a>
            <?php endforeach; ?>
        <?php endif; ?>
    </nav>
    <?= self::formDeconnexion((string)($p['url_deconnexion'] ?? 'index.php?action=' . ($p['deconnexion'] ?? '')), 'sidebar-logout') ?>
</aside>

<div class="content-area">
    <header class="topbar">
        <label for="menu-back" class="menu-toggle"><?= self::icone('menu', 22) ?></label>
        <?= $p['entete'] ?? '' ?>
        <div class="topbar-right">
            <<?= isset($p['compte']) ? 'a href="index.php?action=' . self::e($p['compte']) . '"' : 'span' ?> class="user-chip">
                <span class="avatar"><?= self::e(self::initiales($nom)) ?></span>
                <span><strong><?= self::e($nom) ?></strong><small><?= $role ?></small></span>
            </<?= isset($p['compte']) ? 'a' : 'span' ?>>
        </div>
    </header>
    <main id="main-content" class="page-content" tabindex="-1">
        <div class="page-head">
            <div><p class="crumbs"><?= self::e($espace) ?> / <?= self::e(self::MODULES[self::$module][0] ?? '') ?></p><h1><?= self::e($titre) ?></h1></div>
            <div class="btn-row"><?= $p['actions'] ?? '' ?></div>
        </div>
        <?= $p['contenu'] ?? '' ?>
    </main>
</div>
<?php if ($p['js'] ?? true): ?><script src="commun/js/hippocrates.js"></script><?php endif; ?>
<?= $p['scripts'] ?? '' ?>
</body>
</html>
