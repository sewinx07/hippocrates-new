<?php
declare(strict_types=1);

$old = $old ?? [];
$toasts = $toasts ?? [];
$fieldErrors = is_array($_SESSION['login_errors'] ?? null) ? $_SESSION['login_errors'] : [];
unset($_SESSION['login_errors']);
ob_start();
?>
<section class="auth">
    <div class="auth-side">
        <h1>Hippocrates</h1>
        <p>Vos rendez-vous médicaux, vos rappels et les cabinets de Tunisie au même endroit.</p>
        <ul><li>Réservez en quelques clics</li><li>Retrouvez vos rendez-vous</li><li>Programmez vos rappels</li></ul>
    </div>
    <div class="auth-form">
                <h2>Connexion</h2>
                <p class="muted">Entrez vos identifiants pour continuer.</p>
                <form id="loginForm" method="post" action="index.php?action=grv_login_submit" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <div class="form-grid">
                        <div class="field">
                            <label for="login">Email ou nom d'utilisateur</label>
                            <input type="text" id="login" name="login" autocomplete="username" value="<?= h($old['login'] ?? '') ?>">
                            <span class="field-error" role="alert"><?= h($fieldErrors['login'] ?? '') ?></span>
                        </div>
                        <div class="field">
                            <label for="password">Mot de passe</label>
                            <input type="password" id="password" name="password" autocomplete="current-password">
                            <span class="field-error" role="alert"><?= h($fieldErrors['password'] ?? '') ?></span>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
                        <p class="muted">Pas encore de compte ? <a href="index.php?action=grv_register">Créer un compte</a></p>
                    </div>
                </form>
    </div>
</section>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
