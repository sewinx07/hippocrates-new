<?php
declare(strict_types=1);
$chartData = $chartData ?? ['period' => 'week', 'labels' => [], 'values' => []];
$period = $chartData['period'];
$labels = $chartData['labels'];
$values = $chartData['values'];
$max = 0;
foreach ($values as $v) { if ($v > $max) { $max = $v; } }
if ($max < 1) { $max = 1; }
$total = array_sum($values);

ob_start();
?>
<div class="card">
    <div class="card-head">
        <div>
            <h2>Rendez-vous par période</h2>
            <p class="muted">Un graphique simple pour voir vos rendez-vous par semaine, mois ou année.</p>
        </div>
    </div>

    <form method="get" action="index.php" class="btn-row" style="margin-bottom:18px;">
        <input type="hidden" name="action" value="grv_chart">
        <label for="period" style="font-weight:700;">Afficher par :</label>
        <select id="period" name="period" style="max-width:220px;">
            <option value="week" <?= $period === 'week' ? 'selected' : '' ?>>Semaine</option>
            <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>Mois (4 semaines)</option>
            <option value="year" <?= $period === 'year' ? 'selected' : '' ?>>Année (12 mois)</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Afficher</button>
    </form>

    <div class="stat" style="margin-bottom:18px;">
        <div class="muted">Total sur la période</div>
        <strong><?= h($total) ?></strong>
    </div>

    <div class="chart" aria-label="Graphique des rendez-vous">
        <?php foreach ($labels as $i => $label): ?>
            <?php $val = (int)($values[$i] ?? 0); $height = (int)round(($val / $max) * 170); if ($val > 0 && $height < 8) { $height = 8; } ?>
            <div class="chart-col">
                <div class="chart-value"><?= h($val) ?></div>
                <div class="chart-bar-wrap">
                    <div class="chart-bar " style="height:<?= h($height) ?>px;" title="<?= h($label . ' : ' . $val) ?>"></div>
                </div>
                <div class="chart-label"><?= h($label) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
