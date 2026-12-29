<?php require __DIR__ . '/partials/header.php'; $editing = (int) $old['id'] > 0; ?>
<div class="cols">
    <section class="card">
        <h2>Catégories <small><?= count($categories) ?></small></h2>
        <div class="table-responsive">
        <table class="data-table">
            <thead><tr><th>Nom</th><th>Description</th><th>Articles</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td><strong><?= e($c->getName()) ?></strong></td>
                    <td class="muted"><?= e((string) $c->getDescription()) ?></td>
                    <td><?= $c->getItemCount() ?></td>
                    <td><div class="actions">
                        <a class="btn btn-sm btn-outline" href="<?= e(url_for('admin_categories', ['edit' => $c->getId()])) ?>">Modifier</a>
                <?= delete_button('admin_category_delete', 'id_category', $c->getId(), $csrfToken, 'Cette suppression est définitive.') ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </section>
    <section class="card">
        <h2><?= $editing ? 'Modifier la catégorie' : 'Nouvelle catégorie' ?></h2>
        <?php if ($errors): ?>
            <div class="alert alert-danger"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
        <?php endif; ?>
        <form method="post" action="<?= e(url_for('admin_category_save')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id_category" value="<?= (int) $old['id'] ?>">
            <div class="field">
                <label for="name">Nom <span class="req">*</span></label>
                <input type="text" id="name" name="name" maxlength="100" value="<?= e($old['name']) ?>">
            </div>
            <div class="field">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3" maxlength="255"><?= e($old['description']) ?></textarea>
            </div>
            <div class="btn-row">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <?php if ($editing): ?><a class="btn btn-outline" href="<?= e(url_for('admin_categories')) ?>">Annuler</a><?php endif; ?>
            </div>
        </form>
    </section>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
