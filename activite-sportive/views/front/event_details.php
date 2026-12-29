<?php
declare(strict_types=1);

/**
 * Détails d'un événement sportif (Front Office).
 */
function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$event = $event ?? null;
$isRegistered = $isRegistered ?? false;
$participants = $participants ?? [];
$errors = $errors ?? [];
$success = $success ?? '';
$currentRole = $currentRole ?? ($_SESSION['role'] ?? '');

if ($event === null) {
    echo '<div class="alert alert-danger">Événement introuvable.</div>';
    return;
}

$isFull = $event->getAvailablePlaces() <= 0;
$isPast = $event->isPast();
$closed = $event->getEventStatus() !== 'open';
$canRegister = !$isRegistered && !$isFull && !$isPast && !$closed;

ob_start();
?>
<?php if ($success !== ''): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="error-list"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<div class="card-header" style="margin-bottom:18px;">
    <div>
        <p class="muted" style="margin:0 0 6px;"><a href="index.php?action=mod6_events">&larr; Retour aux événements</a></p>
        <h1 style="margin:0;"><?= h($event->getTitle()) ?></h1>
    </div>
    <span class="badge" style="background:#E8F5F2;color:#0B3C49; font-size:.95rem;"><?= h($event->getSportName()) ?></span>
</div>

<div class="grid grid-2">
    <div class="card">
        <h2>Informations de l'événement</h2>
        <table class="data-table">
            <tbody>
                <tr><th>Sport</th><td><?= h($event->getSportName()) ?></td></tr>
                <tr><th>Date</th><td><?= h(date('d/m/Y H:i', strtotime($event->getEventDate()))) ?></td></tr>
                <tr><th>Lieu</th><td><?= h($event->getLocation()) ?></td></tr>
                <tr><th>Statut</th><td>
                    <?php if ($closed): ?>
                        <span class="badge" style="background:#fce8e8;color:#a33;"><?= h($event->getEventStatus() === 'cancelled' ? 'Annulé' : 'Fermé') ?></span>
                    <?php elseif ($isPast): ?>
                        <span class="badge" style="background:#eee;color:#555;">Passé</span>
                    <?php else: ?>
                        <span class="badge" style="background:#e6f7f3;color:#0B3C49;">Ouvert</span>
                    <?php endif; ?>
                </td></tr>
                <tr><th>Participants</th><td><?= h($event->getRegisteredCount()) ?> / <?= h($event->getMaxParticipants()) ?></td></tr>
                <tr><th>Places disponibles</th><td>
                    <?php if ($isFull): ?>
                        <strong style="color:#a33;">Complet</strong>
                    <?php else: ?>
                        <strong style="color:#1B998B;"><?= h($event->getAvailablePlaces()) ?></strong>
                    <?php endif; ?>
                </td></tr>
            </tbody>
        </table>
        <div class="divider"></div>
        <h3>Description</h3>
        <p class="article-body"><?= nl2br(h($event->getDescription())) ?></p>

        <div class="btn-row" style="margin-top:18px;">
            <?php if ($isRegistered): ?>
                <div class="alert alert-success" style="margin:0;">Vous êtes inscrit à cet événement.</div>
                <form class="inline-form" method="post" action="index.php?action=mod6_cancel_registration" onsubmit="return confirm('Annuler votre inscription à cet événement ?');">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="event_id" value="<?= h($event->getId()) ?>">
                    <input type="hidden" name="redirect" value="mod6_event_details">
                    <button type="submit" class="btn btn-danger">Annuler mon inscription</button>
                </form>
            <?php elseif ($canRegister): ?>
                <form class="inline-form" method="post" action="index.php?action=mod6_register_event">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="event_id" value="<?= h($event->getId()) ?>">
                    <button type="submit" class="btn btn-primary">S'inscrire à l'événement</button>
                </form>
            <?php else: ?>
                <button class="btn btn-outline" disabled>
                    <?php
                        if ($closed) echo 'Inscriptions fermées';
                        elseif ($isPast) echo 'Événement passé';
                        elseif ($isFull) echo 'Événement complet';
                        else echo 'Inscription indisponible';
                    ?>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Participants inscrits</h2>
            <span class="badge"><?= h(count($participants)) ?></span>
        </div>
        <?php if (!Security::isAuthenticated()): ?>
            <p class="muted">Connectez-vous pour voir les participants.</p>
        <?php elseif (empty($participants)): ?>
            <p class="muted">Aucun participant pour le moment. Soyez le premier !</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Participant</th><th>Inscrit le</th></tr></thead>
                    <tbody>
                    <?php foreach ($participants as $p): ?>
                        <tr>
                            <td><?= h($p->getUsername()) ?></td>
                            <td><?= h(date('d/m/Y H:i', strtotime($p->getRegisteredAt()))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <p class="muted" style="margin-top:12px; font-size:.85rem;">Les informations de contact des participants sont visibles uniquement pour les administrateurs.</p>
    </div>
</div>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
