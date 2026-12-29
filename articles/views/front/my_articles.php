<?php require __DIR__ . '/partials/header.php'; ?>
<div class="page-head">
    <h1 class="page-h1">Mes articles <small><?= $total ?></small></h1>
    <a class="btn btn-primary" href="<?= e(url_for('article_form')) ?>">+ Nouvel article</a>
</div>
<form class="filters article-filters" method="get" action="index.php">
    <input type="hidden" name="action" value="my_articles">
    <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Rechercher dans mes articles…" aria-label="Rechercher">
    <select name="status" aria-label="Statut">
        <option value="">Tous les statuts</option>
        <?php foreach (ArticleModel::STATUSES as $s): ?>
            <option value="<?= e($s) ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-outline">Filtrer</button>
</form>
<?php if (!$articles): ?>
    <div class="empty">Aucun article pour le moment.</div>
<?php else: ?>
<div class="card table-responsive">
<table class="data-table">
    <thead><tr><th>Titre</th><th>Catégorie</th><th>Statut</th><th>Lectures</th><th>Créé le</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($articles as $a): ?>
        <tr>
            <td><a href="<?= e(url_for('article_details', ['id' => $a->getId()])) ?>"><?= e($a->getTitle()) ?></a></td>
            <td><?= e($a->getCategoryName()) ?></td>
            <td><span class="badge <?= e($a->getStatus()) ?>"><?= e(status_label($a->getStatus())) ?></span></td>
            <td><?= $a->getViews() ?></td>
            <td><?= e(format_date($a->getCreatedAt())) ?></td>
            <td><div class="actions">
                <a class="btn btn-sm btn-outline" href="<?= e(url_for('article_edit', ['id' => $a->getId()])) ?>">Modifier</a>
                <?= delete_button('article_delete', 'id_article', $a->getId(), $csrfToken, 'Cette suppression est définitive.') ?>
            </div></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php $pgAction = 'my_articles'; $pgParams = filter_params($filters); require __DIR__ . '/../partials/pagination.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
