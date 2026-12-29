<?php $pageTitle = 'Inscription'; require __DIR__ . '/partials/header.php'; ?>
<section class="auth">
    <div class="auth-side">
        <h1>Articles et prévention</h1>
        <p>Des conseils clairs, relus avant publication.</p>
        <ul><li>Favoris et alertes par catégorie</li><li>Questions et commentaires modérés</li><li>Articles écrits par des professionnels</li></ul>
    </div>
    <div class="auth-form">
    <h2>Créer un compte</h2>
    <p class="muted">Rejoignez la communauté et suivez les articles qui vous intéressent.</p>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
    <?php endif; ?>
    <form class="form-grid" method="post" action="<?= e(url_for('register_submit')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <div class="field">
            <label for="full_name">Nom complet <span class="req">*</span></label>
            <input type="text" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" maxlength="150" autocomplete="name" required>
        </div>
        <div class="field">
            <label for="username">Nom d'utilisateur <span class="req">*</span></label>
            <input type="text" id="username" name="username" value="<?= e($old['username']) ?>" maxlength="50" autocomplete="username" required>
        </div>
        <div class="field">
            <label for="email">E-mail <span class="req">*</span></label>
            <input type="text" id="email" name="email" value="<?= e($old['email']) ?>" maxlength="150" autocomplete="email" inputmode="email" required>
        </div>
        <div class="field">
            <label for="phone">Téléphone <small>(facultatif, pour les alertes SMS)</small></label>
            <input type="text" id="phone" name="phone" value="<?= e($old['phone']) ?>" placeholder="20 123 456" inputmode="tel">
        </div>
        <div class="field">
            <label for="password">Mot de passe <span class="req">*</span> <small>(8 caractères min., une majuscule, une minuscule et un chiffre)</small></label>
            <input type="password" id="password" name="password" autocomplete="new-password" required>
        </div>
        <div class="field">
            <label for="password_confirm">Confirmer le mot de passe <span class="req">*</span></label>
            <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Créer mon compte</button>
    </form>
    <p class="muted">Déjà inscrit ? <a href="<?= e(url_for('login')) ?>">Se connecter</a></p>
    </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
