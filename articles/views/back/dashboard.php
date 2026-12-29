<?php
require __DIR__ . '/partials/header.php';
$pageActions = '<a class="btn btn-outline" href="' . e(url_for('admin_export')) . '">Exporter en CSV</a><a class="btn btn-primary" href="' . e(url_for('article_form')) . '">Nouvel article</a>';
$maxOf = static fn (array $rows): int => max(1, ...(array_column($rows, 'total') ?: [1]));
$bar = static fn (string $label, int $n, int $max): string => '<div class="hbar" title="' . e($label) . ' : ' . $n . '"><span>' . e($label) . '</span><div><i style="width:' . round($n / $max * 100) . '%"></i></div><strong>' . $n . '</strong></div>';
$maxMonth = max(1, ...array_values($monthly));
?>
<section class="stats dash-stats">
    <div class="stat"><div><strong><?= (int) $totalArticles ?></strong><span class="label">Articles</span></div></div>
    <div class="stat"><div><strong><?= (int) $statusCounts['pending'] ?></strong><span class="label">À modérer</span></div></div>
    <a class="stat" href="<?= e(url_for('admin_comments', ['status' => 'pending'])) ?>"><div><strong><?= (int) $pendingComments ?></strong><span class="label">Commentaires à valider</span></div></a>
    <div class="stat"><div><strong><?= (int) $totalViews ?></strong><span class="label">Lectures</span></div></div>
    <div class="stat"><div><strong><?= (int) $totalSubs ?></strong><span class="label">Abonnements SMS</span></div></div>
    <div class="stat"><div><strong><?= (int) $totalSms ?></strong><span class="label">SMS traités</span></div></div>
</section>

<div class="grid grid-2 dash">
    <section class="card">
        <h2>Répartition par statut</h2>
        <?php foreach ($statusCounts as $s => $n): ?><?= $bar(status_label($s), $n, max(1, (int) $totalArticles)) ?><?php endforeach; ?>
    </section>

    <section class="card">
        <h2>Articles par catégorie</h2>
        <?php foreach ($byCategory as $row): ?><?= $bar($row['label'], $row['total'], $maxOf($byCategory)) ?><?php endforeach; ?>
    </section>

    <section class="card">
        <h2>Articles créés (6 derniers mois)</h2>
        <div class="chart">
            <?php foreach ($monthly as $month => $n): ?>
                <div class="chart-col" title="<?= e(substr($month, 5) . '/' . substr($month, 0, 4)) ?> : <?= $n ?>"><strong><?= $n ?></strong>
                    <div class="chart-bar-wrap"><div class="chart-bar" style="height:<?= $n > 0 ? max(3, round($n / $maxMonth * 100)) : 0 ?>%"></div></div>
                    <span><?= e(substr($month, 5)) ?>/<?= e(substr($month, 2, 2)) ?></span></div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="card">
        <h2>Auteurs les plus actifs</h2>
        <?php foreach ($topAuthors as $row): ?><?= $bar($row['label'], $row['total'], $maxOf($topAuthors)) ?><?php endforeach; ?>
    </section>

    <section class="card">
        <h2>Articles les plus lus</h2>
        <ol class="rank">
            <?php foreach ($topViewed as $a): ?>
                <li><a href="<?= e(url_for('article_details', ['id' => $a->getId()])) ?>"><?= e($a->getTitle()) ?></a> <span class="muted"><?= $a->getViews() ?> lectures</span></li>
            <?php endforeach; ?>
            <?php if (!$topViewed): ?><li class="muted">Aucune lecture pour l'instant.</li><?php endif; ?>
        </ol>
    </section>

    <section class="card">
        <h2>En attente de modération</h2>
        <?php if (!$pending): ?>
            <p class="muted">Rien à modérer. </p>
        <?php else: ?>
        <ul class="todo">
            <?php foreach ($pending as $a): ?>
                <li>
                    <div><strong><?= e($a->getTitle()) ?></strong><br><span class="muted"><?= e($a->getCategoryName()) ?> · <?= e($a->getAuthorName()) ?></span></div>
                    <form method="post" action="<?= e(url_for('admin_article_status')) ?>">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id_article" value="<?= $a->getId() ?>">
                        <input type="hidden" name="return_url" value="<?= e(current_return_url()) ?>">
                        <button name="status" value="published" class="btn btn-sm btn-success">Publier</button>
                        <button name="status" value="rejected" class="btn btn-sm btn-danger">Refuser</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
        <a href="<?= e(url_for('admin_articles', ['status' => 'pending'])) ?>">Tout voir &raquo;</a>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
