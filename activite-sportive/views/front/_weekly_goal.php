<?php
/** Objectif de la semaine et minutes des 8 dernières semaines. Attend $progress. */
$pct = min(100, (int)round($progress['minutes'] / $progress['objectif'] * 100));
$maxWeek = max($progress['objectif'], ...array_column($progress['semaines'], 'minutes'));
?>
<div class="card">
    <div class="card-header"><h2>Objectif de la semaine</h2><span class="badge"><?= h($pct) ?> %</span></div>
    <p><strong class="goal-value"><?= h($progress['minutes']) ?></strong> / <?= h($progress['objectif']) ?> minutes</p>
    <div class="progress-track"><div class="progress-fill" style="width:<?= $pct ?>%"></div></div>
    <p class="muted" style="margin-top:10px;"><?= $pct >= 100 ? 'Objectif atteint, bravo !' : 'Encore ' . h($progress['objectif'] - $progress['minutes']) . ' minutes pour atteindre le repère de l’OMS.' ?>
        Une minute intense compte double.</p>
    <div class="week-chart" role="img" aria-label="Minutes d’activité des 8 dernières semaines">
        <span class="week-goal" style="bottom:calc(24px + (100% - 48px) * <?= round($progress['objectif'] / $maxWeek, 3) ?>)"><small><?= h($progress['objectif']) ?> min</small></span>
        <?php foreach ($progress['semaines'] as $week): ?>
            <div class="week-col" title="Semaine du <?= date('d/m', strtotime($week['debut'])) ?> : <?= h($week['minutes']) ?> min">
                <b><?= $week['minutes'] > 0 ? h($week['minutes']) : '' ?></b><i style="--h:<?= round($week['minutes'] / $maxWeek, 3) ?>"></i><span><?= date('d/m', strtotime($week['debut'])) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="muted">Énergie dépensée cette semaine : environ <strong><?= h($progress['calories']) ?> kcal</strong><?= $progress['poids'] === null ? ' (calcul pour 70 kg, complétez votre profil santé pour l’affiner)' : '' ?>.</p>
</div>
