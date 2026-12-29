<?php require __DIR__ . '/partials/header.php'; ?>
<h1 class="page-h1">Mes favoris <small><?= $total ?></small></h1>
<?php if (!$articles): ?>
    <div class="empty">Vous n'avez pas encore de favori. Cliquez sur ☆ sur un article pour le retrouver ici.<br>
        <a class="btn btn-primary" href="<?= e(url_for('articles')) ?>">Parcourir les articles</a></div>
<?php else: ?>
    <div class="article-grid">
        <?php foreach ($articles as $article): require __DIR__ . '/partials/article_card.php'; endforeach; ?>
    </div>
    <?php $pgAction = 'favorites'; $pgParams = []; require __DIR__ . '/../partials/pagination.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
