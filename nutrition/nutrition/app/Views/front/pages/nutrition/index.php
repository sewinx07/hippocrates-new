<?php
/**
 * Ma nutrition (Front Office) : jointure profil nutritionnel et journal des repas.
 * Variables : $profile, $target, $todayTotal, $todayByType, $perDay, $byFood, $recent, $advice, $water
 */
$pct     = $target ? (int) round($todayTotal / $target * 100) : 0;
$maxDay  = max(1, (int) $target, ...array_values($perDay));
$maxFood = max(1, ...array_map(static fn(array $r): int => (int) $r['kcal'], $byFood ?: [['kcal' => 1]]));
?>
<div class="page-head">
    <div><h1>Ma nutrition</h1><p class="muted">Vos repas, votre hydratation et votre objectif du jour.</p></div>
    <div class="btn-row">
        <a href="<?= e(url('nutrition.export')) ?>" class="btn btn-outline"><?= Hippo::icone('download') ?> Exporter en CSV</a>
        <a href="<?= e(url('nutrition.meals.create')) ?>" class="btn btn-primary"><?= Hippo::icone('plus') ?> Ajouter un repas</a>
    </div>
</div>

<div class="grid grid-3">
    <section class="card">
        <div class="card-head"><h2>Aujourd'hui</h2><?php if ($target): ?><span class="badge <?= $pct > 100 ? 'warning' : '' ?>"><?= $pct ?> %</span><?php endif; ?></div>
        <p class="big-number"><strong><?= $todayTotal ?></strong> <?= $target ? '/ ' . (int) $target . ' kcal' : 'kcal' ?></p>
        <?php if ($target): ?>
            <div class="progress-track"><div class="progress-fill<?= $pct > 100 ? ' over' : '' ?>" style="width:<?= min(100, $pct) ?>%"></div></div>
            <p class="muted after-bar"><?= $todayTotal <= $target ? ($target - $todayTotal) . ' kcal restantes' : ($todayTotal - $target) . ' kcal au-dessus de l\'objectif' ?></p>
        <?php else: ?>
            <p class="muted">Définissez un objectif pour suivre votre progression.</p>
        <?php endif; ?>
        <?php if ($todayByType): ?>
            <dl class="details">
                <?php foreach ($todayByType as $t): ?><dt><?= e(MealLogModel::MEAL_TYPES[$t['meal_type']] ?? $t['meal_type']) ?></dt><dd><strong><?= (int) $t['kcal'] ?> kcal</strong></dd><?php endforeach; ?>
            </dl>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-head"><h2>Hydratation</h2><span class="badge"><?= round($water['glasses'] * 0.25, 2) ?> L</span></div>
        <p class="big-number"><strong><?= (int) $water['glasses'] ?></strong> / <?= (int) $water['goal'] ?> verres</p>
        <div class="glasses" aria-hidden="true"><?php for ($i = 1; $i <= max($water['goal'], $water['glasses']); $i++): ?><i class="<?= $i <= $water['glasses'] ? 'full' : '' ?>"></i><?php endfor; ?></div>
        <div class="btn-row">
            <?php foreach (['1' => 'Ajouter un verre', '-1' => 'Retirer'] as $delta => $label): ?>
                <form method="post" action="<?= e(url('nutrition.water')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="delta" value="<?= $delta ?>">
                    <button type="submit" class="btn btn-sm <?= $delta === -1 ? 'btn-outline' : 'btn-primary' ?>"<?= $delta === -1 && $water['glasses'] === 0 ? ' disabled' : '' ?>><?= $label ?></button></form>
            <?php endforeach; ?>
        </div>
        <p class="muted after-bar"><?= $water['personal'] ? 'Repère calculé selon votre poids' : 'Repère courant' ?>, à raison de 250 ml par verre.</p>
    </section>

    <section class="card">
        <div class="card-head"><h2>Mon profil</h2></div>
        <?php if ($profile): ?>
            <dl class="details">
                <dt>Objectif</dt><dd><?= e(NutritionalProfileModel::OBJECTIVES[$profile['objective']] ?? $profile['objective']) ?></dd>
                <dt>Régime</dt><dd><?= e(NutritionalProfileModel::DIETS[$profile['diet']] ?? $profile['diet']) ?></dd>
                <dt>Par jour</dt><dd><?= (int) $profile['calories_per_day'] ?> kcal</dd>
            </dl>
            <div class="btn-row profile-actions">
                <a class="btn btn-outline btn-sm" href="<?= e(url('nutrition.profile')) ?>">Modifier</a>
                <form method="post" action="<?= e(url('nutrition.profile.delete')) ?>" class="inline-form" data-confirm="Supprimer votre profil nutritionnel ?"><?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger btn-sm">Supprimer</button></form>
            </div>
        <?php else: ?>
            <p class="muted">Vous n'avez pas encore de profil nutritionnel. Il permet de comparer vos repas à un objectif calorique.</p>
            <a class="btn btn-primary btn-sm" href="<?= e(url('nutrition.profile')) ?>">Créer mon profil</a>
        <?php endif; ?>
    </section>
