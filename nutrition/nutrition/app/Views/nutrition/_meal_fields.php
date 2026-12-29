<?php
/** Champs communs du formulaire « Repas » (Front Office et Back Office). Variables : $errors, $old. */
$nowLocal = date('Y-m-d\TH:i');
$minLocal = date('Y-m-d\TH:i', strtotime('-30 days'));
?>
<div class="form-row">
    <div class="field"><label for="eaten_at">Date et heure du repas</label>
        <input type="datetime-local" id="eaten_at" name="eaten_at" class="<?= is_invalid($errors, 'eaten_at') ?>" value="<?= old_value($old, 'eaten_at') ?>" required min="<?= e($minLocal) ?>" max="<?= e($nowLocal) ?>" data-not-future>
        <?= feedback($errors, 'eaten_at') ?></div>
    <div class="field"><label for="meal_type">Type de repas</label>
        <select id="meal_type" name="meal_type" class="<?= is_invalid($errors, 'meal_type') ?>" required>
            <?php foreach (MealLogModel::MEAL_TYPES as $value => $label): ?><option value="<?= e($value) ?>"<?= ($old['meal_type'] ?? '') === $value ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select><?= feedback($errors, 'meal_type') ?></div>
</div>
<div class="field"><label for="food_name">Aliment consommé</label>
    <input type="text" id="food_name" name="food_name" list="food-catalog" class="<?= is_invalid($errors, 'food_name') ?>" value="<?= old_value($old, 'food_name') ?>" required minlength="2" maxlength="120" placeholder="Ex. : Poulet grillé et riz" autocomplete="off">
    <span class="hint">Choisissez un aliment de la liste pour remplir le type et les calories, ou écrivez le vôtre.</span>
    <?= feedback($errors, 'food_name') ?>
    <datalist id="food-catalog"><?php foreach (FoodCatalog::ITEMS as [$name, $type, $kcal]): ?><option value="<?= e($name) ?>" data-type="<?= e($type) ?>" data-kcal="<?= (int) $kcal ?>"><?= (int) $kcal ?> kcal environ</option><?php endforeach; ?></datalist></div>
<div class="form-row">
    <div class="field"><label for="food_type">Type d'aliment</label>
        <select id="food_type" name="food_type" class="<?= is_invalid($errors, 'food_type') ?>" required>
            <?php foreach (MealLogModel::FOOD_TYPES as $value => $label): ?><option value="<?= e($value) ?>"<?= ($old['food_type'] ?? '') === $value ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select><?= feedback($errors, 'food_type') ?></div>
    <div class="field"><label for="total_calories">Total du repas (kcal)</label>
        <input type="number" id="total_calories" name="total_calories" class="<?= is_invalid($errors, 'total_calories') ?>" value="<?= old_value($old, 'total_calories') ?>" required min="0" max="<?= MealLogModel::MAX_CALORIES_PER_MEAL ?>" step="1">
        <?= feedback($errors, 'total_calories') ?></div>
</div>
<div class="field"><label for="notes">Notes (facultatif)</label>
    <textarea id="notes" name="notes" rows="2" class="<?= is_invalid($errors, 'notes') ?>" maxlength="500"><?= old_value($old, 'notes') ?></textarea><?= feedback($errors, 'notes') ?></div>
