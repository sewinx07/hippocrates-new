<?php
declare(strict_types=1);

/**
 * Back Office / Espace pro : Gestion des événements sportifs.
 */
function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$events = $events ?? [];
$sports = $sports ?? [];
$participantsEvent = $participantsEvent ?? null;
$participants = $participants ?? [];
$errors = $errors ?? [];
$success = $success ?? '';
$old = $old ?? [];
$currentRole = $currentRole ?? ($_SESSION['role'] ?? '');

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editEvent = null;
foreach ($events as $ev) { if ((int)$ev->getId() === $editId) { $editEvent = $ev; break; } }
$editing = $editEvent !== null;

$val = function(string $k, string $def = '') use ($old, $editEvent, $editing): string {
    if (isset($old[$k])) return (string)$old[$k];
    if ($editing && $editEvent) {
        return match($k) {
            'sport_id' => (string)$editEvent->getSportId(),
            'title' => $editEvent->getTitle(),
            'description' => $editEvent->getDescription(),
            'location' => $editEvent->getLocation(),
            'event_date' => date('Y-m-d\TH:i', strtotime($editEvent->getEventDate())),
            'max_participants' => (string)$editEvent->getMaxParticipants(),
            'event_status' => $editEvent->getEventStatus(),
            default => $def,
        };
    }
    return $def;
};

function statusLabel(string $s): string {
    return match($s) { 'open' => 'Ouvert', 'closed' => 'Fermé', 'cancelled' => 'Annulé', default => $s };
}

