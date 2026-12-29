<?php
declare(strict_types=1);
$appointments = $appointments ?? [];
$doctors = $doctors ?? [];
$users = $users ?? [];
$labels = GrvController::APPOINTMENT_STATUSES;
$byStatus = array_fill_keys(array_keys($labels), 0);
$byDoctor = [];
foreach ($appointments as $a) {
    if (isset($byStatus[$a->getStatus()])) { $byStatus[$a->getStatus()]++; }
    $name = $a->getDoctorName() !== '' ? $a->getDoctorName() : 'Non attribué';
    $byDoctor[$name] = ($byDoctor[$name] ?? 0) + 1;
}
arsort($byDoctor);
$bySpecialty = [];
foreach ($doctors as $d) { $bySpecialty[$d->getSpecialty()] = ($bySpecialty[$d->getSpecialty()] ?? 0) + 1; }
arsort($bySpecialty);
$reminders = GrvController::allReminders();
$byReminder = ['Active' => 0, 'Désactivée' => 0];
foreach ($reminders as $r) { $byReminder[$r->getStatus()] = ($byReminder[$r->getStatus()] ?? 0) + 1; }
$panels = [
    'Rendez-vous par statut' => array_combine(array_values($labels), array_values($byStatus)),
    'Rendez-vous par médecin' => $byDoctor,
    'Médecins par spécialité' => $bySpecialty,
    'Rappels par statut' => $byReminder,
];
ob_start();
?>
<div class="cols-even">
    <?php foreach ($panels as $title => $data): $max = max(1, ...(array_values($data) ?: [1])); ?>
        <section class="card">
            <div class="card-head"><h2><?= h($title) ?></h2></div>
            <?php if ($data === []): ?><p class="muted">Aucune donnée.</p><?php endif; ?>
            <?php foreach ($data as $label => $n): ?>
                <div class="hbar"><span><?= h($label) ?></span><div><i style="width:<?= round($n / $max * 100) ?>%"></i></div><b><?= (int)$n ?></b></div>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_back.php';
