<?php require __DIR__ . '/partials/header.php'; ?>
<div class="tabs">
    <a class="<?= $status === '' ? 'active' : '' ?>" href="<?= e(url_for('admin_comments')) ?>">Tous (<?= array_sum($counts) ?>)</a>
    <?php foreach (CommentModel::STATUSES as $s): ?>
        <a class="<?= $status === $s ? 'active' : '' ?>" href="<?= e(url_for('admin_comments', ['status' => $s])) ?>"><?= e(status_label($s)) ?> (<?= $counts[$s] ?>)</a>
    <?php endforeach; ?>
</div>
<?php if (!$comments): ?>
    <div class="empty">Aucun commentaire ici.</div>
<?php else: ?>
<section class="card"><div class="table-responsive">
<table class="data-table">
    <thead><tr><th>Commentaire</th><th>Auteur</th><th>Article</th><th>Statut</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($comments as $c): ?>
        <tr>
            <td class="comment-cell"><?= nl2br(e($c['content'])) ?></td>
            <td><?= e($c['author_name']) ?></td>
            <td><a href="<?= e(url_for('article_details', ['id' => $c['id_article']])) ?>"><?= e($c['title']) ?></a></td>
            <td><span class="badge <?= e($c['status']) ?>"><?= e(status_label($c['status'])) ?></span></td>
            <td><?= e(format_date($c['created_at'])) ?></td>
            <td><div class="actions">
                <form method="post" action="<?= e(url_for('admin_comment_status')) ?>" class="btn-row">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id_comment" value="<?= (int) $c['id_comment'] ?>">
                    <?php if ($c['status'] !== 'published'): ?><button name="status" value="published" class="btn btn-sm btn-success">Publier</button><?php endif; ?>
                    <?php if ($c['status'] !== 'rejected'): ?><button name="status" value="rejected" class="btn btn-sm btn-warning">Refuser</button><?php endif; ?>
                </form>
            </div></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div></section>
<?php $pgAction = 'admin_comments'; $pgParams = $status !== '' ? ['status' => $status] : []; require __DIR__ . '/../partials/pagination.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
