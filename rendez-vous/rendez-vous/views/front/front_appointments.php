<?php
declare(strict_types=1);

$appointments = $appointments ?? [];
$old = $old ?? [];
$editId = isset($_GET['edit']) ? Validator::id($_GET['edit']) : (int)($old['id'] ?? 0);
$viewId = Validator::id($_GET['view'] ?? null);

$groups = ['upcoming' => [], 'past' => [], 'cancelled' => []];
$editing = null;
$viewTab = null;
foreach ($appointments as $a) {
    $key = $a->getStatus() === 'cancelled' ? 'cancelled'
        : ($a->getStatus() !== 'completed' && strtotime($a->getStartDatetime()) >= time() ? 'upcoming' : 'past');
    $groups[$key][] = $a;
    if ($a->getId() === $editId && GrvController::isEditableByPatient($a)) { $editing = $a; }
    if ($a->getId() === $viewId) { $viewTab = $key; }
}
$groups['upcoming'] = array_reverse($groups['upcoming']); // le plus proche d'abord
$tab = Validator::query('tab', 12);
if (!isset($groups[$tab])) { $tab = $viewTab ?? 'upcoming'; }

if ($editing !== null) {
    $v = [
        'doctor_id' => $old['doctor_id'] ?? (string)$editing->getDoctorId(),
        'start'     => $old['start_datetime'] ?? GrvController::toLocalInput($editing->getStartDatetime()),
        'filtre'    => $old['filtre'] ?? $editing->getFiltre(),
        'reason'    => $old['reason'] ?? $editing->getReason(),
        'location'  => $old['location'] ?? $editing->getLocation(),
        'plats'     => $old['plats'] ?? ($editing->getPlats() ?? ''),
        'notes'     => $old['notes'] ?? ($editing->getNotes() ?? ''),
    ];
    $directory = GrvController::doctorDirectory();
}
$labels = ['upcoming' => 'À venir', 'past' => 'Passés', 'cancelled' => 'Annulés'];
ob_start();
?>
<div class="section-head">
    <div class="page-title" style="margin:0;"><h1>Mes rendez-vous</h1><p>Consultez, modifiez, annulez ou supprimez vos rendez-vous.</p></div>
    <a class="btn btn-primary" href="index.php?action=grv_doctors"><?= icon('plus') ?> Nouveau rendez-vous</a>
</div>

<?php if ($editing !== null): ?>
<form method="post" action="index.php?action=grv_update" class="card form-grid" novalidate>
    <div class="card-head" style="margin:0;"><h2>Modifier le rendez-vous</h2><a class="btn btn-sm btn-outline" href="index.php?action=grv_front">Fermer</a></div>
    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
    <input type="hidden" name="id" value="<?= (int)$editing->getId() ?>">
    <?php require __DIR__ . '/_appointment_fields.php'; ?>
    <div class="btn-row"><button type="submit" class="btn btn-primary">Enregistrer les modifications</button></div>
</form>
<?php endif; ?>

<nav class="tabs" aria-label="Période">
    <?php foreach ($labels as $key => $label): ?>
        <a href="index.php?action=grv_front&amp;tab=<?= $key ?>" aria-current="<?= $tab === $key ? 'true' : 'false' ?>"><?= $label ?> (<?= count($groups[$key]) ?>)</a>
    <?php endforeach; ?>
</nav>

<?php if ($groups[$tab] === []): ?>
    <div class="empty"><p>Aucun rendez-vous dans cette rubrique.</p><a class="btn btn-outline" href="index.php?action=grv_doctors">Trouver un médecin</a></div>
<?php endif; ?>
<?php foreach ($groups[$tab] as $a): $open = $a->getId() === $viewId; ?>
    <article class="item">
        <?= date_block($a->getStartDatetime()) ?>
        <div class="item-body">
            <h3><?= h($a->getDoctorName() !== '' ? $a->getDoctorName() : 'Médecin non renseigné') ?> <?= status_badge($a->getStatus()) ?></h3>
            <div class="muted"><?= h($a->getDoctorSpecialty()) ?></div>
            <div class="meta"><?= icon('pin', 16) ?><span><?= h($a->getLocation()) ?></span></div>
            <?php if ($open): ?>
                <dl class="details">
                    <dt>Date</dt><dd><?= h(ucfirst(fr_long_date($a->getStartDatetime()))) ?> à <?= h(GrvController::formatTime($a->getStartDatetime())) ?></dd>
                    <dt>Type</dt><dd><?= h($a->getFiltre()) ?></dd>
                    <dt>Motif</dt><dd><?= h($a->getReason()) ?></dd>
                    <dt>Préférence alimentaire</dt><dd><?= h($a->getPlats() ?: '—') ?></dd>
                    <dt>Notes</dt><dd><?= h($a->getNotes() ?: '—') ?></dd>
                    <dt>Rappels</dt><dd><?= (int)$a->getReminderCount() ?></dd>
                </dl>
            <?php endif; ?>
            <div class="item-actions">
                <a class="btn btn-sm btn-outline" href="index.php?action=grv_front&amp;tab=<?= $tab ?><?= $open ? '' : '&amp;view=' . (int)$a->getId() ?>"><?= icon('eye', 15) ?> <?= $open ? 'Masquer' : 'Détails' ?></a>
                <?php if (GrvController::isEditableByPatient($a)): ?>
                    <a class="btn btn-sm btn-outline" href="index.php?action=grv_front&amp;edit=<?= (int)$a->getId() ?>"><?= icon('edit', 15) ?> Modifier</a>
                <?php endif; ?>
                <?php if ($tab === 'upcoming'): ?>
                    <a class="btn btn-sm btn-outline" href="index.php?action=grv_reminders&amp;rv=<?= (int)$a->getId() ?>"><?= icon('bell', 15) ?> Ajouter un rappel</a>
                <?php endif; ?>
                <?php if ($tab === 'upcoming'): ?><a class="btn btn-sm btn-outline" href="index.php?action=grv_ics&amp;id=<?= (int)$a->getId() ?>"><?= icon('calendar', 15) ?> Ajouter à mon agenda</a><?php endif; ?>
                <?php if (GrvController::isCancellableByPatient($a)): ?>
                    <form method="post" action="index.php?action=grv_cancel_appointment" data-confirm="Annuler ce rendez-vous ?">
                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= (int)$a->getId() ?>">
                        <button type="submit" class="btn btn-sm btn-danger"><?= icon('x', 15) ?> Annuler</button>
                    </form>
                <?php endif; ?>
                <?php if ($a->getStatus() === 'cancelled'): ?>
                    <form method="post" action="index.php?action=grv_delete" data-confirm="Supprimer définitivement ce rendez-vous annulé ?">
                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int)$a->getId() ?>">
                            <button type="submit" class="btn btn-sm btn-danger"><?= icon('trash', 14) ?> Supprimer</button>
                        </form>
                <?php endif; ?>
            </div>
        </div>
    </article>
<?php endforeach; ?>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
