<?php
declare(strict_types=1);

/**
 * Suivi des activités personnelles (Front Office).
 */
function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$activities = $activities ?? [];
$stats = $stats ?? ['total_sessions' => 0, 'total_minutes' => 0, 'most_practiced' => 'Aucun', 'by_sport' => []];
$sports = $sports ?? [];
$editActivity = $editActivity ?? null;
$errors = $errors ?? [];
$success = $success ?? '';
$old = $old ?? [];

$editing = $editActivity !== null;
$formAction = $editing ? 'mod6_edit_activity' : 'mod6_add_activity';
$val = function(string $key, mixed $default = '') use ($old, $editActivity, $editing): string {
    if (isset($old[$key])) return (string)$old[$key];
    if ($editing && $editActivity !== null) {
        return match($key) {
            'sport_id' => (string)$editActivity->getSportId(),
            'activity_date' => (string)$editActivity->getActivityDate(),
            'duration_minutes' => (string)$editActivity->getDurationMinutes(),
            'distance_km' => $editActivity->getDistanceKm() === null ? '' : (string)$editActivity->getDistanceKm(),
            'intensity' => (string)$editActivity->getIntensity(),
            'personal_notes' => (string)($editActivity->getPersonalNotes() ?? ''),
            default => (string)$default,
        };
    }
    return (string)$default;
};

ob_start();
?>
<?php if ($success !== ''): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="error-list"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<div class="card-header" style="margin-bottom:18px;">
    <div>
        <h1>Mes activités sportives</h1>
        <p class="muted">Enregistrez vos séances, suivez votre historique et visualisez vos progrès.</p>
    </div>
    <div class="btn-row"><a class="btn btn-outline" href="index.php?action=mod6_export">Exporter en CSV</a>
    <a class="btn btn-outline" href="index.php?action=mod6_dashboard">Tableau de bord</a></div>
</div>

<div class="grid grid-3" style="margin-bottom:22px;">
    <div class="stat-card petrol">
        <div class="stat-label">Nombre de séances</div>
        <div class="stat-value"><?= h($stats['total_sessions']) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Temps total (min)</div>
        <div class="stat-value"><?= h($stats['total_minutes']) ?></div>
    </div>
    <div class="stat-card anthracite">
        <div class="stat-label">Sport le plus pratiqué</div>
        <div class="stat-value" style="font-size:1.4rem; line-height:1.2;"><?= h($stats['most_practiced']) ?></div>
    </div>
</div>

<div class="grid grid-2" style="margin-bottom:22px;">
    <div class="card">
        <div class="card-header">
            <h2><?= $editing ? 'Modifier une séance' : 'Ajouter une séance' ?></h2>
            <?php if ($editing): ?><a class="btn btn-sm btn-outline" href="index.php?action=mod6_my_activities">Annuler</a><?php endif; ?>
        </div>
        <form id="activityForm" method="post" action="index.php?action=<?= h($formAction) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <?php if ($editing): ?><input type="hidden" name="id" value="<?= h($editActivity->getId()) ?>"><?php endif; ?>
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
                <div class="form-row">
                    <div class="field">
                        <label for="activity_date">Date</label>
                        <input type="date" id="activity_date" name="activity_date" value="<?= h($val('activity_date')) ?>" max="<?= h(date('Y-m-d')) ?>" required>
                        <span class="field-error" id="err-date"></span>
                    </div>
                    <div class="field">
                        <label for="duration_minutes">Durée (minutes)</label>
                        <input type="number" id="duration_minutes" name="duration_minutes" min="1" max="1440" value="<?= h($val('duration_minutes')) ?>" required>
                        <span class="field-error" id="err-duration"></span>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="distance_km">Distance (km, optionnel)</label>
                        <input type="number" id="distance_km" name="distance_km" min="0" max="1000" step="0.01" value="<?= h($val('distance_km')) ?>" placeholder="Ex: 5.2">
                        <span class="field-error" id="err-distance"></span>
                    </div>
                    <div class="field">
                        <label for="intensity">Intensité</label>
                        <select id="intensity" name="intensity" required>
                            <option value="low" <?= $val('intensity', 'medium') === 'low' ? 'selected' : '' ?>>Faible</option>
                            <option value="medium" <?= $val('intensity', 'medium') === 'medium' ? 'selected' : '' ?>>Moyenne</option>
                            <option value="high" <?= $val('intensity', 'medium') === 'high' ? 'selected' : '' ?>>Élevée</option>
                        </select>
                        <span class="field-error" id="err-intensity"></span>
                    </div>
                </div>
                <div class="field">
                    <label for="personal_notes">Notes personnelles (optionnel)</label>
                    <textarea id="personal_notes" name="personal_notes" maxlength="1000" placeholder="Comment s'est passée votre séance ?"><?= h($val('personal_notes')) ?></textarea>
                    <span class="field-error" id="err-notes"></span>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary"><?= $editing ? 'Enregistrer les modifications' : 'Ajouter la séance' ?></button>
                    <?php if ($editing): ?><a class="btn btn-outline" href="index.php?action=mod6_my_activities">Annuler</a><?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div>
    <?php require __DIR__ . '/_weekly_goal.php'; ?>
    <div class="card">
        <div class="card-header">
            <h2>Répartition par sport</h2>
            <span class="badge">Statistiques</span>
        </div>
        <?php if (empty($stats['by_sport'])): ?>
            <p class="muted">Aucune donnee pour le moment. Ajoutez votre première séance.</p>
        <?php else: ?>
            <?php
                $max = 0;
                foreach ($stats['by_sport'] as $row) { $max = max($max, (int)$row['total']); }
                foreach ($stats['by_sport'] as $row):
                    $pct = $max > 0 ? (int)round(((int)$row['total'] / $max) * 100) : 0;
            ?>
                <div style="margin-bottom:14px;">
                    <div style="display:flex; justify-content:space-between; font-size:.92rem; margin-bottom:4px;">
                        <strong><?= h($row['name']) ?></strong>
                        <span class="muted"><?= h($row['total']) ?> séance(s) · <?= h($row['minutes']) ?> min</span>
                    </div>
                    <div style="background:#E8F5F2; border-radius:999px; height:12px; overflow:hidden;">
                        <div style="width:<?= $pct ?>%; height:100%; background:linear-gradient(90deg,#1B998B,#0B3C49);"></div>
                    </div>
                </div>
            <?php endforeach; ?>
            <div class="divider"></div>
            <p class="muted" style="margin:0;">Total cumulé : <strong><?= h($stats['total_minutes']) ?></strong> minutes d'entraînement.</p>
        <?php endif; ?>
    </div>
