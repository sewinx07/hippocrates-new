<?php /** Mon journal des repas. Variables : $rows (jointure repas + calories_per_day), $pagination, $filters, $dayTotal */ ?>
<div class="page-head">
    <div><p class="crumbs"><a href="<?= e(url('nutrition')) ?>">Ma nutrition</a> / Journal</p><h1>Mon journal des repas</h1></div>
    <div class="btn-row"><a href="<?= e(url('nutrition.export')) ?>" class="btn btn-outline">Exporter en CSV</a><a href="<?= e(url('nutrition.meals.create')) ?>" class="btn btn-primary"><?= Hippo::icone('plus') ?> Ajouter un repas</a></div>
</div>
<section class="card">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="nutrition.meals">
        <div class="field"><label for="date">Jour</label><input type="date" id="date" name="date" value="<?= e($filters['date']) ?>" max="<?= date('Y-m-d') ?>"></div>
        <div class="field"><label for="meal_type">Type de repas</label>
            <select id="meal_type" name="meal_type"><option value="">Tous</option>
                <?php foreach (MealLogModel::MEAL_TYPES as $value => $label): ?><option value="<?= e($value) ?>"<?= $filters['meal_type'] === $value ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select></div>
        <button class="btn btn-primary" type="submit">Filtrer</button>
        <a class="btn btn-outline" href="<?= e(url('nutrition.meals')) ?>">Réinitialiser</a>
    </form>
</section>
<?php if ($dayTotal !== null): ?><div class="alert alert-info">Total du <?= e(date('d/m/Y', strtotime($filters['date']))) ?> : <strong><?= (int) $dayTotal ?> kcal</strong></div><?php endif; ?>
<section class="card">
    <div class="table-responsive"><table class="data-table">
        <thead><tr><th>Date</th><th>Repas</th><th>Aliment</th><th>Type</th><th class="text-right">kcal</th><th class="text-right">% de l'objectif</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $m): ?>
            <tr>
                <td><?= e(format_date($m['eaten_at'])) ?></td>
                <td><span class="badge"><?= e(MealLogModel::MEAL_TYPES[$m['meal_type']] ?? $m['meal_type']) ?></span></td>
                <td><?= e($m['food_name']) ?><?php if ($m['notes']): ?><br><small><?= e(excerpt($m['notes'], 60)) ?></small><?php endif; ?></td>
                <td><?= e(MealLogModel::FOOD_TYPES[$m['food_type']] ?? $m['food_type']) ?></td>
                <td class="text-right"><strong><?= (int) $m['total_calories'] ?></strong></td>
                <td class="text-right"><?= $m['calories_per_day'] ? (int) round($m['total_calories'] / $m['calories_per_day'] * 100) . ' %' : 'Sans objectif' ?></td>
                <td><div class="actions">
                    <a class="btn btn-outline btn-sm" href="<?= e(url('nutrition.meals.edit', ['id' => $m['id']])) ?>">Modifier</a>
                    <form method="post" action="<?= e(url('nutrition.meals.delete', ['id' => $m['id']])) ?>" data-confirm="Supprimer ce repas ?"><?= csrf_field() ?><button type="submit" class="btn btn-danger btn-sm">Supprimer</button></form>
                </div></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="7" class="empty">Aucun repas trouvé.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <?= pagination_links($pagination, 'nutrition.meals', $filters) ?>
</section>
