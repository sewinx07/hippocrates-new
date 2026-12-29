<?php
/** Variables : $pg (page, pages), $pgAction, $pgParams */
if ($pg['pages'] > 1): ?>
<nav class="pagination" aria-label="Pagination">
    <?php if ($pg['page'] > 1): ?>
        <a href="<?= e(url_for($pgAction, $pgParams + ['page' => $pg['page'] - 1])) ?>">&laquo; Précédent</a>
    <?php endif; ?>
    <?php for ($i = 1; $i <= $pg['pages']; $i++): ?>
        <?php if ($i === $pg['page']): ?>
            <span class="current" aria-current="page"><?= $i ?></span>
        <?php else: ?>
            <a href="<?= e(url_for($pgAction, $pgParams + ['page' => $i])) ?>"><?= $i ?></a>
        <?php endif; ?>
    <?php endfor; ?>
    <?php if ($pg['page'] < $pg['pages']): ?>
        <a href="<?= e(url_for($pgAction, $pgParams + ['page' => $pg['page'] + 1])) ?>">Suivant &raquo;</a>
    <?php endif; ?>
</nav>
<?php endif; ?>
