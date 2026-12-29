<?php
declare(strict_types=1);

$reminders = $reminders ?? [];
$appointments = $appointments ?? [];
$old = $old ?? [];
$editId = isset($_GET['edit']) ? Validator::id($_GET['edit']) : (int)($old['id'] ?? 0);
$editing = null;
foreach ($reminders as $r) { if ($r->getId() === $editId) { $editing = $r; } }

$rvValue = $old['rv_id'] ?? ($editing ? (string)$editing->getRvId() : (string)Validator::id($_GET['rv'] ?? null));
// Seuls les rendez-vous à venir non annulés sont proposés (plus celui déjà lié au rappel modifié).
$choices = array_values(array_filter($appointments, static fn($a): bool =>
    ($a->getStatus() !== 'cancelled' && strtotime($a->getStartDatetime()) > time()) || (string)$a->getId() === (string)$rvValue));
$titleValue = $old['title'] ?? ($editing ? $editing->getTitle() : '');
$descValue = $old['description'] ?? ($editing ? $editing->getDescription() : '');
$remindValue = $old['remind_at'] ?? ($editing ? GrvController::toLocalInput($editing->getRemindAt()) : date('Y-m-d\TH:i', strtotime('+30 minutes')));
$frequencyValue = $old['frequency'] ?? ($editing ? $editing->getFrequency() : 'Ponctuel');
$statusValue = $old['status'] ?? ($editing ? $editing->getStatus() : 'Active');
ob_start();
?>
<div class="page-title"><h1>Mes rappels</h1><p>Programmez un rappel avant chaque rendez-vous.</p></div>
<div class="cols">
    <section>
        <?php if ($reminders === []): ?><div class="empty">Vous n'avez pas encore de rappel.</div><?php endif; ?>
        <?php foreach ($reminders as $r): ?>
            <article class="item">
                <?= date_block($r->getRemindAt()) ?>
                <div class="item-body">
                    <h3><?= h($r->getTitle()) ?> <?= reminder_badge($r->getStatus()) ?> <span class="badge"><?= h($r->getFrequency()) ?></span></h3>
                    <?php if ($r->getDescription() !== ''): ?><div><?= h($r->getDescription()) ?></div><?php endif; ?>
                    <div class="meta"><?= icon('calendar', 16) ?><span>Rendez-vous du <?= h(GrvController::formatDateTime($r->getRvStart())) ?> — <?= h($r->getRvReason()) ?></span></div>
                    <div class="item-actions"><a class="btn btn-sm btn-outline" href="index.php?action=grv_reminders&amp;edit=<?= (int)$r->getId() ?>"><?= icon('edit', 15) ?> Modifier</a>
                        <form method="post" action="index.php?action=grv_reminder_delete" data-confirm="Supprimer ce rappel ?">
                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int)$r->getId() ?>">
                            <button type="submit" class="btn btn-sm btn-danger"><?= icon('trash', 14) ?> Supprimer</button>
                        </form></div>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
    <aside class="card">
        <div class="card-head"><h2><?= $editing ? 'Modifier le rappel' : 'Nouveau rappel' ?></h2><?php if ($editing): ?><a class="btn btn-sm btn-outline" href="index.php?action=grv_reminders">Fermer</a><?php endif; ?></div>
        <?php if ($choices === []): ?>
            <p class="muted">Vous devez d'abord avoir un rendez-vous à venir.</p>
            <a class="btn btn-primary btn-block" href="index.php?action=grv_doctors">Prendre rendez-vous</a>
        <?php else: ?>
        <form method="post" action="index.php?action=<?= $editing ? 'grv_reminder_update' : 'grv_reminder_create' ?>" class="form-grid" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$editing->getId() ?>"><?php endif; ?>
            <div class="field"><label for="rv_id">Rendez-vous lié</label>
                <select id="rv_id" name="rv_id"><option value="">— Choisir —</option>
                    <?php foreach ($choices as $a): ?><option value="<?= (int)$a->getId() ?>" <?= (string)$rvValue === (string)$a->getId() ? 'selected' : '' ?>><?= h(GrvController::formatDateTime($a->getStartDatetime())) ?> — <?= h($a->getReason()) ?></option><?php endforeach; ?>
                </select><?= fe('rv_id') ?></div>
            <div class="field"><label for="title">Titre</label><input type="text" id="title" name="title" value="<?= h($titleValue) ?>" placeholder="Ex : préparer mes analyses"><?= fe('title') ?></div>
            <div class="field"><label for="remind_at">Date et heure du rappel</label><input type="datetime-local" id="remind_at" name="remind_at" value="<?= h($remindValue) ?>"><?= fe('remind_at') ?><span class="hint">Avant l'heure du rendez-vous.</span></div>
            <div class="form-row">
                <div class="field"><label for="frequency">Fréquence</label><select id="frequency" name="frequency"><?php foreach (GrvController::frequencies() as $k => $label): ?><option value="<?= h($k) ?>" <?= $frequencyValue === $k ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select><?= fe('frequency') ?></div>
                <div class="field"><label for="status">Statut</label><select id="status" name="status"><?php foreach (GrvController::statuses() as $k => $label): ?><option value="<?= h($k) ?>" <?= $statusValue === $k ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select><?= fe('status') ?></div>
            </div>
            <div class="field"><label for="description">Description (facultatif)</label><textarea id="description" name="description"><?= h($descValue) ?></textarea><?= fe('description') ?></div>
            <button type="submit" class="btn btn-primary btn-block"><?= $editing ? 'Enregistrer' : 'Ajouter le rappel' ?></button>
        </form>
        <?php endif; ?>
    </aside>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
