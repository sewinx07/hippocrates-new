<?php
/** Ajouter ou modifier un repas. Variables : $meal (null = création), $errors, $old */
$action = $meal ? url('nutrition.meals.edit', ['id' => $meal->getId()]) : url('nutrition.meals.create');
?>
<div class="page-head"><div><p class="crumbs"><a href="<?= e(url('nutrition')) ?>">Ma nutrition</a> / <a href="<?= e(url('nutrition.meals')) ?>">Journal</a></p><h1><?= e($title) ?></h1></div></div>
<section class="card narrow">
    <form method="post" action="<?= e($action) ?>" class="form-grid" novalidate data-validate>
        <?= csrf_field() ?>
        <?php require __DIR__ . '/../../../nutrition/_meal_fields.php'; ?>
        <div class="btn-row"><button type="submit" class="btn btn-primary"><?= $meal ? 'Enregistrer' : 'Ajouter au journal' ?></button><a href="<?= e(url('nutrition.meals')) ?>" class="btn btn-outline">Annuler</a></div>
    </form>
</section>
