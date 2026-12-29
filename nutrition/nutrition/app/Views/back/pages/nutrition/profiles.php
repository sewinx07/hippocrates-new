<?php
/** Profils nutritionnels (administrateur). Variables : $rows (jointure users + nombre de repas), $pagination, $filters */
$pageActions = '<a href="' . e(url('admin.nutrition.profiles.create')) . '" class="btn btn-primary">Nouveau profil</a>';
?>
<section class="card">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="admin.nutrition.profiles">
        <div class="field"><label for="q">Utilisateur ou e-mail</label><input type="search" id="q" name="q" value="<?= e($filters['q']) ?>"></div>
        <?php foreach (['objective' => ['Objectif', NutritionalProfileModel::OBJECTIVES], 'diet' => ['Régime', NutritionalProfileModel::DIETS]] as $name => [$text, $choices]): ?>
            <div class="field"><label for="<?= $name ?>"><?= $text ?></label><select id="<?= $name ?>" name="<?= $name ?>"><option value="">Tous</option>
                <?php foreach ($choices as $v => $l): ?><option value="<?= e($v) ?>"<?= $filters[$name] === $v ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <?php endforeach; ?>
        <button class="btn btn-primary" type="submit">Filtrer</button><a class="btn btn-outline" href="<?= e(url('admin.nutrition.profiles')) ?>">Réinitialiser</a>
    </form>
</section>
<section class="card">
    <p class="muted"><?= (int) $pagination['total'] ?> profil<?= $pagination['total'] > 1 ? 's' : '' ?></p>
    <div class="table-responsive"><table class="data-table">
        <thead><tr><th>Utilisateur</th><th>Objectif</th><th>Régime</th><th class="text-right">kcal par jour</th><th class="text-right">Repas saisis</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td><strong><?= e($r['display_name']) ?></strong><br><small><?= e($r['email']) ?></small></td>
                <td><?= e(NutritionalProfileModel::OBJECTIVES[$r['objective']] ?? $r['objective']) ?></td>
                <td><span class="badge"><?= e(NutritionalProfileModel::DIETS[$r['diet']] ?? $r['diet']) ?></span></td>
                <td class="text-right"><strong><?= (int) $r['calories_per_day'] ?></strong></td>
                <td class="text-right"><a href="<?= e(url('admin.nutrition.meals', ['q' => $r['username']])) ?>"><?= (int) $r['meals_count'] ?></a></td>
                <td><div class="actions"><a href="<?= e(url('admin.nutrition.profiles.edit', ['id' => $r['id']])) ?>" class="btn btn-outline btn-sm">Modifier</a>
                    <form method="post" action="<?= e(url('admin.nutrition.profiles.delete', ['id' => $r['id']])) ?>" data-confirm="Supprimer ce profil nutritionnel ?"><?= csrf_field() ?><button type="submit" class="btn btn-danger btn-sm">Supprimer</button></form></div></td></tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6" class="empty">Aucun profil trouvé.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <?= pagination_links($pagination, 'admin.nutrition.profiles', $filters) ?>
</section>
