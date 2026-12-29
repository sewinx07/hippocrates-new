<?php
/** Courbe de l'humeur sur 30 jours (SVG calculé en PHP). Attend $suivi. Le tableau sous le graphique donne les mêmes valeurs. */
$w = 520; $hgt = 230; $g = 28; $hautBas = 22;
$x = static fn (string $day): float => $g + (29 - (int)round((strtotime('today') - strtotime($day)) / 86400)) * ($w - $g - 12) / 29;
$y = static fn (float $level): float => $hautBas + (10 - $level) * ($hgt - 2 * $hautBas) / 9;
$points = [];
foreach ($suivi['jours'] as $day => $level) { $points[] = [$x($day), $y($level), $day, $level]; }
$delta = $suivi['moyenne7'] !== null && $suivi['moyenne7avant'] !== null ? round($suivi['moyenne7'] - $suivi['moyenne7avant'], 1) : null;
?>
<div class="card">
    <div class="card-header"><h2>Mes 30 derniers jours</h2>
        <?php if ($suivi['moyenne7'] !== null): ?><span class="badge">7 jours : <?= h(number_format($suivi['moyenne7'], 1, ',', '')) ?>/10</span><?php endif; ?></div>
    <?php if (count($points) < 2): ?>
        <p class="muted">La courbe apparaîtra dès que vous aurez deux entrées.</p>
    <?php else: ?>
        <svg class="mood-chart" viewBox="0 0 <?= $w ?> <?= $hgt ?>" role="img" aria-label="Évolution de l'humeur sur 30 jours, de 1 à 10">
            <?php foreach ([1, 4, 7, 10] as $level): ?>
                <line class="grid-line" x1="<?= $g ?>" x2="<?= $w - 12 ?>" y1="<?= $y($level) ?>" y2="<?= $y($level) ?>"/><text x="<?= $g - 8 ?>" y="<?= $y($level) + 4 ?>" text-anchor="end"><?= $level ?></text>
            <?php endforeach; ?>
            <?php foreach ([29, 20, 10, 0] as $i): $d = date('Y-m-d', strtotime("-$i days")); ?>
                <text x="<?= round($x($d), 1) ?>" y="<?= $hgt - 2 ?>" text-anchor="<?= $i === 0 ? 'end' : ($i === 29 ? 'start' : 'middle') ?>"><?= date('d/m', strtotime($d)) ?></text>
            <?php endforeach; ?>
            <polyline class="mood-line" points="<?= implode(' ', array_map(static fn (array $p): string => round($p[0], 1) . ',' . round($p[1], 1), $points)) ?>"/>
            <?php foreach ($points as [$px, $py, $day, $level]): ?>
                <g class="mood-point" tabindex="0"><circle class="hit" cx="<?= round($px, 1) ?>" cy="<?= round($py, 1) ?>" r="12"/><circle class="dot" cx="<?= round($px, 1) ?>" cy="<?= round($py, 1) ?>" r="4.5"/><title><?= date('d/m/Y', strtotime($day)) ?> : <?= $level ?>/10</title></g>
            <?php endforeach; ?>
        </svg>
        <?php if ($delta !== null): ?>
            <p class="muted"><?= $delta > 0 ? 'Votre moyenne monte de ' . h(number_format($delta, 1, ',', '')) . ' point(s) par rapport à la semaine précédente.'
                : ($delta < 0 ? 'Votre moyenne baisse de ' . h(number_format(-$delta, 1, ',', '')) . ' point(s) par rapport à la semaine précédente.' : 'Votre moyenne est stable par rapport à la semaine précédente.') ?></p>
        <?php endif; ?>
    <?php endif; ?>
    <?php if (array_sum($factorTotals) > 0): $max = max($factorTotals); ?>
        <h3>Facteurs les plus présents</h3>
        <?php arsort($factorTotals); foreach ($factorTotals as $field => $count): ?>
            <div class="hbar"><span><?= h($factorLabels[$field]) ?></span><div><i style="width:<?= round($count / $max * 100) ?>%"></i></div><b><?= h($count) ?></b></div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
