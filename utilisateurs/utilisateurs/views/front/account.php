<?php
declare(strict_types=1);

/** Mon compte : coordonnées et mot de passe (tous les rôles). */
if (!function_exists('h')) {
    function h(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
ob_start();
?>
<?php if ($success !== ''): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
<?php if ($errors !== []): ?>
    <div class="alert alert-danger"><strong>Veuillez corriger les erreurs suivantes :</strong>
        <ul class="error-list"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>
<?php if ($currentRole === 'user'): ?><div class="page-title"><h1>Mon compte</h1><p>Vos coordonnées et votre mot de passe.</p></div><?php endif; ?>
<div class="grid grid-2">
    <form class="card" method="post" action="index.php?action=mod1_account_save" novalidate>
        <h2>Mes coordonnées</h2>
        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
        <div class="form-grid">
            <div class="field"><label>Nom d'utilisateur</label><input type="text" value="<?= h($user->getUsername()) ?>" disabled></div>
            <div class="field"><label for="full_name">Nom complet</label><input type="text" id="full_name" name="full_name" autocomplete="name" value="<?= h($old['full_name'] ?? $user->getFullName()) ?>"></div>
            <div class="field"><label for="email">Adresse e-mail</label><input type="email" id="email" name="email" autocomplete="email" value="<?= h($old['email'] ?? $user->getEmail()) ?>"></div>
            <div class="field"><label for="phone">Téléphone</label><input type="tel" id="phone" name="phone" autocomplete="tel" placeholder="20123456 ou +21620123456" value="<?= h($old['phone'] ?? $user->getPhone()) ?>"></div>
            <div><button type="submit" class="btn btn-primary">Enregistrer</button></div>
        </div>
    </form>
    <form class="card" method="post" action="index.php?action=mod1_password_save" novalidate>
        <h2>Changer de mot de passe</h2>
        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
        <div class="form-grid">
            <div class="field"><label for="current_password">Mot de passe actuel</label><input type="password" id="current_password" name="current_password" autocomplete="current-password"></div>
            <div class="field"><label for="new_password">Nouveau mot de passe</label><input type="password" id="new_password" name="new_password" autocomplete="new-password"><span class="hint">8 caractères minimum, une majuscule, une minuscule et un chiffre.</span></div>
            <div class="field"><label for="confirm_password">Confirmer le nouveau mot de passe</label><input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password"></div>
            <div><button type="submit" class="btn btn-primary">Changer le mot de passe</button></div>
        </div>
    </form>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/' . ($currentRole === 'user' ? 'layout_front.php' : 'layout_back.php');