ob_start();
?>
<?php if ($success !== ''): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="error-list"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2><?= $editing ? 'Modifier un événement' : 'Créer un événement sportif' ?></h2>
            <?php if ($editing): ?><a class="btn btn-sm btn-outline" href="index.php?action=mod6_admin_events">Annuler</a><?php endif; ?>
        </div>
        <form id="eventForm" method="post" action="index.php?action=<?= $editing ? 'mod6_event_update' : 'mod6_event_create' ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <?php if ($editing): ?><input type="hidden" name="id" value="<?= h($editEvent->getId()) ?>"><?php endif; ?>
            <div class="form-grid">
                <div class="field">
                    <label for="sport_id">Sport</label>
                    <select id="sport_id" name="sport_id" required>
                        <option value="">-- Choisir un sport --</option>
                        <?php foreach ($sports as $s): ?>
                            <option value="<?= h($s->getId()) ?>" <?= $val('sport_id') === (string)$s->getId() ? 'selected' : '' ?>><?= h($s->getName()) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-error" id="err-sport"></span>
                </div>
                <div class="field">
                    <label for="title">Titre de l'événement</label>
                    <input type="text" id="title" name="title" value="<?= h($val('title')) ?>" maxlength="150" required>
                    <span class="field-error" id="err-title"></span>
                </div>
                <div class="field">
                    <label for="location">Lieu</label>
                    <input type="text" id="location" name="location" value="<?= h($val('location')) ?>" maxlength="180" required>
                    <span class="field-error" id="err-location"></span>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="event_date">Date et heure</label>
                        <input type="datetime-local" id="event_date" name="event_date" value="<?= h($val('event_date')) ?>" required>
                        <span class="field-error" id="err-date"></span>
                    </div>
                    <div class="field">
                        <label for="max_participants">Participants max</label>
                        <input type="number" id="max_participants" name="max_participants" min="1" max="500" value="<?= h($val('max_participants', '10')) ?>" required>
                        <span class="field-error" id="err-max"></span>
                    </div>
                </div>
                <div class="field">
                    <label for="event_status">Statut</label>
                    <select id="event_status" name="event_status">
                        <option value="open" <?= $val('event_status', 'open') === 'open' ? 'selected' : '' ?>>Ouvert</option>
                        <option value="closed" <?= $val('event_status') === 'closed' ? 'selected' : '' ?>>Fermé</option>
                        <option value="cancelled" <?= $val('event_status') === 'cancelled' ? 'selected' : '' ?>>Annulé</option>
                    </select>
                </div>
                <div class="field">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" required minlength="10"><?= h($val('description')) ?></textarea>
                    <span class="field-error" id="err-description"></span>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary"><?= $editing ? 'Mettre à jour' : 'Créer l’événement' ?></button>
                    <?php if ($editing): ?><a class="btn btn-outline" href="index.php?action=mod6_admin_events">Annuler</a><?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Participants inscrits</h2>
            <?php if ($participantsEvent): ?><span class="badge"><?= h(count($participants)) ?></span><?php endif; ?>
        </div>
        <?php if (!$participantsEvent): ?>
            <p class="muted">Sélectionnez "Participants" sur un événement pour voir et gérer les inscriptions.</p>
        <?php else: ?>
            <p><strong>Événement :</strong> <?= h($participantsEvent->getTitle()) ?></p>
            <p class="muted" style="margin-top:-6px;"><?= h($participantsEvent->getSportName()) ?> · <?= h(date('d/m/Y H:i', strtotime($participantsEvent->getEventDate()))) ?></p>
            <p><strong>Places :</strong> <?= h($participantsEvent->getRegisteredCount()) ?> / <?= h($participantsEvent->getMaxParticipants()) ?></p>
            <div class="divider"></div>
            <?php if (empty($participants)): ?>
                <p class="muted">Aucun participant inscrit.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead><tr><th>Utilisateur</th><th>Email</th><th>Inscrit le</th><th>Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($participants as $p): ?>
                            <tr>
                                <td><?= h($p->getUsername()) ?></td>
                                <td><?= h($p->getEmail()) ?></td>
                                <td><?= h(date('d/m/Y H:i', strtotime($p->getRegisteredAt()))) ?></td>
                                <td>
                                    <form class="inline-form" method="post" action="index.php?action=mod6_admin_cancel_registration" onsubmit="return confirm('Retirer ce participant de l’événement ?');">
                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                        <input type="hidden" name="event_id" value="<?= h($participantsEvent->getId()) ?>">
                                        <input type="hidden" name="user_id" value="<?= h($p->getUserId()) ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Retirer</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Liste des événements</h2>
        <span class="badge"><?= h(count($events)) ?></span>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr><th>ID</th><th>Titre</th><th>Sport</th><th>Date</th><th>Lieu</th><th>Places</th><th>Statut</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if (empty($events)): ?>
                    <tr><td colspan="8" class="text-center muted">Aucun événement.</td></tr>
                <?php else: ?>
                    <?php foreach ($events as $ev): ?>
                        <?php $isPast = $ev->isPast(); ?>
                        <tr>
                            <td>#<?= h($ev->getId()) ?></td>
                            <td><strong><?= h($ev->getTitle()) ?></strong></td>
                            <td><?= h($ev->getSportName()) ?></td>
                            <td><?= h(date('d/m/Y H:i', strtotime($ev->getEventDate()))) ?><?php if ($isPast): ?> <span class="badge" style="background:#eee;color:#555;">Passé</span><?php endif; ?></td>
                            <td><?= h($ev->getLocation()) ?></td>
                            <td><?= h($ev->getRegisteredCount()) ?> / <?= h($ev->getMaxParticipants()) ?></td>
                            <td><span class="badge" style="<?= $ev->getEventStatus() === 'open' ? 'background:#e6f7f3;color:#0B3C49;' : ($ev->getEventStatus() === 'cancelled' ? 'background:#fce8e8;color:#a33;' : 'background:#eee;color:#555;') ?>"><?= h(statusLabel($ev->getEventStatus())) ?></span></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-sm btn-outline" href="index.php?action=mod6_admin_events&participants=<?= h($ev->getId()) ?>">Participants</a>
                                    <a class="btn btn-sm btn-outline" href="index.php?action=mod6_admin_events&edit=<?= h($ev->getId()) ?>">Modifier</a>
                                    <form class="inline-form" method="post" action="index.php?action=mod6_event_delete" onsubmit="return confirm('Supprimer cet événement ? Les inscriptions seront aussi supprimées.');">
                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= h($ev->getId()) ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('eventForm');
    if (!form) return;
    form.addEventListener('submit', function (e) {
        var ok = true;
        function err(id, msg) { var el = document.getElementById(id); if (el) el.textContent = msg; if (msg) ok = false; }
        var sport = form.elements['sport_id'].value;
        var title = form.elements['title'].value.trim();
        var location = form.elements['location'].value.trim();
        var date = form.elements['event_date'].value;
        var max = parseInt(form.elements['max_participants'].value, 10);
        var desc = form.elements['description'].value.trim();
        err('err-sport', sport ? '' : 'Veuillez choisir un sport.');
        err('err-title', title.length < 3 ? 'Titre obligatoire (min 3 caractères).' : '');
        err('err-location', location.length < 3 ? 'Lieu obligatoire (min 3 caractères).' : '');
        err('err-date', date ? '' : 'Date obligatoire.');
        err('err-max', (!max || max < 1 || max > 500) ? 'Nombre entre 1 et 500.' : '');
        err('err-description', desc.length < 10 ? 'Description obligatoire (min 10 caractères).' : '');
        if (!ok) e.preventDefault();
    });
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_back.php';
