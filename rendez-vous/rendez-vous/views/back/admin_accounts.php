<?php
declare(strict_types=1);
ob_start();
?>
<div class="cols-form"><div class="card" style="order:2;"><div class="card-head"><h2>Ajouter un administrateur</h2></div>
    <?php $formAction = 'grv_admin_account_create'; $submitLabel = 'Créer l\'administrateur'; require dirname(__DIR__) . '/partials/_register_form.php'; ?>
</div>
<div class="card"><div class="card-head"><h2>Comptes administrateurs</h2></div><div class="table-responsive"><table class="data-table">
    <thead><tr><th>ID</th><th>Nom</th><th>Nom d'utilisateur</th><th>Email</th><th>Statut</th></tr></thead>
    <tbody><?php foreach ($admins as $a): ?><tr><?php foreach (['id', 'full_name', 'username', 'email', 'status'] as $k): ?><td><?= h($a[$k]) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
</table></div></div></div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_back.php';
