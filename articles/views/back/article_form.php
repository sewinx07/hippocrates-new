<?php require __DIR__ . '/partials/header.php'; $isAdminForm = true; $editing = $mode === 'edit'; ?>
<?php if ($errors): ?>
    <div class="alert alert-danger"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<form class="card form-panel form-grid" method="post" enctype="multipart/form-data"
      action="<?= e(url_for($editing ? 'article_update' : 'article_create')) ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <?php if ($editing): ?><input type="hidden" name="id_article" value="<?= (int) $old['id'] ?>"><?php endif; ?>
    <?php require __DIR__ . '/../partials/article_fields.php'; ?>
    <div class="btn-row">
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <a class="btn btn-outline" href="<?= e(url_for('admin_articles')) ?>">Annuler</a>
    </div>
</form>
<?php require __DIR__ . '/partials/footer.php'; ?>
