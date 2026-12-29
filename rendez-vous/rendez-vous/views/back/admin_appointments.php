<?php
declare(strict_types=1);
$appointments = $appointments ?? [];
$users = $users ?? [];
$doctors = $doctors ?? [];
$old = $old ?? [];

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : (int)($old['id'] ?? 0);
$viewId = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$editing = null; $viewing = null;
foreach ($appointments as $a) {
    if ($editId > 0 && $a->getId() === $editId) $editing = $a;
    if ($viewId > 0 && $a->getId() === $viewId) $viewing = $a;
}
$isEditing = $editing !== null || $editId > 0;
$isCreating = !$isEditing && (isset($_GET['nouveau']) || $old !== []);
$formAction = $isEditing ? 'grv_admin_update' : 'grv_admin_create';

$userValue = $old['user_id'] ?? ($editing ? (string)$editing->getUserId() : '');
$doctorValue = $old['doctor_id'] ?? ($editing ? (string)$editing->getDoctorId() : '');
$filtreValue = $old['filtre'] ?? ($editing ? $editing->getFiltre() : '');
$platsValue = $old['plats'] ?? ($editing ? ($editing->getPlats() ?? '') : '');
$reasonValue = $old['reason'] ?? ($editing ? $editing->getReason() : '');
$notesValue = $old['notes'] ?? ($editing ? ($editing->getNotes() ?? '') : '');
$locationValue = $old['location'] ?? ($editing ? $editing->getLocation() : '');
$statusValue = $old['status'] ?? ($editing ? $editing->getStatus() : 'pending');
$startValue = $old['start_datetime'] ?? ($editing ? GrvController::toLocalInput($editing->getStartDatetime()) : date('Y-m-d\TH:i', strtotime('+1 hour')));

// Filters
$fq = Validator::query('q');
$fDate = Validator::queryDate('date');
$fDoctor = isset($_GET['doctor']) ? (int)$_GET['doctor'] : 0;
$fPatient = isset($_GET['patient']) ? (int)$_GET['patient'] : 0;
$fStatus = isset($_GET['status']) ? trim((string)$_GET['status']) : '';
$filtered = [];
foreach ($appointments as $a) {
    if ($fq !== '') {
        $hay = mb_strtolower($a->getUserName() . ' ' . $a->getDoctorName() . ' ' . $a->getReason() . ' ' . $a->getLocation());
        if (strpos($hay, mb_strtolower($fq)) === false) continue;
    }
    if ($fDate !== '' && substr($a->getStartDatetime(), 0, 10) !== $fDate) continue;
    if ($fDoctor > 0 && (int)$a->getDoctorId() !== $fDoctor) continue;
    if ($fPatient > 0 && $a->getUserId() !== $fPatient) continue;
    if ($fStatus !== '' && $a->getStatus() !== $fStatus) continue;
    $filtered[] = $a;
}

$pageActions = '<a class="btn btn-primary" href="index.php?action=grv_admin&amp;nouveau=1">' . icon('plus') . ' Ajouter un rendez-vous</a>'
    . '<a class="btn btn-outline" href="index.php?action=grv_admin_export">' . icon('download') . ' Exporter en CSV</a>';
ob_start();
?>
<?php if ($viewing !== null): ?>
<section class="card">
    <div class="card-head"><h2>Rendez-vous n° <?= (int)$viewing->getId() ?></h2><a class="btn btn-sm btn-outline" href="index.php?action=grv_admin">Fermer</a></div>
    <dl class="details">
        <dt>Patient</dt><dd><a href="index.php?action=grv_admin_patients&amp;view=<?= (int)$viewing->getUserId() ?>"><?= h($viewing->getUserName()) ?></a></dd>
        <dt>Médecin</dt><dd><?= h($viewing->getDoctorName() ?: '—') ?> <?= h($viewing->getDoctorSpecialty()) ?></dd>
        <dt>Date</dt><dd><?= h(GrvController::formatDateTime($viewing->getStartDatetime())) ?></dd>
        <dt>Statut</dt><dd><?= status_badge($viewing->getStatus()) ?></dd>
        <dt>Type</dt><dd><?= h($viewing->getFiltre()) ?></dd>
        <dt>Motif</dt><dd><?= h($viewing->getReason()) ?></dd>
        <dt>Lieu</dt><dd><?= h($viewing->getLocation()) ?></dd>
        <dt>Plats</dt><dd><?= h($viewing->getPlats() ?: '—') ?></dd>
        <dt>Notes</dt><dd><?= h($viewing->getNotes() ?: '—') ?></dd>
        <dt>Rappels liés</dt><dd><?= (int)$viewing->getReminderCount() ?></dd>
    </dl>
</section>
<?php endif; ?>

