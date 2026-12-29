<?php
declare(strict_types=1);
$appointments = $appointments ?? [];
$month = $month ?? date('Y-m');
$selectedDate = $selectedDate ?? date('Y-m-d');

$firstDay = DateTime::createFromFormat('Y-m-d', $month . '-01');
if (!$firstDay) { $firstDay = new DateTime('first day of this month'); $month = $firstDay->format('Y-m'); }
$firstDay->setTime(0, 0, 0);
$daysInMonth = (int)$firstDay->format('t');
$startWeekday = (int)$firstDay->format('N'); // 1=Mon..7=Sun
$prevMonth = (clone $firstDay)->modify('-1 month')->format('Y-m');
$nextMonth = (clone $firstDay)->modify('+1 month')->format('Y-m');
$monthLabel = $firstDay->format('m / Y');

$byDate = [];
foreach ($appointments as $a) {
    $d = substr($a->getStartDatetime(), 0, 10);
    if (!isset($byDate[$d])) { $byDate[$d] = []; }
    $byDate[$d][] = $a;
}
$selectedItems = $byDate[$selectedDate] ?? [];

ob_start();
?>
<div class="card">
    <div class="card-head">
        <div>
            <h2>Calendrier des rendez-vous</h2>
            <p class="muted">Cliquez sur une date pour voir les rendez-vous du jour.</p>
        </div>
        <div class="btn-row">
            <a class="btn btn-sm btn-outline" href="index.php?action=grv_calendar&month=<?= h($prevMonth) ?>&date=<?= h($prevMonth) ?>-01">Mois précédent</a>
            <span class="badge blue" style="font-size:.9rem; padding:8px 14px;"><?= h($monthLabel) ?></span>
            <a class="btn btn-sm btn-outline" href="index.php?action=grv_calendar&month=<?= h($nextMonth) ?>&date=<?= h($nextMonth) ?>-01">Mois suivant</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="calendar">
            <thead>
                <tr>
                    <th>Lun</th><th>Mar</th><th>Mer</th><th>Jeu</th><th>Ven</th><th>Sam</th><th>Dim</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $day = 1;
            $cell = 1;
            $started = false;
            for ($row = 0; $row < 6 && $day <= $daysInMonth; $row++) {
                echo '<tr>';
                for ($col = 1; $col <= 7; $col++) {
                    if (!$started && $col === $startWeekday) { $started = true; }
                    if ($started && $day <= $daysInMonth) {
                        $dateStr = $month . '-' . str_pad((string)$day, 2, '0', STR_PAD_LEFT);
                        $items = $byDate[$dateStr] ?? [];
                        $classes = [];
                        if ($dateStr === date('Y-m-d')) { $classes[] = 'today'; }
                        $style = '';
                        if ($dateStr === $selectedDate) { $classes[] = 'selected'; }
                        echo '<td class="' . h(implode(' ', $classes)) . '"' . $style . '>';
                        echo '<div class="day-num"><a href="index.php?action=grv_calendar&month=' . h($month) . '&date=' . h($dateStr) . '">' . h($day) . '</a></div>';
                        $shown = 0;
                        foreach ($items as $it) {
                            if ($shown >= 2) { break; }
                            $cls = 'cal-event';
                            if ($it->getStatus() === 'confirmed') { $cls .= ' green'; }
                            elseif ($it->getStatus() === 'cancelled') { $cls .= ' gray'; }
                            elseif ($it->getStatus() === 'pending') { $cls .= ' blue'; }
                            echo '<span class="' . $cls . '">' . h(GrvController::formatTime($it->getStartDatetime())) . ' ' . h($it->getDoctorName() !== '' ? $it->getDoctorName() : $it->getReason()) . '</span>';
                            $shown++;
                        }
                        if (count($items) > 2) { echo '<span class="cal-more">+' . h(count($items) - 2) . ' autre(s)</span>'; }
                        echo '</td>';
                        $day++;
                    } else {
                        echo '<td class="day-muted"></td>';
                    }
                    $cell++;
                }
                echo '</tr>';
            }
            ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <h2>Rendez-vous du <?= h(date('d/m/Y', strtotime($selectedDate))) ?></h2>
        <a class="btn btn-sm btn-primary" href="index.php?action=grv_doctors">Ajouter un rendez-vous</a>
    </div>
    <?php if ($selectedItems === []): ?>
        <p class="muted">Aucun rendez-vous pour cette date.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Heure</th><th>Médecin</th><th>Spécialité</th><th>Motif</th><th>Statut</th></tr></thead>
                <tbody>
                <?php foreach ($selectedItems as $a): ?>
                    <tr>
                        <td><?= h(GrvController::formatTime($a->getStartDatetime())) ?></td>
                        <td><?= h($a->getDoctorName() !== '' ? $a->getDoctorName() : '-') ?></td>
                        <td><?= h($a->getDoctorSpecialty() !== '' ? $a->getDoctorSpecialty() : '-') ?></td>
                        <td><?= h($a->getReason()) ?></td>
                        <td><span class="badge <?= h($a->getStatus()) ?>"><?= h(GrvController::statusLabel($a->getStatus())) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
