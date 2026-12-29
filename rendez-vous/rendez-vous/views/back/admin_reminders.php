<?php
declare(strict_types=1);
$reminders = $reminders ?? [];
$appointments = $appointments ?? [];
$old = $old ?? [];
$frequencies = GrvController::frequencies();
$statuses = GrvController::statuses();

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : (int)($old['id'] ?? 0);
$editing = null;
foreach ($reminders as $r) { if ($editId > 0 && $r->getId() === $editId) { $editing = $r; break; } }
$isEditing = $editing !== null || $editId > 0;
$formAction = $isEditing ? 'grv_admin_reminder_update' : 'grv_admin_reminder_create';

$rvValue = $old['rv_id'] ?? ($editing ? (string)$editing->getRvId() : '');
$titleValue = $old['title'] ?? ($editing ? $editing->getTitle() : '');
$descValue = $old['description'] ?? ($editing ? $editing->getDescription() : '');
$remindValue = $old['remind_at'] ?? ($editing ? GrvController::toLocalInput($editing->getRemindAt()) : date('Y-m-d\TH:i', strtotime('+30 minutes')));
$frequencyValue = $old['frequency'] ?? ($editing ? $editing->getFrequency() : 'Ponctuel');
$statusValue = $old['status'] ?? ($editing ? $editing->getStatus() : 'Active');

$q = Validator::query('q');
$fStatus = Validator::query('statut', 12);
if (!in_array($fStatus, ['Active', 'Désactivée'], true)) { $fStatus = ''; }
$totals = ['' => count($reminders), 'Active' => 0, 'Désactivée' => 0];
foreach ($reminders as $r) { if (isset($totals[$r->getStatus()])) { $totals[$r->getStatus()]++; } }
$filtered = [];
foreach ($reminders as $r) {
    if ($fStatus !== '' && $r->getStatus() !== $fStatus) { continue; }
    if ($q !== '') {
        $hay = mb_strtolower($r->getTitle() . ' ' . $r->getUserName() . ' ' . $r->getDescription());
        if (strpos($hay, mb_strtolower($q)) === false) continue;
    }
    $filtered[] = $r;
}

ob_start();
?>
<nav class="tabs" aria-label="Statut des rappels">
    <?php foreach (['' => 'Tous', 'Active' => 'Actifs', 'Désactivée' => 'Désactivés'] as $key => $label): ?>
        <a href="index.php?action=grv_admin_reminders<?= $key !== '' ? '&amp;statut=' . h(rawurlencode($key)) : '' ?>" aria-current="<?= $fStatus === $key ? 'true' : 'false' ?>"><?= $label ?> (<?= $totals[$key] ?>)</a>
    <?php endforeach; ?>
