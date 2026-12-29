<?php require __DIR__ . '/partials/header.php'; ?>
<p><a href="<?= e(url_for('articles')) ?>">&laquo; Retour aux articles</a></p>
<article class="article-full">
    <?php if ($article->getStatus() !== 'published'): ?>
        <div class="alert alert-warning">Aperçu — cet article est <strong><?= e(mb_strtolower(status_label($article->getStatus()))) ?></strong> et n'est pas visible du public.</div>
    <?php endif; ?>
    <div class="card-meta">
        <a class="badge" href="<?= e(url_for('articles', ['category' => $article->getCategoryId()])) ?>"><?= e($article->getCategoryName()) ?></a>
        <span class="muted"><?= e(format_date($article->getPublishedAt() ?? $article->getCreatedAt())) ?> · par <?= e($article->getAuthorName()) ?> · <?= reading_time($article->getContent()) ?> min · <?= $article->getViews() ?> lecture<?= $article->getViews() > 1 ? 's' : '' ?></span>
    </div>
    <h1><?= e($article->getTitle()) ?></h1>
    <?php if ($article->getImage()): ?>
        <img class="article-cover" src="uploads/<?= e($article->getImage()) ?>" alt="">
    <?php endif; ?>
    <div class="article-content"><?= nl2br(e($article->getContent())) ?></div>
    <?php if ($article->getStatus() === 'published' && !empty($_SESSION['user_id'])): ?>
    <form method="post" action="<?= e(url_for('favorite_toggle')) ?>" class="article-actions">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="id_article" value="<?= $article->getId() ?>">
        <input type="hidden" name="return_url" value="<?= e(current_return_url()) ?>">
        <button type="submit" class="btn <?= $isFavorite ? 'btn-primary' : 'btn-outline' ?>"><?= $isFavorite ? '★ Dans mes favoris' : '☆ Ajouter aux favoris' ?></button>
    </form>
    <?php endif; ?>
</article>
<?php if ($article->getStatus() === 'published'): ?>
<section class="card comments" id="commentaires">
    <h2>Commentaires (<?= count($comments) ?>)</h2>
    <?php if (!$comments): ?><p class="muted">Soyez le premier à réagir à cet article.</p><?php endif; ?>
    <?php foreach ($comments as $c): ?>
        <div class="comment">
            <span class="avatar"><?= e(Hippo::initiales((string) $c['author_name'])) ?></span>
            <div>
                <p class="comment-head"><strong><?= e($c['author_name']) ?></strong>
                    <?php if ($c['role'] === 'professionnel'): ?><span class="badge info">Professionnel de santé</span><?php endif; ?>
                    <?php if ($c['status'] === 'pending'): ?><span class="badge pending">En attente de validation</span><?php endif; ?>
                    <small><?= e(format_date($c['created_at'])) ?></small></p>
                <p><?= nl2br(e($c['content'])) ?></p>
                <?php if ((int) $c['id_user'] === (int) ($_SESSION['user_id'] ?? 0)): ?><?= delete_button('comment_delete', 'id_comment', (int) $c['id_comment'], $csrfToken, 'Supprimer ce commentaire ?') ?><?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (!empty($_SESSION['user_id'])): ?>
        <form method="post" action="<?= e(url_for('comment_create')) ?>" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id_article" value="<?= $article->getId() ?>">
            <div class="field"><label for="comment">Votre commentaire</label>
                <textarea id="comment" name="content" rows="3" minlength="3" maxlength="1000" required></textarea>
                <span class="hint">Ne partagez pas d'informations médicales personnelles. Les commentaires sont relus avant publication.</span></div>
            <div><button type="submit" class="btn btn-primary">Envoyer</button></div>
        </form>
    <?php else: ?>
        <p class="muted"><a href="<?= e(Hippo::urlConnexion('login')) ?>">Connectez-vous</a> pour commenter ou garder cet article en favori.</p>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php if ($related): ?>
<section class="related">
    <h2>À lire aussi</h2>
    <div class="article-grid">
        <?php foreach ($related as $article): require __DIR__ . '/partials/article_card.php'; endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
