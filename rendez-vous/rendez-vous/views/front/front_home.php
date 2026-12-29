<?php
declare(strict_types=1);
$fullWidth = true;
ob_start();
?>
<section class="hero">
    <div class="shell">
        <h1>Trouvez votre médecin et prenez rendez-vous en ligne</h1>
        <p>Consultez les praticiens, repérez leur cabinet sur la carte de Tunisie et recevez vos rappels avant chaque consultation.</p>
        <?php require __DIR__ . '/_search_bar.php'; ?>
    </div>
</section>

<section class="shell section" aria-label="Services médicaux">
    <div class="services">
        <?php foreach ($specialties as $s): ?>
            <a class="service" href="index.php?action=grv_doctors&amp;specialty=<?= h(rawurlencode($s)) ?>">
                <span class="step"><span class="ico"><?= icon(specialty_icon($s), 24) ?></span></span>
                <h3><?= h($s) ?></h3>
                <span class="muted">Voir les médecins</span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="shell section">
    <div class="section-head"><h2>Nos médecins</h2><a href="index.php?action=grv_doctors">Voir tous les médecins</a></div>
    <?php if ($directory === []): ?>
        <div class="empty">Aucun médecin n'est encore enregistré.</div>
    <?php else: $all = $directory; $directory = array_slice($directory, 0, 4); require __DIR__ . '/_doctor_cards.php'; $directory = $all; endif; ?>
</section>

<section class="shell section" style="padding-bottom:64px;">
    <div class="section-head"><h2>Votre rendez-vous en trois étapes</h2></div>
    <div class="steps">
        <div class="card step"><span class="ico"><?= icon('search', 24) ?></span><h3>Cherchez</h3><p class="muted">Par nom, spécialité ou gouvernorat.</p></div>
        <div class="card step"><span class="ico"><?= icon('calendar', 24) ?></span><h3>Réservez</h3><p class="muted">Choisissez la date, l'heure et indiquez le motif.</p></div>
        <div class="card step"><span class="ico"><?= icon('bell', 24) ?></span><h3>Soyez prévenu</h3><p class="muted">Ajoutez des rappels ponctuels, quotidiens ou hebdomadaires.</p></div>
    </div>
</section>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
