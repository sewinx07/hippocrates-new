<?php
declare(strict_types=1);

/**
 * Vue d'inscription (Front Office).
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$errors  = $errors ?? [];
$old     = $old ?? [];
$success = $success ?? '';

ob_start();
?>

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

<section class="card auth-card" style="max-width:720px;">
    <h1>Créer votre compte</h1>
    <p class="muted">Quelques informations suffisent pour commencer votre journal.</p>
    <form method="post" action="index.php?action=mh_register_submit">
        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
        <div class="form-grid">
            <div class="form-row">
                <div class="field"><label for="username">Nom d'utilisateur</label><input type="text" id="username" name="username" autocomplete="username" maxlength="30" value="<?= h($old['username'] ?? '') ?>" required></div>
                <div class="field"><label for="email">Adresse e-mail</label><input type="email" id="email" name="email" autocomplete="email" value="<?= h($old['email'] ?? '') ?>" required></div>
            </div>
            <div class="form-row">
                <div class="field"><label for="password">Mot de passe</label><input type="password" id="password" name="password" autocomplete="new-password" required><span class="hint">8 caractères minimum, une majuscule, une minuscule et un chiffre.</span></div>
                <div class="field"><label for="confirm_password">Confirmer le mot de passe</label><input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required></div>
            </div>
            <div class="btn-row"><button type="submit" class="btn btn-primary">Créer mon compte</button><a class="btn btn-outline" href="index.php?action=mh_login">Annuler</a></div>
        </div>
    </form>
</section>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
