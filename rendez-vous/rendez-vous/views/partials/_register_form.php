<?php
$regErrors = $_SESSION['reg_errors'] ?? [];
$regOld = $_SESSION['reg_old'] ?? [];
unset($_SESSION['reg_errors'], $_SESSION['reg_old']);
?>
<form id="regForm" method="post" action="index.php?action=<?= h($formAction) ?>" class="form-grid" novalidate>
    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
    <?php foreach (['full_name' => ['Nom complet', 'text'], 'username' => ['Nom d\'utilisateur', 'text'], 'email' => ['Email', 'text'], 'phone' => ['Téléphone (facultatif)', 'text'],
        'password' => ['Mot de passe (8 caractères min., majuscule, minuscule, chiffre, spécial)', 'password'], 'password_confirm' => ['Confirmer le mot de passe', 'password']] as $k => [$label, $type]): ?>
        <div class="field">
            <label for="<?= $k ?>"><?= h($label) ?></label>
            <input type="<?= $type ?>" id="<?= $k ?>" name="<?= $k ?>" value="<?= h($regOld[$k] ?? '') ?>" autocomplete="<?= $type === 'password' ? 'new-password' : 'off' ?>">
            <span class="field-error" role="alert"><?= h($regErrors[$k] ?? '') ?></span>
        </div>
    <?php endforeach; ?>
    <button type="submit" class="btn btn-primary btn-block"><?= h($submitLabel) ?></button>
</form>
