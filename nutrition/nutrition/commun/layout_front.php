<?php
/**
 * Gabarit commun du FRONT OFFICE. Appelé par Hippo::front($p).
 *
 * $p['titre']        titre de l'onglet
 * $p['contenu']      HTML de la page
 * $p['menu']         liens du module : [[action, libellé, autres actions actives...], ...]
 * $p['compte']       menu du compte : [[action, icône, libellé], ...]
 * $p['connexion']    action locale de connexion     $p['inscription']  action locale d'inscription (facultatif)
 * $p['deconnexion']  action locale de déconnexion
 * $p['slogan']       phrase du pied de page
 * $p['css']          feuilles propres au module     $p['scripts']      HTML ajouté avant </body>
 * $p['avant']        HTML ajouté après <body>       $p['actions']      HTML ajouté à droite de l'en-tête
 * $p['pleine_largeur'] vrai pour une page sans marges
 * $p['js']           faux pour un module sans JavaScript
 */
$connecte = !empty($_SESSION['user_id']);
$nom      = self::nomAffiche();
$menu     = $p['menu'] ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<head><?= self::head((string)($p['titre'] ?? 'Hippocrates'), $p['css'] ?? []) ?></head>
<body class="front">
<a class="skip-link" href="#main-content">Aller au contenu principal</a>
<?= $p['avant'] ?? '' ?>
<?= self::barreModules() ?>
<header class="site-header">
    <div class="shell">
        <a class="brand" href="<?= self::e(self::urlPortail() ?? 'index.php') ?>"><?= self::logo() ?><span>Hippocrates</span></a>
        <?php if ($menu !== []): ?>
        <input type="checkbox" id="menu-front" class="menu-case" aria-label="Ouvrir le menu">
        <label for="menu-front" class="menu-toggle"><?= self::icone('menu', 22) ?></label>
        <nav class="site-nav" aria-label="Navigation du module">
            <?php foreach ($menu as $lien): ?>
                <a href="index.php?action=<?= self::e($lien[0]) ?>"<?= self::actif(array_merge([$lien[0]], array_slice($lien, 2))) ?>><?= self::e($lien[1]) ?></a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>
        <div class="header-actions">
            <?= $p['actions'] ?? '' ?>
            <?php if ($connecte): ?>
                <details class="account">
                    <summary class="account-btn"><span class="avatar"><?= self::e(self::initiales($nom)) ?></span><span class="account-name"><?= self::e($nom) ?></span></summary>
                    <div class="dropdown">
                        <?php foreach ($p['compte'] ?? [] as [$action, $ic, $libelle]): ?>
                            <a href="index.php?action=<?= self::e($action) ?>"><?= self::icone($ic) ?> <?= self::e($libelle) ?></a>
                        <?php endforeach; ?>
                        <?php if (self::$module !== 'utilisateurs' && self::estInstalle('utilisateurs')): ?>
                            <a href="<?= self::e(self::urlModule('utilisateurs')) ?>"><?= self::icone('user') ?> Mon compte</a>
                        <?php endif; ?>
                        <?= self::formDeconnexion((string)($p['url_deconnexion'] ?? 'index.php?action=' . ($p['deconnexion'] ?? ''))) ?>
                    </div>
                </details>
            <?php else: ?>
                <?php if (isset($p['connexion'])): ?><a class="btn btn-ghost" href="<?= self::e(self::urlConnexion($p['connexion'])) ?>">Connexion</a><?php endif; ?>
                <?php if (isset($p['inscription'])): ?><a class="btn btn-primary" href="<?= self::e(self::urlInscription($p['inscription'])) ?>">Inscription</a><?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</header>

<main id="main-content" class="<?= empty($p['pleine_largeur']) ? 'shell front-main' : '' ?>" tabindex="-1">
<?= $p['contenu'] ?? '' ?>
</main>

<footer class="site-footer">
    <div class="shell footer-grid">
        <div>
            <div class="brand"><?= self::logo() ?><span>Hippocrates</span></div>
            <p><?= self::e($p['slogan'] ?? 'Votre santé, votre espace, vos données.') ?></p>
        </div>
        <?php if ($menu !== []): ?>
        <div>
            <h4><?= self::e(self::MODULES[self::$module][0] ?? 'Navigation') ?></h4>
            <?php foreach ($menu as $lien): ?><a href="index.php?action=<?= self::e($lien[0]) ?>"><?= self::e($lien[1]) ?></a><?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div>
            <h4>Informations</h4>
            <p>Les conseils affichés sont donnés à titre préventif et ne remplacent pas un avis médical.</p>
            <p>Projet Technologies Web, ESPRIT 2026-2027</p>
        </div>
    </div>
</footer>
<?php if ($p['js'] ?? true): ?><script src="commun/js/hippocrates.js"></script><?php endif; ?>
<?= $p['scripts'] ?? '' ?>
</body>
</html>