<?php if ($isEditing || $isCreating): ?>
<div class="card">
    <div class="card-head">
        <h3><?= $isEditing ? 'Modifier un rendez-vous' : 'Ajouter un rendez-vous' ?></h3>
        <a class="btn btn-sm btn-outline" href="index.php?action=grv_admin">Annuler</a>
    </div>
    <form method="post" action="index.php?action=<?= h($formAction) ?>" novalidate>
        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
        <?php if ($isEditing): ?><input type="hidden" name="id" value="<?= h($editId) ?>"><?php endif; ?>
        <div class="form-grid">
            <div class="form-row">
                <div class="field">
                    <label for="user_id">Patient</label>
                    <select id="user_id" name="user_id">
                        <option value="">-- Choisir un patient --</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= h($u->getId()) ?>" <?= (string)$userValue === (string)$u->getId() ? 'selected' : '' ?>><?= h($u->getDisplayName()) ?> (<?= h($u->getEmail()) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <?= fe('user_id') ?>
                </div>
                <div class="field">
                    <label for="doctor_id">Médecin</label>
                    <select id="doctor_id" name="doctor_id">
                        <option value="">-- Choisir un médecin --</option>
                        <?php foreach ($doctors as $d): ?>
                            <option value="<?= h($d->getId()) ?>" <?= (string)$doctorValue === (string)$d->getId() ? 'selected' : '' ?>><?= h($d->getName()) ?> (<?= h($d->getSpecialty()) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <?= fe('doctor_id') ?>
                </div>
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="filtre">Type</label>
                    <input type="text" id="filtre" name="filtre" value="<?= h($filtreValue) ?>">
                    <?= fe('filtre') ?>
                </div>
                <div class="field">
                    <label for="start_datetime">Date et heure</label>
                    <input type="datetime-local" id="start_datetime" name="start_datetime" value="<?= h($startValue) ?>">
                    <?= fe('start_datetime') ?>
                </div>
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="reason">Motif</label>
                    <input type="text" id="reason" name="reason" value="<?= h($reasonValue) ?>">
                    <?= fe('reason') ?>
                </div>
                <div class="field">
                    <label for="plats">Plats / préférence alimentaire (optionnel)</label>
                    <input type="text" id="plats" name="plats" value="<?= h($platsValue) ?>">
                    <?= fe('plats') ?>
                </div>
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="location">Lieu</label>
                    <input type="text" id="location" name="location" value="<?= h($locationValue) ?>">
                    <?= fe('location') ?>
                </div>
                <div class="field">
                    <label for="notes">Notes</label>
                    <input type="text" id="notes" name="notes" value="<?= h($notesValue) ?>">
                    <?= fe('notes') ?>
                </div>
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="status">Statut</label>
                    <select id="status" name="status">
                        <?php foreach (GrvController::APPOINTMENT_STATUSES as $k => $label): ?>
                            <option value="<?= h($k) ?>" <?= $statusValue === $k ? 'selected' : '' ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= fe('status') ?>
                </div>
            </div>
            <div class="btn-row">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </div>
    </form>
</div>
<?php endif; ?>

<form method="get" action="index.php" class="card filters">
    <input type="hidden" name="action" value="grv_admin">
    <div class="field"><label for="q">Recherche</label><input type="search" id="q" name="q" value="<?= h($fq) ?>" placeholder="Patient, médecin, motif…"></div>
    <div class="field"><label for="doctor">Médecin</label><select id="doctor" name="doctor"><option value="0">Tous</option><?php foreach ($doctors as $d): ?><option value="<?= (int)$d->getId() ?>" <?= $fDoctor === (int)$d->getId() ? 'selected' : '' ?>><?= h($d->getName()) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="patient">Patient</label><select id="patient" name="patient"><option value="0">Tous</option><?php foreach ($users as $u): ?><option value="<?= (int)$u->getId() ?>" <?= $fPatient === (int)$u->getId() ? 'selected' : '' ?>><?= h($u->getDisplayName()) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="date">Date</label><input type="date" id="date" name="date" value="<?= h($fDate) ?>"></div>
    <div class="field"><label for="status_filter">Statut</label><select id="status_filter" name="status"><option value="">Tous</option><?php foreach (GrvController::APPOINTMENT_STATUSES as $k => $label): ?><option value="<?= h($k) ?>" <?= $fStatus === $k ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select></div>
    <button type="submit" class="btn btn-primary">Filtrer</button>
    <a class="btn btn-outline" href="index.php?action=grv_admin">Réinitialiser</a>
</form>

<section class="card">
    <div class="card-head"><h2>Tous les rendez-vous</h2><span class="badge"><?= count($filtered) ?> / <?= count($appointments) ?></span></div>
    <div class="table-responsive"><table class="data-table">
        <thead><tr><th>Patient</th><th>Médecin</th><th>Date</th><th>Statut</th><th></th></tr></thead>
        <tbody>
        <?php if ($filtered === []): ?><tr><td colspan="5" class="empty">Aucun rendez-vous trouvé.</td></tr><?php endif; ?>
        <?php foreach ($filtered as $a): ?>
            <tr>
                <td><strong><?= h($a->getUserName()) ?></strong></td>
                <td><?= h($a->getDoctorName() ?: '—') ?><br><span class="muted"><?= h($a->getDoctorSpecialty()) ?></span></td>
                <td class="nowrap"><?= h(GrvController::formatDateTime($a->getStartDatetime())) ?></td>
                <td>
                    <form class="status-form" method="post" action="index.php?action=grv_admin_status">
                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= (int)$a->getId() ?>">
                        <select name="status" aria-label="Statut"><?php foreach (GrvController::APPOINTMENT_STATUSES as $k => $label): ?><option value="<?= h($k) ?>" <?= $a->getStatus() === $k ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select>
                        <button type="submit" class="btn btn-sm btn-outline">OK</button>
                    </form>
                </td>
                <td><div class="actions">
                    <a class="btn btn-sm btn-outline" href="index.php?action=grv_admin&amp;view=<?= (int)$a->getId() ?>" title="Détails" aria-label="Détails"><?= icon('eye', 14) ?></a>
                    <a class="btn btn-sm btn-outline" href="index.php?action=grv_admin&amp;edit=<?= (int)$a->getId() ?>" title="Modifier" aria-label="Modifier"><?= icon('edit', 14) ?></a>
                    <form method="post" action="index.php?action=grv_admin_delete" data-confirm="<?= h('Supprimer ce rendez-vous de ' . $a->getUserName() . ' ? Rappels liés supprimés aussi : ' . $a->getReminderCount() . '.') ?>">
                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= (int)$a->getId() ?>">
                        <button type="submit" class="btn btn-sm btn-danger" title="Supprimer" aria-label="Supprimer"><?= icon('trash', 14) ?></button>
                    </form>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_back.php';
