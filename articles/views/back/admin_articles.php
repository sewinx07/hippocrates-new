<?php require __DIR__ . '/partials/header.php';
$pageActions = '<a class="btn btn-outline" href="' . e(url_for('admin_export')) . '">Exporter en CSV</a><a class="btn btn-primary" href="' . e(url_for('article_form')) . '">Nouvel article</a>'; ?>
<div class="tabs">
    <a class="<?= $filters['status'] === '' ? 'active' : '' ?>" href="<?= e(url_for('admin_articles')) ?>">Tous (<?= array_sum($statusCounts) ?>)</a>
    <?php foreach (ArticleModel::STATUSES as $s): ?>
        <a class="<?= $filters['status'] === $s ? 'active' : '' ?>" href="<?= e(url_for('admin_articles', ['status' => $s])) ?>"><?= e(status_label($s)) ?> (<?= $statusCounts[$s] ?>)</a>
    <?php endforeach; ?>
</div>

<form class="filters article-filters" method="get" action="index.php">
    <input type="hidden" name="action" value="admin_articles">
    <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
    <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Rechercher (titre ou contenu)…" aria-label="Rechercher">
    <select name="category" aria-label="Catégorie">
        <option value="0">Toutes les catégories</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= $c->getId() ?>" <?= $filters['category'] === $c->getId() ? 'selected' : '' ?>><?= e($c->getName()) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="sort" aria-label="Tri">
        <option value="recent" <?= $filters['sort'] === 'recent' ? 'selected' : '' ?>>Plus récents</option>
        <option value="popular" <?= $filters['sort'] === 'popular' ? 'selected' : '' ?>>Plus lus</option>
    </select>
    <button type="submit" class="btn btn-outline">Filtrer</button>
</form>

<p class="muted"><?= $total ?> résultat<?= $total > 1 ? 's' : '' ?></p>
<?php if (!$articles): ?>
    <div class="empty">Aucun article.</div>
<?php else: ?>
<div class="card table-responsive">
<table class="data-table">
    <thead><tr><th>Titre</th><th>Catégorie</th><th>Auteur</th><th>Statut</th><th>Lectures</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($articles as $a): ?>
        <tr>
            <td><a href="<?= e(url_for('article_details', ['id' => $a->getId()])) ?>"><?= e($a->getTitle()) ?></a></td>
            <td><?= e($a->getCategoryName()) ?></td>
            <td><?= e($a->getAuthorName()) ?></td>
            <td><span class="badge <?= e($a->getStatus()) ?>"><?= e(status_label($a->getStatus())) ?></span></td>
            <td><?= $a->getViews() ?></td>
            <td><?= e(format_date($a->getCreatedAt())) ?></td>
            <td><div class="actions">
                <?php if ($a->getStatus() !== 'published'): ?>
                <form method="post" action="<?= e(url_for('admin_article_status')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id_article" value="<?= $a->getId() ?>">
                    <input type="hidden" name="return_url" value="<?= e(current_return_url()) ?>">
                    <button name="status" value="published" class="btn btn-sm btn-success">Publier</button>
                </form>
                <?php endif; ?>
                <?php if ($a->getStatus() !== 'rejected'): ?>
                <form method="post" action="<?= e(url_for('admin_article_status')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id_article" value="<?= $a->getId() ?>">
                    <input type="hidden" name="return_url" value="<?= e(current_return_url()) ?>">
                    <button name="status" value="rejected" class="btn btn-sm btn-warning">Refuser</button>
                </form>
                <?php endif; ?>
                <a class="btn btn-sm btn-outline" href="<?= e(url_for('article_edit', ['id' => $a->getId()])) ?>">Modifier</a>
                <?= delete_button('admin_article_delete', 'id_article', $a->getId(), $csrfToken, 'Cette suppression est définitive.') ?>
            </div></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php $pgAction = 'admin_articles'; $pgParams = filter_params($filters); require __DIR__ . '/../partials/pagination.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
