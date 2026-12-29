<?php
declare(strict_types=1);
$old = $old ?? [];
$doctorId = $doctorId ?: (int)($old['doctor_id'] ?? 0);
$prefill = '';
foreach ($directory as ['doctor' => $d, 'location' => $loc]) {
    if ((int)$d->getId() === $doctorId && $loc !== null) {
        $prefill = mb_substr($loc->getClinicName() . ', ' . $loc->getAddress() . ', ' . $loc->getCity(), 0, 255);
    }
}
$v = [
    'doctor_id' => $old['doctor_id'] ?? ($doctorId ?: ''),
    'start'     => $old['start_datetime'] ?? date('Y-m-d\T09:00', strtotime('+1 day')),
    'filtre'    => $old['filtre'] ?? 'Consultation',
    'reason'    => $old['reason'] ?? '',
    'location'  => $old['location'] ?? $prefill,
    'plats'     => $old['plats'] ?? '',
    'notes'     => $old['notes'] ?? '',
];
ob_start();
?>
<div class="page-title"><h1>Prendre rendez-vous</h1><p>Complétez les trois étapes puis confirmez votre réservation.</p></div>
<form method="post" action="index.php?action=grv_create" class="cols" novalidate>
    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
    <div class="card form-grid"><?php require __DIR__ . '/_appointment_fields.php'; ?></div>
    <aside class="card summary">
        <h2>Votre réservation</h2>
        <ul class="info-list">
            <li><?= icon('stetho') ?><span id="summary-doctor">À choisir</span></li>
            <li><?= icon('clock') ?><span>Le rendez-vous est enregistré « En attente » jusqu'à sa confirmation.</span></li>
            <li><?= icon('bell') ?><span>Vous pourrez ensuite ajouter un rappel.</span></li>
        </ul>
        <button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top:18px;">Confirmer la réservation</button>
    </aside>
</form>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
