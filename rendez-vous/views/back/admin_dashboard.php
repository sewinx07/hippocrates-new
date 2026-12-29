<?php
declare(strict_types=1);
$appointments = $appointments ?? [];
$doctors = $doctors ?? [];
$users = $users ?? [];
$recentAppointments = $recentAppointments ?? [];

$totalPatients = count(array_filter($users, static fn($u): bool => $u->getRole() === 'user'));
$counts = ['confirmed' => 0, 'completed' => 0, 'pending' => 0, 'cancelled' => 0];
$year = date('Y');
$perMonth = array_fill(1, 12, $counts);
$byDay = [];
$bySpecialty = [];
foreach ($appointments as $a) {
    $status = $a->getStatus();
    if (isset($counts[$status])) { $counts[$status]++; }
    $t = strtotime($a->getStartDatetime());
    if (date('Y', $t) === $year && isset($counts[$status])) { $perMonth[(int)date('n', $t)][$status]++; }
    $byDay[date('Y-m-d', $t)][] = $a;
    $sp = $a->getDoctorSpecialty() !== '' ? $a->getDoctorSpecialty() : 'Non attribué';
    $bySpecialty[$sp] = ($bySpecialty[$sp] ?? 0) + 1;
}
arsort($bySpecialty);
$maxMonth = max(1, ...array_map('array_sum', array_values($perMonth)));
$total = count($appointments);

$selected = Validator::queryDate('date') ?: date('Y-m-d');
$month = Validator::query('month', 7);
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) { $month = substr($selected, 0, 7); }
$first = new DateTime($month . '-01');
$prev = (clone $first)->modify('-1 month')->format('Y-m');
$next = (clone $first)->modify('+1 month')->format('Y-m');
$agenda = array_reverse($byDay[$selected] ?? []);
$statusLabels = GrvController::APPOINTMENT_STATUSES;

$stops = [];
$angle = 0.0;
foreach (['confirmed' => '#12786D', 'completed' => '#0B3C49', 'pending' => '#C98A1B', 'cancelled' => '#C0392B'] as $key => $color) {
    $end = $angle + ($total > 0 ? $counts[$key] / $total * 360 : 0);
    $stops[] = sprintf('%s %.2fdeg %.2fdeg', $color, $angle, $end);
    $angle = $end;
}
$donut = $total > 0 ? 'conic-gradient(' . implode(',', $stops) . ')' : '#e1e3ee';

$pageActions = '<a class="btn btn-primary" href="index.php?action=grv_admin_doctors&add=1">' . icon('plus') . ' Ajouter un médecin</a>'
    . '<a class="btn btn-outline" href="index.php?action=grv_admin_locations">' . icon('pin') . ' Ajouter un cabinet</a>';
ob_start();
?>
<div class="stats">
    <a class="stat" href="index.php?action=grv_admin_doctors"><span class="ico"><?= icon('stetho', 22) ?></span><div><span class="label">Médecins</span><strong><?= count($doctors) ?></strong><small>Fiches enregistrées</small></div></a>
    <a class="stat orange" href="index.php?action=grv_admin_patients"><span class="ico"><?= icon('users', 22) ?></span><div><span class="label">Patients</span><strong><?= $totalPatients ?></strong><small>Comptes patients</small></div></a>
    <a class="stat sky" href="index.php?action=grv_admin"><span class="ico"><?= icon('calendar', 22) ?></span><div><span class="label">Rendez-vous</span><strong><?= $total ?></strong><small><?= $counts['pending'] ?> en attente</small></div></a>
    <a class="stat teal" href="index.php?action=grv_admin_reminders&amp;statut=Active"><span class="ico"><?= icon('bell', 22) ?></span><div><span class="label">Rappels actifs</span><strong><?= GrvController::countActiveReminders() ?></strong><small>Statut « Active »</small></div></a>
</div>

