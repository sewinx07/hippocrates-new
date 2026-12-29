<?php
require __DIR__ . '/partials/header.php';
$hasFilter = $filters['q'] !== '' || $filters['category'] > 0;
?>
<section class="hero-card">
    <h1>Prenez soin de vous, un article à la fois</h1>
    <p>Conseils fiables rédigés par des professionnels de santé.</p>
    <form class="search-bar" method="get" action="index.php" role="search">
        <input type="hidden" name="action" value="articles">
        <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Rechercher un article (titre ou contenu)…" aria-label="Rechercher">
        <select name="category" aria-label="Catégorie">
            <option value="0">Toutes les catégories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= $category->getId() ?>" <?= $filters['category'] === $category->getId() ? 'selected' : '' ?>><?= e($category->getName()) ?> (<?= $category->getItemCount() ?>)</option>
            <?php endforeach; ?>
        </select>
        <select name="sort" aria-label="Tri">
            <option value="recent" <?= $filters['sort'] === 'recent' ? 'selected' : '' ?>>Plus récents</option>
            <option value="popular" <?= $filters['sort'] === 'popular' ? 'selected' : '' ?>>Plus lus</option>
        </select>
        <button type="submit" class="btn btn-primary">Rechercher</button>
    </form>
</section>

<div class="chips" aria-label="Catégories">
    <a class="chip<?= $filters['category'] === 0 ? ' active' : '' ?>" href="<?= e(url_for('articles', filter_params(['q' => $filters['q'], 'sort' => $filters['sort']]))) ?>">Tout</a>
    <?php foreach ($categories as $category): ?>
        <a class="chip<?= $filters['category'] === $category->getId() ? ' active' : '' ?>"
           href="<?= e(url_for('articles', ['category' => $category->getId()] + filter_params(['q' => $filters['q'], 'sort' => $filters['sort']]))) ?>"><?= e($category->getName()) ?></a>
    <?php endforeach; ?>
</div>

<p class="result-count">
    <?= $total ?> article<?= $total > 1 ? 's' : '' ?> trouvé<?= $total > 1 ? 's' : '' ?>
    <?php if ($filters['q'] !== ''): ?> pour « <?= e($filters['q']) ?> »<?php endif; ?>
    <?php if ($hasFilter): ?> · <a href="<?= e(url_for('articles')) ?>">Réinitialiser</a><?php endif; ?>
</p>

<?php if (!$articles): ?>
    <div class="empty">Aucun article ne correspond à votre recherche.</div>
<?php else: ?>
    <div class="article-grid">
        <?php foreach ($articles as $article): require __DIR__ . '/partials/article_card.php'; endforeach; ?>
    </div>
    <?php $pgAction = 'articles'; $pgParams = filter_params($filters); require __DIR__ . '/../partials/pagination.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
