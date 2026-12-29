<?php
declare(strict_types=1);

/** BACK OFFICE ADMIN : vue d'ensemble des consultations. Le texte des prescriptions reste privé. */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$aVenir   = count(array_filter($consultations, static fn (ConsultationModel $c): bool => $c->isUpcoming()));
$patients = count(array_unique(array_map(static fn (ConsultationModel $c): ?int => $c->getPatientUserid(), $consultations)));
$pageActions = '<a class="btn btn-outline" href="index.php?action=mod1_admin_consultations_export">' . Hippo::icone('download') . ' Exporter en CSV</a>';
ob_start();
?>
<?php if ($success !== ''): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
<div class="stats">
    <div class="stat-card petrol"><div class="stat-label">Consultations</div><div class="stat-value"><?= count($consultations) ?></div><span class="stat-icon"><?= Hippo::icone('calendar') ?></span></div>
    <div class="stat-card"><div class="stat-label">À venir</div><div class="stat-value"><?= $aVenir ?></div><span class="stat-icon"><?= Hippo::icone('clock') ?></span></div>
    <div class="stat-card anthracite"><div class="stat-label">Patients suivis</div><div class="stat-value"><?= $patients ?></div><span class="stat-icon"><?= Hippo::icone('users') ?></span></div>
</div>
<div class="card">
    <div class="card-header"><h2>Toutes les consultations</h2></div>
    <p class="muted">Le contenu des prescriptions est réservé au patient et à son médecin.</p>
    <div class="table-responsive"><table class="data-table">
        <thead><tr><th>Date</th><th>Patient</th><th>Médecin</th><th>Statut</th><th>Prescription</th></tr></thead>
        <tbody>
        <?php if ($consultations === []): ?><tr><td colspan="5" class="text-center muted">Aucune consultation.</td></tr><?php endif; ?>
        <?php foreach ($consultations as $c): ?>
            <tr><td class="nowrap"><?= h($c->getFormattedDate()) ?></td><td><?= h($c->getPatientUsername()) ?></td><td><?= h($c->getDoctorUsername()) ?></td>
                <td><span class="badge <?= $c->isUpcoming() ? 'warning' : 'success' ?>"><?= $c->isUpcoming() ? 'À venir' : 'Passée' ?></span></td>
                <td><?= $c->hasPrescription() ? 'Rédigée' : 'Non rédigée' ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_back.php';
