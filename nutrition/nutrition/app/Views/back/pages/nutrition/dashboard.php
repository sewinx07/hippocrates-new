<?php
/** Tableau de bord du module (administrateur). Variables : $stats, $perDay, $byObjective, $byDiet */
$maxDay = max(1, ...array_values($perDay));
$bars = static function (array $rows, array $labels): void {
    $max = max(1, ...(array_map('intval', array_column($rows, 'n')) ?: [1]));
    foreach ($rows as $r) {
        $label = $labels[$r['k']] ?? $r['k'];
        echo '<div class="hbar" title="' . e($label) . ' : ' . (int) $r['n'] . '"><span>' . e($label) . '</span><div><i style="width:' . round($r['n'] / $max * 100) . '%"></i></div><strong>' . (int) $r['n'] . '</strong></div>';
    }
    if (!$rows) { echo '<p class="muted">Aucune donnée.</p>'; }
};
?>
<div class="stats">
    <?php foreach ($stats as $label => $value): ?><div class="stat"><div><strong><?= e($value) ?></strong><span class="label"><?= e($label) ?></span></div></div><?php endforeach; ?>
</div>
<section class="card">
    <h2>Repas saisis par jour (14 jours)</h2>
    <div class="chart">
        <?php foreach ($perDay as $day => $n): ?><div class="chart-col" title="<?= e(date('d/m/Y', strtotime($day))) ?> : <?= (int) $n ?> repas"><strong><?= (int) $n ?></strong><div class="chart-bar-wrap"><div class="chart-bar" style="height:<?= round($n / $maxDay * 100) ?>%"></div></div><span><?= e(date('d/m', strtotime($day))) ?></span></div><?php endforeach; ?>
    </div>
</section>
<div class="grid grid-2">
    <section class="card"><h2>Objectifs des profils</h2><?php $bars($byObjective, NutritionalProfileModel::OBJECTIVES); ?></section>
    <section class="card"><h2>Régimes des profils</h2><?php $bars($byDiet, NutritionalProfileModel::DIETS); ?></section>
</div>
