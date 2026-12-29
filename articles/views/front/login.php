<?php $pageTitle = 'Connexion'; require __DIR__ . '/partials/header.php'; ?>
<section class="auth">
    <div class="auth-side">
        <h1>Articles et prévention</h1>
        <p>Des conseils clairs, relus avant publication.</p>
        <ul><li>Favoris et alertes par catégorie</li><li>Questions et commentaires modérés</li><li>Articles écrits par des professionnels</li></ul>
    </div>
    <div class="auth-form">
    <h2>Connexion</h2>
    <p class="muted">Accédez aux articles de sensibilisation.</p>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
    <?php endif; ?>
    <form class="form-grid" method="post" action="<?= e(url_for('login_submit')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <div class="field">
            <label for="login">Nom d'utilisateur ou e-mail</label>
            <input type="text" id="login" name="login" value="<?= e($oldLogin ?? '') ?>" autocomplete="username" autofocus>
        </div>
        <div class="field">
            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password" autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
    </form>
    <p class="muted">Pas encore de compte ? <a href="<?= e(url_for('register')) ?>">Créer un compte</a></p>
    </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