</nav>
<div class="cols-form" style="grid-template-columns:minmax(0,1fr) minmax(300px,380px);">
    <div class="card" style="order:2;">
        <div class="card-head">
            <h3><?= $isEditing ? 'Modifier un rappel' : 'Ajouter un rappel' ?></h3>
            <?php if ($isEditing): ?><a class="btn btn-sm btn-outline" href="index.php?action=grv_admin_reminders">Annuler</a><?php endif; ?>
        </div>
        <form method="post" action="index.php?action=<?= h($formAction) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <?php if ($isEditing): ?><input type="hidden" name="id" value="<?= h($editId) ?>"><?php endif; ?>
            <div class="form-grid">
                <div class="field">
                    <label for="rv_id">Rendez-vous lié</label>
                    <select id="rv_id" name="rv_id">
                        <option value="">-- Choisir un rendez-vous --</option>
                        <?php foreach ($appointments as $a): ?>
                            <option value="<?= h($a->getId()) ?>" <?= (string)$rvValue === (string)$a->getId() ? 'selected' : '' ?>>
                                <?= h($a->getUserName()) ?> - <?= h(GrvController::formatDateTime($a->getStartDatetime())) ?> (<?= h($a->getReason()) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= fe('rv_id') ?>
                </div>
                <div class="field">
                    <label for="title">Titre</label>
                    <input type="text" id="title" name="title" value="<?= h($titleValue) ?>">
                    <?= fe('title') ?>
                </div>
                <div class="field">
                    <label for="description">Description</label>
                    <textarea id="description" name="description"><?= h($descValue) ?></textarea>
                    <?= fe('description') ?>
                </div>
                <div class="field">
                    <label for="remind_at">Date et heure</label>
                    <input type="datetime-local" id="remind_at" name="remind_at" value="<?= h($remindValue) ?>">
                    <?= fe('remind_at') ?>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="frequency">Fréquence</label>
                        <select id="frequency" name="frequency">
                            <?php foreach ($frequencies as $k => $label): ?><option value="<?= h($k) ?>" <?= $frequencyValue === $k ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
                        </select>
                        <?= fe('frequency') ?>
                    </div>
                    <div class="field">
                        <label for="status">Statut</label>
                        <select id="status" name="status">
                            <?php foreach ($statuses as $k => $label): ?><option value="<?= h($k) ?>" <?= $statusValue === $k ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
                        </select>
                        <?= fe('status') ?>
                    </div>
                </div>
                <div class="btn-row"><button type="submit" class="btn btn-primary"><?= $isEditing ? 'Enregistrer' : 'Ajouter' ?></button></div>
            </div>
        </form>
    </div>
    <div style="order:1;">
        <form method="get" action="index.php" class="card filters" style="margin-bottom:18px;">
            <input type="hidden" name="action" value="grv_admin_reminders">
            <input type="hidden" name="statut" value="<?= h($fStatus) ?>">
            <div class="field"><label for="q">Rechercher</label><input type="search" id="q" name="q" value="<?= h($q) ?>" placeholder="Titre, patient…"></div>
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <a class="btn btn-outline" href="index.php?action=grv_admin_reminders">Réinitialiser</a>
        </form>
        <section class="card">
            <div class="card-head"><h2>Liste des rappels</h2><span class="badge"><?= count($filtered) ?></span></div>
            <div class="table-responsive"><table class="data-table">
                <thead><tr><th>Patient</th><th>Rappel</th><th>Date</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                <?php if ($filtered === []): ?><tr><td colspan="5" class="empty">Aucun rappel trouvé.</td></tr><?php endif; ?>
                <?php foreach ($filtered as $r): $active = $r->getStatus() === 'Active'; ?>
                    <tr>
                        <td><?= h($r->getUserName()) ?></td>
                        <td><strong><?= h($r->getTitle()) ?></strong><br><span class="muted"><?= h($r->getFrequency()) ?> · RDV <?= h(GrvController::formatDateTime($r->getRvStart())) ?></span></td>
                        <td><?= h(GrvController::formatDateTime($r->getRemindAt())) ?></td>
                        <td><?= reminder_badge($r->getStatus()) ?></td>
                        <td><div class="actions">
                            <form method="post" action="index.php?action=grv_admin_reminder_status">
                                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int)$r->getId() ?>">
                                <input type="hidden" name="status" value="<?= $active ? 'Désactivée' : 'Active' ?>">
                                <button type="submit" class="btn btn-sm <?= $active ? 'btn-warning' : 'btn-success' ?>"><?= $active ? 'Désactiver' : 'Activer' ?></button>
                            </form>
                            <a class="btn btn-sm btn-outline" href="index.php?action=grv_admin_reminders&amp;edit=<?= (int)$r->getId() ?>" title="Modifier" aria-label="Modifier"><?= icon('edit', 14) ?></a>
                            <form method="post" action="index.php?action=grv_admin_reminder_delete" data-confirm="Supprimer ce rappel ?">
                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int)$r->getId() ?>">
                            <button type="submit" class="btn btn-sm btn-danger" title="Supprimer" aria-label="Supprimer"><?= icon('trash', 14) ?></button>
                        </form>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </section>
    </div>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_back.php';
