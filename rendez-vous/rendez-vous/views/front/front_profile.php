<?php
declare(strict_types=1);
$user = $user ?? null;
$old = $old ?? [];
$fullName = $old['full_name'] ?? ($user ? $user->getFullName() : '');
$email = $old['email'] ?? ($user ? $user->getEmail() : '');
$phone = $old['phone'] ?? ($user ? $user->getPhone() : '');
$name = $user ? $user->getDisplayName() : '';
ob_start();
?>
<div class="page-title"><h1>Mon profil</h1><p>Consultez et mettez à jour vos informations personnelles.</p></div>
<div class="cols">
    <form method="post" action="index.php?action=grv_profile_update" class="card form-grid" novalidate>
        <h2>Informations personnelles</h2>
        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
        <div class="field"><label for="full_name">Nom complet</label><input type="text" id="full_name" name="full_name" value="<?= h($fullName) ?>"><?= fe('full_name') ?></div>
        <div class="form-row">
            <div class="field"><label for="email">Email</label><input type="text" id="email" name="email" value="<?= h($email) ?>"><?= fe('email') ?></div>
            <div class="field"><label for="phone">Téléphone</label><input type="text" id="phone" name="phone" value="<?= h($phone) ?>" placeholder="+216 71 000 000"><?= fe('phone') ?></div>
        </div>
        <div class="btn-row"><button type="submit" class="btn btn-primary">Enregistrer</button></div>
    </form>
    <aside class="card">
        <div class="doc-avatar" style="width:72px;height:72px;font-size:1.4rem;margin-bottom:14px;"><?= h(initials($name)) ?></div>
        <ul class="info-list">
            <li><?= icon('user') ?><span><?= h($user ? $user->getUsername() : '') ?></span></li>
            <li><?= icon('shield') ?><span>Compte <?= h($user && $user->getStatus() === 'active' ? 'actif' : 'bloqué') ?></span></li>
            <li><?= icon('calendar') ?><span>Membre depuis le <?= h($user && $user->getCreatedAt() ? GrvController::formatDate($user->getCreatedAt()) : '—') ?></span></li>
        </ul>
    </aside>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
