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
        <h2>Créer un compte</h2>
        <form method="post" action="index.php?action=mod6_register_submit" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <?php foreach (['full_name' => ['Nom complet', 'text', 'name'], 'username' => ['Nom d\'utilisateur', 'text', 'username'], 'email' => ['E-mail', 'email', 'email'],
                'password' => ['Mot de passe', 'password', 'new-password'], 'password_confirm' => ['Confirmer le mot de passe', 'password', 'new-password']] as $name => [$label, $type, $auto]): ?>
                <div class="field"><label for="<?= $name ?>"><?= h($label) ?></label><input type="<?= $type ?>" id="<?= $name ?>" name="<?= $name ?>" autocomplete="<?= $auto ?>" value="<?= h($old[$name] ?? '') ?>" required></div>
            <?php endforeach; ?>
            <span class="hint">8 caractères au moins, avec une majuscule, une minuscule et un chiffre.</span>
            <button type="submit" class="btn btn-primary btn-block">Créer mon compte</button>
            <p class="muted">Déjà inscrit ? <a href="index.php?action=mod6_login">Se connecter</a></p>
        </form>
    </div>
</section>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
