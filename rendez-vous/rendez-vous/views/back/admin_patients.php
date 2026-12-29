<?php
declare(strict_types=1);
$users = $users ?? [];
$q = Validator::query('q');
$filtered = [];
foreach ($users as $u) {
    if ($u->getRole() !== 'user') continue;
    if ($q !== '') {
        $hay = mb_strtolower($u->getDisplayName() . ' ' . $u->getUsername() . ' ' . $u->getEmail());
        if (strpos($hay, mb_strtolower($q)) === false) continue;
    }
    $filtered[] = $u;
}

$viewId = Validator::id($_GET['view'] ?? null);
$patient = null;
foreach ($users as $u) { if ($u->getId() === $viewId && $u->getRole() === 'user') { $patient = $u; } }
ob_start();
?>
<?php if ($patient !== null): $visits = GrvController::myAppointments($patient->getId()); ?>
<section class="card">
    <div class="card-head"><h2>Fiche patient</h2><a class="btn btn-sm btn-outline" href="index.php?action=grv_admin_patients">Fermer</a></div>
    <div class="cols-even">
        <dl class="details">
            <dt>Nom</dt><dd><?= h($patient->getDisplayName()) ?></dd>
            <dt>Nom d'utilisateur</dt><dd><?= h($patient->getUsername()) ?></dd>
            <dt>Email</dt><dd><?= h($patient->getEmail()) ?></dd>
            <dt>Téléphone</dt><dd><?= h($patient->getPhone() ?: '—') ?></dd>
            <dt>Inscrit le</dt><dd><?= h($patient->getCreatedAt() ? GrvController::formatDate($patient->getCreatedAt()) : '—') ?></dd>
        </dl>
        <dl class="details">
            <dt>Rendez-vous</dt><dd><a href="index.php?action=grv_admin&amp;patient=<?= (int)$patient->getId() ?>"><?= count($visits) ?> (voir la liste)</a></dd>
            <dt>Rappels</dt><dd><?= (int)GrvController::countRemindersForUser($patient->getId()) ?></dd>
            <dt>Dernier rendez-vous créé</dt><dd><?= $visits !== [] ? h(GrvController::formatDateTime($visits[0]->getStartDatetime()) . ' — ' . $visits[0]->getDoctorName()) : '—' ?></dd>
        </dl>
    </div>
</section>
<?php endif; ?>
<div class="card">
    <div class="card-head">
        <h3>Patients</h3>
        <form method="get" action="index.php" class="btn-row">
            <input type="hidden" name="action" value="grv_admin_patients">
            <input type="text" name="q" value="<?= h($q) ?>" placeholder="Rechercher un patient…" style="max-width:260px;">
            <button type="submit" class="btn btn-primary btn-sm">Rechercher</button>
            <a class="btn btn-outline btn-sm" href="index.php?action=grv_admin_patients">Réinitialiser</a>
        </form>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead><tr><th>Nom</th><th>Nom d'utilisateur</th><th>Email</th><th>Téléphone</th><th>Statut</th><th>Action</th></tr></thead>
            <tbody>
            <?php if ($filtered === []): ?>
                <tr><td colspan="6" class="empty">Aucun patient trouvé.</td></tr>
            <?php else: foreach ($filtered as $u): ?>
                <tr>
                    <td><?= h($u->getDisplayName()) ?></td>
                    <td><?= h($u->getUsername()) ?></td>
                    <td><?= h($u->getEmail()) ?></td>
                    <td><?= h($u->getPhone() !== '' ? $u->getPhone() : '-') ?></td>
                    <td><span class="badge <?= $u->getStatus() === 'active' ? 'success' : 'danger' ?>"><?= $u->getStatus() === 'active' ? 'Actif' : 'Bloqué' ?></span></td>
                    <td>
                        <div class="actions"><a class="btn btn-sm btn-outline" href="index.php?action=grv_admin_patients&amp;view=<?= (int)$u->getId() ?>"><?= icon('eye', 14) ?> Consulter</a>
                        <form class="inline-form" method="post" action="index.php?action=grv_admin_patient_status">
                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= h($u->getId()) ?>">
                            <?php if ($u->getStatus() === 'active'): ?>
                                <input type="hidden" name="status" value="blocked">
                                <button type="submit" class="btn btn-sm btn-warning">Bloquer</button>
                            <?php else: ?>
                                <input type="hidden" name="status" value="active">
                                <button type="submit" class="btn btn-sm btn-primary">Activer</button>
                            <?php endif; ?>
                        </form></div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_back.php';
