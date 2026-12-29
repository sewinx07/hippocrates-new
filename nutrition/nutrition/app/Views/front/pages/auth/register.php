<?php /** Inscription. Variables : $errors (champ => message), $old */ ?>
<section class="auth">
    <div class="auth-side">
        <h1>Nutrition</h1>
        <p>Suivez vos repas et votre hydratation, sans vous compliquer la vie.</p>
        <ul><li>Objectif calorique personnalisé</li><li>Journal des repas</li><li>Conseils adaptés à votre régime</li></ul>
    </div>
    <div class="auth-form">
        <h2>Créer un compte</h2>
        <form method="post" action="<?= e(url('register')) ?>" class="form-grid" novalidate data-validate>
            <?= csrf_field() ?>
            <div class="field"><label for="full_name">Nom complet</label><input type="text" id="full_name" name="full_name" class="<?= is_invalid($errors, 'full_name') ?>" value="<?= old_value($old, 'full_name') ?>" required autocomplete="name" minlength="3" maxlength="150"><?= feedback($errors, 'full_name') ?></div>
            <div class="field"><label for="username">Nom d'utilisateur</label><input type="text" id="username" name="username" class="<?= is_invalid($errors, 'username') ?>" value="<?= old_value($old, 'username') ?>" required autocomplete="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9_\-]{3,50}" title="3 à 50 caractères : lettres, chiffres, _ ou -"><?= feedback($errors, 'username') ?></div>
            <div class="field"><label for="email">E-mail</label><input type="email" id="email" name="email" class="<?= is_invalid($errors, 'email') ?>" value="<?= old_value($old, 'email') ?>" required autocomplete="email" maxlength="150"><?= feedback($errors, 'email') ?></div>
            <div class="field"><label for="password">Mot de passe</label><input type="password" id="password" name="password" class="<?= is_invalid($errors, 'password') ?>" required autocomplete="new-password" minlength="8" data-password-policy><?= feedback($errors, 'password') ?></div>
            <span class="hint">8 caractères au moins, avec une majuscule, une minuscule et un chiffre.</span>
            <div class="field"><label for="password_confirm">Confirmer le mot de passe</label><input type="password" id="password_confirm" name="password_confirm" class="<?= is_invalid($errors, 'password_confirm') ?>" required autocomplete="new-password" data-match="#password"><?= feedback($errors, 'password_confirm') ?></div>
            <button type="submit" class="btn btn-primary btn-block">Créer mon compte</button>
            <p class="muted">Déjà inscrit ? <a href="<?= e(url('login')) ?>">Se connecter</a></p>
        </form>
    </div>
</section>
