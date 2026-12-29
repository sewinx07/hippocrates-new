<?php
declare(strict_types=1);
$upcomingAppointments = $upcomingAppointments ?? [];
$upcomingReminders = $upcomingReminders ?? [];
$stats = $stats ?? ['upcoming' => 0, 'completed' => 0, 'pending' => 0];
$displayName = (string)($_SESSION['full_name'] ?? '') ?: (string)($_SESSION['username'] ?? 'Patient');
ob_start();
?>
<div class="page-title"><h1>Bonjour, <?= h($displayName) ?></h1><p>Voici l'essentiel de votre suivi médical.</p></div>
<div class="card">
    <h2>De quel médecin avez-vous besoin ?</h2>
    <?php $governorates = array_keys(GrvController::governorates()); require __DIR__ . '/_search_bar.php'; ?>
</div>
<div class="stats">
    <div class="stat"><span class="muted">Rendez-vous à venir</span><strong><?= (int)$stats['upcoming'] ?></strong></div>
    <div class="stat"><span class="muted">En attente</span><strong><?= (int)$stats['pending'] ?></strong></div>
    <div class="stat"><span class="muted">Terminés</span><strong><?= (int)$stats['completed'] ?></strong></div>
    <div class="stat"><span class="muted">Rappels à venir</span><strong><?= count($upcomingReminders) ?></strong></div>
</div>
<div class="cols-even">
    <section>
        <div class="card-head"><h2>Prochains rendez-vous</h2><a href="index.php?action=grv_front">Tout voir</a></div>
        <?php if ($upcomingAppointments === []): ?><div class="empty"><p>Aucun rendez-vous à venir.</p><a class="btn btn-primary" href="index.php?action=grv_doctors">Trouver un médecin</a></div><?php endif; ?>
        <?php foreach ($upcomingAppointments as $a): ?>
            <article class="item"><?= date_block($a->getStartDatetime()) ?><div class="item-body">
                <h3><?= h($a->getDoctorName() !== '' ? $a->getDoctorName() : $a->getReason()) ?></h3>
                <div class="muted"><?= h($a->getDoctorSpecialty()) ?></div><?= status_badge($a->getStatus()) ?>
            </div></article>
        <?php endforeach; ?>
    </section>
    <section>
        <div class="card-head"><h2>Rappels</h2><a href="index.php?action=grv_reminders">Tout voir</a></div>
        <?php if ($upcomingReminders === []): ?><div class="empty">Aucun rappel à venir.</div><?php endif; ?>
        <?php foreach ($upcomingReminders as $r): ?>
            <article class="item"><?= date_block($r->getRemindAt()) ?><div class="item-body">
                <h3><?= h($r->getTitle()) ?></h3><div class="muted"><?= h($r->getDescription()) ?></div><span class="badge"><?= h($r->getFrequency()) ?></span>
            </div></article>
        <?php endforeach; ?>
    </section>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
