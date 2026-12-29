<?php
declare(strict_types=1);
function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
ob_start();
?>
<?php if ($success !== ''): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
<?php if ($errors !== []): ?><div class="alert alert-danger"><ul class="error-list"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<section class="auth">
    <div class="auth-side">
        <h1>Activité sportive</h1>
        <p>Découvrez des sports, rejoignez des événements et suivez vos séances.</p>
        <ul><li>Catalogue de sports par niveau</li><li>Événements en Tunisie</li><li>Objectif de 150 minutes par semaine</li></ul>
    </div>
    <div class="auth-form">
        <h2>Connexion</h2>
        <form method="post" action="index.php?action=mod6_login_submit" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <div class="field"><label for="login">E-mail ou nom d'utilisateur</label><input type="text" id="login" name="login" autocomplete="username" value="<?= h($old['login'] ?? '') ?>" required></div>
            <div class="field"><label for="password">Mot de passe</label><input type="password" id="password" name="password" autocomplete="current-password" required></div>
            <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
            <p class="muted">Pas encore de compte ? <a href="index.php?action=mod6_register">Créer un compte</a></p>
        </form>
    </div>
</section>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
