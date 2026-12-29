<?php
declare(strict_types=1);
ob_start();
?>
<div class="page-title"><h1>Notifications</h1><p>Vos prochains rappels et vos derniers enregistrements.</p></div>
<div class="cols-even">
    <section class="card">
        <h2>Rappels à venir</h2>
        <?php if ($upcomingReminders === []): ?><p class="muted">Aucun rappel actif à venir.</p><?php endif; ?>
        <?php foreach ($upcomingReminders as $r): ?>
            <div class="notif"><span class="ico"><?= icon('bell') ?></span><div>
                <p><strong><?= h($r->getTitle()) ?></strong></p>
                <p class="muted"><?= h(ucfirst(fr_long_date($r->getRemindAt()))) ?> à <?= h(GrvController::formatTime($r->getRemindAt())) ?> · <?= h($r->getFrequency()) ?></p>
            </div></div>
        <?php endforeach; ?>
        <p style="margin:14px 0 0;"><a href="index.php?action=grv_reminders">Gérer mes rappels</a></p>
    </section>
    <section class="card">
        <h2>Activité récente</h2>
        <?php if ($activity === []): ?><p class="muted">Rien à signaler pour le moment.</p><?php endif; ?>
        <?php foreach ($activity as $n): ?>
            <div class="notif"><span class="ico"><?= icon($n['type']) ?></span><div>
                <p><strong><?= h($n['title']) ?></strong></p>
                <p><?= h($n['text']) ?></p>
                <p class="muted"><?= $n['at'] !== '' ? h(GrvController::formatDateTime($n['at'])) : '' ?></p>
            </div></div>
        <?php endforeach; ?>
    </section>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