</div>

<section class="card advice">
    <h2>Conseils personnalisés</h2>
    <?php foreach ($advice as [$level, $text]): ?><div class="alert alert-<?= e($level) ?>"><?= e($text) ?></div><?php endforeach; ?>
    <p class="muted">Conseils de prévention automatiques : ils ne remplacent pas l'avis d'un professionnel de santé.</p>
</section>

<div class="cols">
    <section class="card">
        <h2>Calories des 7 derniers jours</h2>
        <div class="kcal-chart" role="img" aria-label="Calories consommées chaque jour depuis 7 jours">
            <?php if ($target): ?><span class="kcal-goal" style="bottom:calc(24px + (100% - 50px) * <?= round($target / $maxDay, 3) ?>)"><small>Objectif <?= (int) $target ?></small></span><?php endif; ?>
            <?php foreach ($perDay as $day => $kcal): ?>
                <div class="kcal-col" title="<?= e(date('d/m/Y', strtotime($day))) ?> : <?= (int) $kcal ?> kcal"><b><?= $kcal > 0 ? (int) $kcal : '' ?></b><i style="--h:<?= round($kcal / $maxDay, 3) ?>"></i><span><?= e(date('d/m', strtotime($day))) ?></span></div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="card">
        <h2>Aliments sur 7 jours (kcal)</h2>
        <?php foreach ($byFood as $r): $label = MealLogModel::FOOD_TYPES[$r['food_type']] ?? $r['food_type']; ?>
            <div class="hbar" title="<?= e($label) ?> : <?= (int) $r['kcal'] ?> kcal"><span><?= e($label) ?></span><div><i style="width:<?= round($r['kcal'] / $maxFood * 100) ?>%"></i></div><strong><?= (int) $r['kcal'] ?></strong></div>
        <?php endforeach; ?>
        <?php if (!$byFood): ?><p class="muted">Aucun repas cette semaine.</p><?php endif; ?>
    </section>
</div>

<section class="card">
    <div class="card-head"><h2>Derniers repas</h2><a href="<?= e(url('nutrition.meals')) ?>">Tout le journal</a></div>
    <div class="table-responsive"><table class="data-table">
        <thead><tr><th>Date</th><th>Repas</th><th>Aliment</th><th class="text-right">kcal</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $m): ?>
            <tr><td><?= e(format_date($m['eaten_at'])) ?></td><td><span class="badge"><?= e(MealLogModel::MEAL_TYPES[$m['meal_type']] ?? $m['meal_type']) ?></span></td>
                <td><?= e($m['food_name']) ?></td><td class="text-right"><strong><?= (int) $m['total_calories'] ?></strong></td></tr>
        <?php endforeach; ?>
        <?php if (!$recent): ?><tr><td colspan="4" class="empty">Votre journal est vide. <a href="<?= e(url('nutrition.meals.create')) ?>">Ajoutez votre premier repas</a>.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
