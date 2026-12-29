<?php
declare(strict_types=1);

$appointments = $appointments ?? [];
$doctor = $doctor ?? null;
$viewing = $viewing ?? null;

ob_start();
?>
<p class="muted">Liste des rendez-vous qui vous sont associés. Confirmez une demande, clôturez une consultation passée ou annulez un rendez-vous.</p>

<?php if ($doctor === null): ?>
<div class="card">
    <p class="muted" style="margin:0;">Aucune fiche médecin n'est associée à votre compte. Contactez l'administrateur.</p>
</div>
<?php else: ?>

<?php if ($viewing !== null): ?>
<div class="card" style="border-left:4px solid var(--primary);">
    <div class="card-head">
        <h3>Détails du rendez-vous #<?= h($viewing->getId()) ?></h3>
        <a class="btn btn-sm btn-outline" href="index.php?action=grv_doctor_appointments">Fermer</a>
    </div>
    <div class="cols-even">
        <div>
            <p><strong>Patient :</strong> <?= h($viewing->getUserName() !== '' ? $viewing->getUserName() : '-') ?></p>
            <p><strong>Motif :</strong> <?= h($viewing->getReason()) ?></p>
            <p><strong>Filtre :</strong> <?= h($viewing->getFiltre()) ?></p>
            <p><strong>Notes :</strong> <?= h($viewing->getNotes() !== null && $viewing->getNotes() !== '' ? $viewing->getNotes() : '-') ?></p>
        </div>
        <div>
            <p><strong>Date et heure :</strong> <?= h(GrvController::formatDateTime($viewing->getStartDatetime())) ?></p>
            <p><strong>Lieu :</strong> <?= h($viewing->getLocation()) ?></p>
            <p><strong>Statut :</strong> <span class="badge <?= h($viewing->getStatus()) ?>"><?= h(GrvController::statusLabel($viewing->getStatus())) ?></span></p>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card" style="margin-top:20px;">
    <div class="card-head">
        <h3>Liste des rendez-vous</h3>
        <span class="badge blue"><?= h(count($appointments)) ?> rendez-vous</span>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr><th>Date</th><th>Patient</th><th>Motif</th><th>Lieu</th><th>Statut</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($appointments === []): ?>
                    <tr><td colspan="6" class="text-center muted">Aucun rendez-vous associé pour le moment.</td></tr>
                <?php else: ?>
                    <?php foreach ($appointments as $a): ?>
                        <tr>
                            <td><?= h(GrvController::formatDateTime($a->getStartDatetime())) ?></td>
                            <td><?= h($a->getUserName() !== '' ? $a->getUserName() : '-') ?></td>
                            <td><?= h($a->getReason()) ?></td>
                            <td><?= h($a->getLocation()) ?></td>
                            <td><span class="badge <?= h($a->getStatus()) ?>"><?= h(GrvController::statusLabel($a->getStatus())) ?></span></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-sm btn-outline" href="index.php?action=grv_doctor_appointments&view=<?= h($a->getId()) ?>">Détails</a>
                                    <?php foreach (GrvController::doctorTransitions($a) as $next): $verb = ['confirmed' => 'Confirmer', 'completed' => 'Terminer', 'cancelled' => 'Annuler'][$next]; ?>
                                        <form method="post" action="index.php?action=grv_doctor_status"<?= $next === 'cancelled' ? ' data-confirm="Annuler ce rendez-vous ?"' : '' ?>>
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int)$a->getId() ?>"><input type="hidden" name="status" value="<?= $next ?>">
                                            <button type="submit" class="btn btn-sm <?= $next === 'cancelled' ? 'btn-danger' : 'btn-primary' ?>"><?= $verb ?></button>
                                        </form>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_back.php';