<div class="cols">
    <div>
        <section class="card">
            <div class="card-head"><h2>Rendez-vous par mois — <?= h($year) ?></h2></div>
            <div class="stack-chart" role="img" aria-label="Rendez-vous par mois et par statut">
                <?php foreach ($perMonth as $m => $values): ?>
                    <div class="stack-col" title="<?= h(fr_month($m)) ?> : <?= array_sum($values) ?>">
                        <div class="stack"><?php foreach ($values as $key => $n): if ($n > 0): ?><i class="c-<?= $key ?>" style="height:<?= round($n / $maxMonth * 100, 2) ?>%"></i><?php endif; endforeach; ?></div>
                        <span><?= h(fr_month_short($m)) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="legend"><?php foreach (array_keys($counts) as $key): ?><span><i class="c-<?= $key ?>"></i><?= h($statusLabels[$key]) ?></span><?php endforeach; ?></div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Derniers rendez-vous enregistrés</h2><a href="index.php?action=grv_admin">Tout voir</a></div>
            <div class="table-responsive"><table class="data-table">
                <thead><tr><th>Patient</th><th>Médecin</th><th>Date</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                <?php if ($recentAppointments === []): ?><tr><td colspan="5" class="empty">Aucun rendez-vous.</td></tr><?php endif; ?>
                <?php foreach ($recentAppointments as $a): ?>
                    <tr>
                        <td><?= h($a->getUserName()) ?></td>
                        <td><?= h($a->getDoctorName() ?: '—') ?></td>
                        <td class="nowrap"><?= h(GrvController::formatDateTime($a->getStartDatetime())) ?></td>
                        <td><?= status_badge($a->getStatus()) ?></td>
                        <td><div class="actions"><a class="btn btn-sm btn-outline" href="index.php?action=grv_admin&amp;view=<?= (int)$a->getId() ?>">Détails</a></div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </section>
    </div>

    <div>
        <section class="card">
            <div class="card-head">
                <a class="btn btn-sm btn-outline" href="index.php?action=grv_admin_dashboard&amp;month=<?= h($prev) ?>" aria-label="Mois précédent"><?= icon('left', 14) ?></a>
                <h2><?= h(ucfirst(fr_month((int)$first->format('n')))) ?> <?= h($first->format('Y')) ?></h2>
                <a class="btn btn-sm btn-outline" href="index.php?action=grv_admin_dashboard&amp;month=<?= h($next) ?>" aria-label="Mois suivant"><?= icon('right', 14) ?></a>
            </div>
            <table class="mini-cal">
                <thead><tr><th>Lu</th><th>Ma</th><th>Me</th><th>Je</th><th>Ve</th><th>Sa</th><th>Di</th></tr></thead>
                <tbody><tr>
                <?php
                $offset = (int)$first->format('N') - 1;
                for ($i = 0; $i < $offset; $i++) { echo '<td></td>'; }
                for ($day = 1; $day <= (int)$first->format('t'); $day++) {
                    $date = $month . '-' . str_pad((string)$day, 2, '0', STR_PAD_LEFT);
                    $cls = trim((isset($byDay[$date]) ? 'has ' : '') . ($date === date('Y-m-d') ? 'today ' : '') . ($date === $selected ? 'selected' : ''));
                    echo '<td><a class="' . $cls . '" href="index.php?action=grv_admin_dashboard&amp;month=' . h($month) . '&amp;date=' . h($date) . '">' . $day . '</a></td>';
                    if (($offset + $day) % 7 === 0) { echo '</tr><tr>'; }
                }
                ?>
                </tr></tbody>
            </table>
            <ul class="agenda">
                <?php foreach ($agenda as $a): ?>
                    <li><strong><?= h(GrvController::formatTime($a->getStartDatetime())) ?></strong> · <?= h($a->getUserName()) ?><br><span class="muted"><?= h($a->getDoctorName() ?: 'Sans médecin') ?> — <?= h($a->getReason()) ?></span></li>
                <?php endforeach; ?>
                <?php if ($agenda === []): ?><li class="muted">Aucun rendez-vous le <?= h(GrvController::formatDate($selected . ' 00:00:00')) ?>.</li><?php endif; ?>
            </ul>
        </section>

        <section class="card">
            <div class="card-head"><h2>Répartition par statut</h2></div>
            <div class="donut" style="background:<?= $donut ?>"><span><?= $total ?><small>au total</small></span></div>
            <div class="legend"><?php foreach ($counts as $key => $n): ?><span><i class="c-<?= $key ?>"></i><?= h($statusLabels[$key]) ?> : <?= $n ?></span><?php endforeach; ?></div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Rendez-vous par spécialité</h2></div>
            <?php if ($bySpecialty === []): ?><p class="muted">Aucune donnée.</p><?php endif; ?>
            <?php foreach (array_slice($bySpecialty, 0, 6, true) as $sp => $n): ?>
                <div class="hbar"><span><?= h($sp) ?></span><div><i style="width:<?= round($n / max($bySpecialty) * 100) ?>%"></i></div><b><?= $n ?></b></div>
            <?php endforeach; ?>
        </section>
    </div>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_back.php';
