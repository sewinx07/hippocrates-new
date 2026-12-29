<?php /** Connexion. Variables : $errors (champ => message), $old */ ?>
<section class="auth">
    <div class="auth-side">
        <h1>Nutrition</h1>
        <p>Suivez vos repas et votre hydratation, sans vous compliquer la vie.</p>
        <ul><li>Objectif calorique personnalisé</li><li>Journal des repas</li><li>Conseils adaptés à votre régime</li></ul>
    </div>
    <div class="auth-form">
        <h2>Connexion</h2>
        <?php if (!empty($errors['global'])): ?><div class="alert alert-danger"><?= e($errors['global']) ?></div><?php endif; ?>
        <form method="post" action="<?= e(url('login')) ?>" class="form-grid" novalidate data-validate>
            <?= csrf_field() ?>
            <div class="field"><label for="login">E-mail ou nom d'utilisateur</label><input type="text" id="login" name="login" class="<?= is_invalid($errors, 'login') ?>" value="<?= old_value($old, 'login') ?>" required autocomplete="username" maxlength="150"><?= feedback($errors, 'login') ?></div>
            <div class="field"><label for="password">Mot de passe</label><input type="password" id="password" name="password" class="<?= is_invalid($errors, 'password') ?>" required autocomplete="current-password"><?= feedback($errors, 'password') ?></div>
            <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
            <p class="muted">Pas encore de compte ? <a href="<?= e(url('register')) ?>">Créer un compte</a></p>
        </form>
    </div>
</section>
