<?php
declare(strict_types=1);
$user = $user ?? null;
$old = $old ?? [];
$fullName = $old['full_name'] ?? ($user ? $user->getFullName() : '');
$email = $old['email'] ?? ($user ? $user->getEmail() : '');
$phone = $old['phone'] ?? ($user ? $user->getPhone() : '');
ob_start();
?>
<div class="cols-even">
    <form method="post" action="index.php?action=grv_profile_update" class="card form-grid" novalidate>
        <div class="card-head" style="margin-bottom:0;"><h2>Mon compte administrateur</h2></div>
        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
        <div class="field"><label for="full_name">Nom complet</label><input type="text" id="full_name" name="full_name" value="<?= h($fullName) ?>"><?= fe('full_name') ?></div>
        <div class="field"><label for="email">Email</label><input type="text" id="email" name="email" value="<?= h($email) ?>"><?= fe('email') ?></div>
        <div class="field"><label for="phone">Téléphone</label><input type="text" id="phone" name="phone" value="<?= h($phone) ?>"><?= fe('phone') ?></div>
        <div class="btn-row"><button type="submit" class="btn btn-primary">Enregistrer</button></div>
    </form>
    <section class="card">
        <div class="card-head"><h2>Application</h2></div>
        <dl class="details">
            <dt>Nom</dt><dd>Hippocrates</dd>
            <dt>Module</dt><dd>G.RV — rendez-vous et rappels</dd>
            <dt>Base de données</dt><dd><?= h(Hippo::configBase()['name']) ?></dd>
            <dt>Carte</dt><dd>Tunisie (Leaflet, OpenStreetMap)</dd>
            <dt>Identifiant admin</dt><dd><?= h($user ? $user->getUsername() : '') ?></dd>
        </dl>
    </section>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_back.php';
