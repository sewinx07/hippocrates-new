<?php
/**
 * Champs communs du formulaire « Profil nutritionnel » (Front Office et Back Office).
 * Variables : $errors (champ => message), $old (valeurs saisies). PHP refait tous les contrôles du navigateur.
 */
?>
<div class="form-row">
    <?php foreach (['objective' => ['Objectif nutritionnel', NutritionalProfileModel::OBJECTIVES], 'diet' => ['Régime alimentaire', NutritionalProfileModel::DIETS]] as $name => [$text, $choices]): ?>
        <div class="field"><label for="<?= $name ?>"><?= $text ?></label>
            <select id="<?= $name ?>" name="<?= $name ?>" class="<?= is_invalid($errors, $name) ?>" required>
                <?php foreach ($choices as $value => $label): ?><option value="<?= e($value) ?>"<?= ($old[$name] ?? '') === $value ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select><?= feedback($errors, $name) ?></div>
    <?php endforeach; ?>
</div>
<div class="field"><label for="calories_per_day">Calories par jour (kcal)</label>
    <input type="number" id="calories_per_day" name="calories_per_day" class="<?= is_invalid($errors, 'calories_per_day') ?>" value="<?= old_value($old, 'calories_per_day') ?>" required step="1" min="<?= NutritionalProfileModel::MIN_CALORIES ?>" max="<?= NutritionalProfileModel::MAX_CALORIES ?>">
    <span class="hint">Entre <?= NutritionalProfileModel::MIN_CALORIES ?> et <?= NutritionalProfileModel::MAX_CALORIES ?> kcal.</span><?= feedback($errors, 'calories_per_day') ?></div>