</div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Historique de mes séances</h2>
        <span class="badge"><?= h(count($activities)) ?> séance(s)</span>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Sport</th>
                    <th>Durée</th>
                    <th>Distance</th>
                    <th>Intensité</th>
                    <th>Calories</th>
                    <th>Notes</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($activities)): ?>
                    <tr><td colspan="8" class="text-center muted">Aucune séance enregistrée.</td></tr>
                <?php else: ?>
                    <?php foreach ($activities as $a): ?>
                        <?php
                            $intensityLabel = match($a->getIntensity()) { 'low' => 'Faible', 'medium' => 'Moyenne', 'high' => 'Élevée', default => $a->getIntensity() };
                        ?>
                        <tr>
                            <td><?= h(date('d/m/Y', strtotime($a->getActivityDate()))) ?></td>
                            <td><strong><?= h($a->getSportName()) ?></strong></td>
                            <td><?= h($a->getDurationMinutes()) ?> min</td>
                            <td><?= $a->getDistanceKm() !== null ? h(number_format($a->getDistanceKm(), 2, ',', ' ')) . ' km' : '—' ?></td>
                            <td><span class="badge"><?= h($intensityLabel) ?></span></td>
                            <td><?= h($a->getCalories()) ?> kcal</td>
                            <td><?= h(mb_strimwidth((string)($a->getPersonalNotes() ?? ''), 0, 40, '...')) ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-sm btn-outline" href="index.php?action=mod6_my_activities&edit=<?= h($a->getId()) ?>">Modifier</a>
                                    <form class="inline-form" method="post" action="index.php?action=mod6_delete_activity" onsubmit="return confirm('Supprimer cette séance ?');">
                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= h($a->getId()) ?>">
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
    var form = document.getElementById('activityForm');
    if (!form) return;
    form.addEventListener('submit', function (e) {
        var ok = true;
        function err(id, msg) { var el = document.getElementById(id); if (el) el.textContent = msg; if (msg) ok = false; }
        var sport = form.elements['sport_id'].value;
        var date = form.elements['activity_date'].value;
        var duration = parseInt(form.elements['duration_minutes'].value, 10);
        var distanceRaw = form.elements['distance_km'].value.trim();
        var notes = form.elements['personal_notes'].value;
        err('err-sport', sport ? '' : 'Veuillez choisir un sport.');
        err('err-date', date ? '' : 'La date est obligatoire.');
        if (date && date > new Date().toISOString().slice(0,10)) { err('err-date', 'La date ne peut pas être dans le futur.'); }
        err('err-duration', (!duration || duration < 1 || duration > 1440) ? 'Durée entre 1 et 1440 minutes.' : '');
        if (distanceRaw !== '') {
            var d = Number(distanceRaw);
            err('err-distance', (isNaN(d) || d < 0 || d > 1000) ? 'Distance entre 0 et 1000 km.' : '');
        } else { err('err-distance', ''); }
        err('err-notes', notes.length > 1000 ? '1000 caractères maximum.' : '');
        if (!ok) e.preventDefault();
    });
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
