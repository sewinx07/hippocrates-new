<?php
declare(strict_types=1);
$link = static fn(string $sp): string => 'index.php?' . http_build_query(array_filter(
    ['action' => 'grv_doctors', 'q' => $q, 'governorate' => $governorate, 'specialty' => $sp], static fn($v) => $v !== ''));
ob_start();
?>
<div class="page-title"><h1>Trouvez votre médecin</h1><p>Recherchez par nom, spécialité ou localisation.</p></div>
<?php require __DIR__ . '/_search_bar.php'; ?>
<div class="chips" aria-label="Filtrer par spécialité">
    <a class="chip" href="<?= h($link('')) ?>" aria-current="<?= $specialty === '' ? 'true' : 'false' ?>">Toutes</a>
    <?php foreach ($specialties as $s): ?>
        <a class="chip" href="<?= h($link($s)) ?>" aria-current="<?= $specialty === $s ? 'true' : 'false' ?>"><?= h($s) ?></a>
    <?php endforeach; ?>
</div>
<p class="muted"><?= count($directory) ?> médecin(s) trouvé(s)</p>
<?php if ($directory === []): ?>
    <div class="empty"><p>Aucun médecin ne correspond à cette recherche.</p><a class="btn btn-outline" href="index.php?action=grv_doctors">Effacer les filtres</a></div>
<?php else: require __DIR__ . '/_doctor_cards.php'; endif; ?>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
