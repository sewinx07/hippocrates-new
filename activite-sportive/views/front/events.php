<?php
declare(strict_types=1);

/**
 * Liste des événements sportifs (Front Office).
 */
function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$events = $events ?? [];
$sports = $sports ?? [];
$myRegistrations = $myRegistrations ?? [];
$registeredEventIds = $registeredEventIds ?? [];
$sportFilter = $sportFilter ?? 0;
$errors = $errors ?? [];
$success = $success ?? '';

ob_start();
?>
<?php if ($success !== ''): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="error-list"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<div class="card-header" style="margin-bottom:18px;">
    <div>
        <h1>Événements sportifs</h1>
        <p class="muted">Inscrivez-vous aux prochains événements et bougez avec la communauté Hippocrates.</p>
    </div>
    <a class="btn btn-outline" href="index.php?action=mod6_dashboard">Retour au tableau de bord</a>
</div>

<div class="card" style="margin-bottom:20px;">
    <form method="get" action="index.php" class="grid grid-3" style="align-items:end;">
        <input type="hidden" name="action" value="mod6_events">
        <div class="field" style="margin:0;">
            <label for="sport_id">Filtrer par sport</label>
            <select id="sport_id" name="sport_id">
                <option value="0">Tous les sports</option>
                <?php foreach ($sports as $s): ?>
                    <option value="<?= h($s->getId()) ?>" <?= (int)$sportFilter === (int)$s->getId() ? 'selected' : '' ?>><?= h($s->getName()) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="btn-row" style="margin:0;">
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <a class="btn btn-outline" href="index.php?action=mod6_events">Réinitialiser</a>
        </div>
    </form>
</div>

<div class="grid grid-2">
    <div>
        <h2 style="margin-bottom:12px;">Prochains événements</h2>
        <?php if (empty($events)): ?>
            <div class="card empty-state"><p class="muted">Aucun événement à venir pour le moment.</p></div>
        <?php else: ?>
            <div class="grid" style="gap:16px;">
                <?php foreach ($events as $ev): ?>
                    <?php
                        $isFull = $ev->getAvailablePlaces() <= 0;
                        $isRegistered = in_array((int)$ev->getId(), $registeredEventIds, true);
                        $isPast = $ev->isPast();
                        $closed = $ev->getEventStatus() !== 'open';
                    ?>
                    <article class="card">
                        <div style="display:flex; justify-content:space-between; gap:10px; align-items:flex-start; flex-wrap:wrap;">
                            <div>
                                <span class="badge" style="background:#E8F5F2;color:#0B3C49;"><?= h($ev->getSportName()) ?></span>
                                <?php if ($closed): ?><span class="badge" style="background:#fce8e8;color:#a33;"><?= $ev->getEventStatus() === 'cancelled' ? 'Annulé' : 'Fermé' ?></span><?php endif; ?>
                                <?php if ($isPast): ?><span class="badge" style="background:#eee;color:#555;">Passé</span><?php endif; ?>
                                <h3 style="margin:10px 0 6px;"><?= h($ev->getTitle()) ?></h3>
                            </div>
                            <div class="muted" style="font-size:.9rem; text-align:right;">
                                <?= h(date('d/m/Y H:i', strtotime($ev->getEventDate()))) ?>
                            </div>
                        </div>
                        <p class="muted" style="margin:0 0 10px;"><?= h(mb_strimwidth($ev->getDescription(), 0, 140, '...')) ?></p>
                        <p style="margin:0 0 6px;"><strong>Lieu :</strong> <?= h($ev->getLocation()) ?></p>
                        <p style="margin:0 0 14px;">
                            <strong>Places :</strong>
                            <?= h($ev->getRegisteredCount()) ?> / <?= h($ev->getMaxParticipants()) ?>
                            <?php if ($isFull): ?><span class="badge" style="background:#fff3cd;color:#7a5a00;">Complet</span>
                            <?php else: ?><span class="badge" style="background:#e6f7f3;color:#0B3C49;"><?= h($ev->getAvailablePlaces()) ?> dispo</span><?php endif; ?>
                        </p>
                        <div class="btn-row">
                            <a class="btn btn-sm btn-outline" href="index.php?action=mod6_event_details&id=<?= h($ev->getId()) ?>">Détails</a>
                            <?php if ($isRegistered): ?>
                                <form class="inline-form" method="post" action="index.php?action=mod6_cancel_registration">
                                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                    <input type="hidden" name="event_id" value="<?= h($ev->getId()) ?>">
                                    <input type="hidden" name="redirect" value="mod6_events">
                                    <button type="submit" class="btn btn-sm btn-danger">Annuler mon inscription</button>
                                </form>
                            <?php elseif (!$isFull && !$isPast && !$closed): ?>
                                <form class="inline-form" method="post" action="index.php?action=mod6_register_event">
                                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                    <input type="hidden" name="event_id" value="<?= h($ev->getId()) ?>">
                                    <button type="submit" class="btn btn-sm btn-primary">S'inscrire</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div>
        <h2 style="margin-bottom:12px;">Mes inscriptions</h2>
        <div class="card">
            <?php if (empty($myRegistrations)): ?>
                <p class="muted" style="margin:0;">Vous n'êtes inscrit à aucun événement.</p>
            <?php else: ?>
                <ul style="list-style:none; padding:0; margin:0;">
                    <?php foreach ($myRegistrations as $r): ?>
                        <li style="padding:12px 0; border-bottom:1px solid #e9eef2;">
                            <div style="display:flex; justify-content:space-between; gap:10px; align-items:flex-start;">
                                <div>
                                    <strong><?= h($r['title']) ?></strong>
                                    <div class="muted" style="font-size:.88rem;"><?= h($r['sport_name']) ?> · <?= h(date('d/m/Y H:i', strtotime((string)$r['event_date']))) ?></div>
                                    <div class="muted" style="font-size:.85rem;"><?= h($r['location']) ?></div>
                                </div>
                                <a class="btn btn-sm btn-outline" href="index.php?action=mod6_event_details&id=<?= h($r['id']) ?>">Voir</a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
