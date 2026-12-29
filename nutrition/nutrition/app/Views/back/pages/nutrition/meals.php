<?php
/** Journal de tous les repas (administrateur). Variables : $rows (jointure users + profil), $pagination, $filters */
$pageActions = '<a href="' . e(url('admin.nutrition.meals.create')) . '" class="btn btn-primary">Nouveau repas</a>';
?>
<section class="card">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="admin.nutrition.meals">
        <div class="field"><label for="q">Utilisateur ou aliment</label><input type="search" id="q" name="q" value="<?= e($filters['q']) ?>"></div>
        <div class="field"><label for="date">Jour</label><input type="date" id="date" name="date" value="<?= e($filters['date']) ?>"></div>
        <div class="field"><label for="meal_type">Repas</label><select id="meal_type" name="meal_type"><option value="">Tous les repas</option>
            <?php foreach (MealLogModel::MEAL_TYPES as $v => $l): ?><option value="<?= e($v) ?>"<?= $filters['meal_type'] === $v ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-primary" type="submit">Filtrer</button><a class="btn btn-outline" href="<?= e(url('admin.nutrition.meals')) ?>">Réinitialiser</a>
    </form>
</section>
<section class="card">
    <p class="muted"><?= (int) $pagination['total'] ?> repas</p>
    <div class="table-responsive"><table class="data-table">
        <thead><tr><th>Date</th><th>Utilisateur</th><th>Repas</th><th>Aliment</th><th class="text-right">kcal</th><th class="text-right">Objectif par jour</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $m): ?>
            <tr><td><?= e(format_date($m['eaten_at'])) ?></td><td><?= e($m['display_name']) ?></td>
                <td><span class="badge"><?= e(MealLogModel::MEAL_TYPES[$m['meal_type']] ?? $m['meal_type']) ?></span></td>
                <td><?= e($m['food_name']) ?><br><small><?= e(MealLogModel::FOOD_TYPES[$m['food_type']] ?? $m['food_type']) ?></small></td>
                <td class="text-right"><strong><?= (int) $m['total_calories'] ?></strong></td>
                <td class="text-right"><?= $m['calories_per_day'] ? (int) $m['calories_per_day'] . ' kcal' : 'Sans profil' ?></td>
                <td><div class="actions"><a href="<?= e(url('admin.nutrition.meals.edit', ['id' => $m['id']])) ?>" class="btn btn-outline btn-sm">Modifier</a>
                    <form method="post" action="<?= e(url('admin.nutrition.meals.delete', ['id' => $m['id']])) ?>" data-confirm="Supprimer ce repas ?"><?= csrf_field() ?><button type="submit" class="btn btn-danger btn-sm">Supprimer</button></form></div></td></tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="7" class="empty">Aucun repas trouvé.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <?= pagination_links($pagination, 'admin.nutrition.meals', $filters) ?>
</section>
