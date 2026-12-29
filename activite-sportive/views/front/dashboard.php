<?php
declare(strict_types=1);

/**
 * Dashboard Activité Sportive (Front Office).
 */
function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$stats = $stats ?? ['total_sessions' => 0, 'total_minutes' => 0, 'most_practiced' => 'Aucun', 'by_sport' => []];
$upcomingRegistered = $upcomingRegistered ?? [];
$availableSportsCount = $availableSportsCount ?? 0;
$upcomingCount = $upcomingCount ?? 0;
$sports = $sports ?? [];
$errors = $errors ?? [];
$success = $success ?? '';
$currentUsername = $currentUsername ?? ($_SESSION['username'] ?? '');

ob_start();
?>
<?php if ($success !== ''): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?>
    <div class="alert alert-danger"><ul class="error-list"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<section class="card sport-hero">
    <p style="margin:0 0 6px 0; opacity:.9; font-weight:600;">Bienvenue sur Hippocrates</p>
    <h1 style="margin:0 0 10px 0; color:#fff; font-size:2rem;">Bonjour, <?= h(Hippo::nomAffiche()) ?></h1>
    <p style="margin:0; max-width:720px; opacity:.95;">Suivez vos activités sportives, inscrivez-vous aux événements et restez motive chaque jour.</p>
</section>

<div class="grid grid-4" style="margin-bottom:22px;">
    <div class="stat-card petrol">
        <div class="stat-label">Séances totales</div>
        <div class="stat-value"><?= h($stats['total_sessions']) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Minutes d'entraînement</div>
        <div class="stat-value"><?= h($stats['total_minutes']) ?></div>
    </div>
    <div class="stat-card anthracite">
        <div class="stat-label">Événements à venir</div>
        <div class="stat-value"><?= h($upcomingCount) ?></div>
    </div>
    <div class="stat-card warning">
        <div class="stat-label">Sports disponibles</div>
        <div class="stat-value"><?= h($availableSportsCount) ?></div>
    </div>
</div>

<div class="grid grid-3" style="margin-bottom:22px;">
    <a class="card" href="index.php?action=mod6_sports" style="text-decoration:none; color:inherit; padding:24px; display:block;">
        <div class="icon-badge"><?= Hippo::icone('activity', 24) ?></div>
        <h2 style="margin:10px 0 6px;">Activités sportives</h2>
        <p class="muted" style="margin:0 0 14px;">Découvrez le catalogue des sports, filtrez par catégorie et niveau.</p>
        <span class="btn btn-primary btn-sm">Explorer</span>
    </a>
    <a class="card" href="index.php?action=mod6_events" style="text-decoration:none; color:inherit; padding:24px; display:block;">
        <div class="icon-badge"><?= Hippo::icone('calendar', 24) ?></div>
        <h2 style="margin:10px 0 6px;">Événements sportifs</h2>
        <p class="muted" style="margin:0 0 14px;">Consultez les prochains événements et inscrivez-vous en un clic.</p>
        <span class="btn btn-primary btn-sm">Voir les événements</span>
    </a>
    <a class="card" href="index.php?action=mod6_my_activities" style="text-decoration:none; color:inherit; padding:24px; display:block;">
        <div class="icon-badge"><?= Hippo::icone('chart', 24) ?></div>
        <h2 style="margin:10px 0 6px;">Suivi personnel</h2>
        <p class="muted" style="margin:0 0 14px;">Enregistrez vos séances et suivez vos progrès au fil du temps.</p>
        <span class="btn btn-primary btn-sm">Mon suivi</span>
    </a>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2>Mes prochains événements</h2>
            <a class="btn btn-sm btn-outline" href="index.php?action=mod6_events">Tout voir</a>
        </div>
        <?php if (empty($upcomingRegistered)): ?>
            <p class="muted">Vous n'êtes inscrit à aucun événement à venir.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Événement</th><th>Sport</th><th>Date</th><th>Lieu</th></tr></thead>
                    <tbody>
                    <?php foreach (array_slice($upcomingRegistered, 0, 5) as $ev): ?>
                        <tr>
                            <td><strong><?= h($ev['title']) ?></strong></td>
                            <td><?= h($ev['sport_name']) ?></td>
                            <td><?= h(date('d/m/Y H:i', strtotime((string)$ev['event_date']))) ?></td>
                            <td><?= h($ev['location']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <?php require __DIR__ . '/_weekly_goal.php'; ?>

    <div class="card">
        <div class="card-header">
            <h2>Mes statistiques</h2>
            <span class="badge">Personnel</span>
        </div>
        <p><strong>Sport le plus pratiqué :</strong> <span class="badge" style="background:#E8F5F2;color:#0B3C49;"><?= h($stats['most_practiced']) ?></span></p>
        <?php if (empty($stats['by_sport'])): ?>
            <p class="muted">Aucune séance enregistrée pour le moment. Commencez votre suivi !</p>
            <a class="btn btn-primary btn-sm" href="index.php?action=mod6_my_activities">Ajouter une séance</a>
        <?php else: ?>
            <div style="margin-top:14px;">
                <?php
                $max = 0;
                foreach ($stats['by_sport'] as $row) { $max = max($max, (int)$row['total']); }
                foreach (array_slice($stats['by_sport'], 0, 5) as $row):
                    $pct = $max > 0 ? (int)round(((int)$row['total'] / $max) * 100) : 0;
                ?>
                    <div style="margin-bottom:12px;">
                        <div style="display:flex; justify-content:space-between; font-size:.92rem; margin-bottom:4px;">
                            <span><?= h($row['name']) ?></span>
                            <span class="muted"><?= h($row['total']) ?> séance(s) · <?= h($row['minutes']) ?> min</span>
                        </div>
                        <div style="background:#E8F5F2; border-radius:999px; height:10px; overflow:hidden;">
                            <div style="width:<?= $pct ?>%; height:100%; background:linear-gradient(90deg,#1B998B,#0B3C49); border-radius:999px;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
