<?php
/** Créer ou modifier un repas (administrateur). Variables : $meal (null = création), $users, $owner, $errors, $old */
$action = $meal ? url('admin.nutrition.meals.edit', ['id' => $meal->getId()]) : url('admin.nutrition.meals.create');
?>
<section class="card narrow">
    <form method="post" action="<?= e($action) ?>" class="form-grid" novalidate data-validate>
        <?= csrf_field() ?>
        <?php if ($meal): ?>
            <p>Utilisateur : <strong><?= e($owner['display_name'] ?? '') ?></strong></p>
        <?php else: ?>
            <div class="field"><label for="user_id">Utilisateur</label>
                <select id="user_id" name="user_id" class="<?= is_invalid($errors, 'user_id') ?>" required><option value="">Choisir un utilisateur</option>
                    <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>"<?= (string) ($old['user_id'] ?? '') === (string) $u['id'] ? ' selected' : '' ?>><?= e($u['display_name'] . ' (' . $u['email'] . ')') ?></option><?php endforeach; ?>
                </select><?= feedback($errors, 'user_id') ?></div>
        <?php endif; ?>
        <?php require __DIR__ . '/../../../nutrition/_meal_fields.php'; ?>
        <div class="btn-row"><button type="submit" class="btn btn-primary">Enregistrer</button><a href="<?= e(url('admin.nutrition.meals')) ?>" class="btn btn-outline">Annuler</a></div>
    </form>
</section>
