<?php
declare(strict_types=1);

/** Connexion et inscription. */
if (!function_exists('h')) {
    function h(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$viewMode      = $viewMode ?? 'login';
$errors        = $errors ?? [];
$old           = $old ?? [];
$success       = $success ?? '';

ob_start();
?>
<script src="assets/js/validators.js"></script>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= h($success) ?></div>
<?php endif; ?>
<?php if ($errors !== []): ?>
    <div class="alert alert-danger">
        <strong>Veuillez corriger les erreurs suivantes :</strong>
        <ul class="error-list">
            <?php foreach ($errors as $error): ?>
                <li><?= h($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($viewMode === 'login'): ?>
    <section class="auth">
        <div class="auth-side">
            <h1>Bienvenue sur Hippocrates</h1>
            <p>Un seul compte pour votre dossier santé et tous les services du site.</p>
            <ul><li>Compte et mot de passe personnels</li><li>Une seule connexion</li><li>Accès à tous les modules installés</li></ul>
        </div>
        <div class="auth-form">
                    <h2>Connexion</h2>
                    <form id="loginForm" method="post" action="index.php?action=mod1_login" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                        <div class="form-grid">
                            <div class="field">
                                <label for="login">E-mail ou nom d'utilisateur</label>
                                <input type="text" id="login" name="login" autocomplete="username" value="<?= h($old['login'] ?? '') ?>" required>
                                <span class="field-error" data-error-for="login"></span>
                            </div>
                            <div class="field">
                                <label for="password">Mot de passe</label>
                                <input type="password" id="password" name="password" autocomplete="current-password" required>
                                <span class="field-error" data-error-for="password"></span>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
                        </div>
                    </form>
                    <div class="divider"></div>
                    <p class="text-center">Pas encore de compte ? <a href="index.php?action=mod1_register">Créer un compte</a></p>
                    <p class="muted text-center" style="font-size:.82rem;">
                        Démo : <code>user@hippocrates.com</code> / <code>Hippocrates2026!</code><br>
                        Pro : <code>pro@hippocrates.com</code> · Admin : <code>admin@hippocrates.com</code>
                    </p>
        </div>
    </section>
    <script src="assets/js/auth.js"></script>

<?php elseif ($viewMode === 'register'): ?>
    <section>
        <div class="card auth-card" style="max-width:720px;">
            <h1>Créer votre compte Hippocrates</h1>
            <p class="muted">Quelques informations suffisent pour commencer votre suivi.</p>
            <form id="registerForm" method="post" action="index.php?action=mod1_register" novalidate>
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                <div class="form-grid">
                    <div class="form-row">
                        <div class="field">
                            <label for="username">Nom d'utilisateur</label>
                            <input type="text" id="username" name="username" value="<?= h($old['username'] ?? '') ?>" required>
                            <span class="field-error" data-error-for="username"></span>
                        </div>
                        <div class="field">
                            <label for="email">Adresse e-mail</label>
                            <input type="email" id="email" name="email" value="<?= h($old['email'] ?? '') ?>" required>
                            <span class="field-error" data-error-for="email"></span>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="field">
                            <label for="password">Mot de passe</label>
                            <input type="password" id="password" name="password" required>
                            <span class="hint">8 caractères minimum, une majuscule, une minuscule et un chiffre.</span>
                            <span class="field-error" data-error-for="password"></span>
                        </div>
                        <div class="field">
                            <label for="confirm_password">Confirmer le mot de passe</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                            <span class="field-error" data-error-for="confirm_password"></span>
                        </div>
                    </div>
                    <div class="btn-row">
                        <button type="submit" class="btn btn-primary">Créer mon compte</button>
                        <a class="btn btn-outline" href="index.php?action=mod1_login">Annuler</a>
                    </div>
                </div>
            </form>
        </div>
    </section>
    <script src="assets/js/auth.js"></script>

<?php endif; ?>


<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
