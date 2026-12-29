<?php
declare(strict_types=1);

/**
 * Back Office / Espace pro : Gestion des activités sportives (CRUD).
 */
function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$sports = $sports ?? [];
$errors = $errors ?? [];
$success = $success ?? '';
$old = $old ?? [];
$currentRole = $currentRole ?? ($_SESSION['role'] ?? '');

function diffLabel(string $d): string {
    return match($d) { 'beginner' => 'Débutant', 'intermediate' => 'Intermédiaire', 'advanced' => 'Avancé', default => $d };
}
function catLabel(string $c): string {
    return match($c) { 'indoor' => 'Intérieur', 'outdoor' => 'Extérieur', default => $c };
}

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editSport = null;
foreach ($sports as $s) { if ((int)$s->getId() === $editId) { $editSport = $s; break; } }
$editing = $editSport !== null;
$val = function(string $k, string $def = '') use ($old, $editSport, $editing): string {
    if (isset($old[$k])) return (string)$old[$k];
    if ($editing && $editSport) {
        return match($k) {
            'name' => $editSport->getName(),
            'description' => $editSport->getDescription(),
            'category' => $editSport->getCategory(),
            'difficulty_level' => $editSport->getDifficultyLevel(),
            'required_equipment' => $editSport->getRequiredEquipment(),
            'met' => (string)$editSport->getMet(),
            'image' => (string)($editSport->getImage() ?? ''),
            default => $def,
        };
    }
    return $def;
};

ob_start();
?>
<?php if ($success !== ''): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="error-list"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2><?= $editing ? 'Modifier une activité sportive' : 'Ajouter une activité sportive' ?></h2>
            <?php if ($editing): ?><a class="btn btn-sm btn-outline" href="index.php?action=mod6_admin_sports">Annuler</a><?php endif; ?>
        </div>
        <form id="sportForm" method="post" action="index.php?action=<?= $editing ? 'mod6_sport_update' : 'mod6_sport_create' ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <?php if ($editing): ?><input type="hidden" name="id" value="<?= h($editSport->getId()) ?>"><?php endif; ?>
            <div class="form-grid">
                <div class="field">
                    <label for="name">Nom du sport</label>
                    <input type="text" id="name" name="name" value="<?= h($val('name')) ?>" required maxlength="120">
                    <span class="field-error" id="err-name"></span>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="category">Catégorie</label>
                        <select id="category" name="category" required>
                            <option value="outdoor" <?= $val('category', 'outdoor') === 'outdoor' ? 'selected' : '' ?>>Extérieur</option>
                            <option value="indoor" <?= $val('category') === 'indoor' ? 'selected' : '' ?>>Intérieur</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="difficulty_level">Niveau</label>
                        <select id="difficulty_level" name="difficulty_level" required>
                            <option value="beginner" <?= $val('difficulty_level', 'beginner') === 'beginner' ? 'selected' : '' ?>>Débutant</option>
                            <option value="intermediate" <?= $val('difficulty_level') === 'intermediate' ? 'selected' : '' ?>>Intermédiaire</option>
                            <option value="advanced" <?= $val('difficulty_level') === 'advanced' ? 'selected' : '' ?>>Avancé</option>
                        </select>
                    </div>
                </div>
                <div class="field">
                    <label for="required_equipment">Équipement requis</label>
                    <input type="text" id="required_equipment" name="required_equipment" value="<?= h($val('required_equipment')) ?>" maxlength="255" placeholder="Ex: Ballon, chaussures...">
                </div>
                <div class="field">
                    <label for="met">Coût énergétique (MET)</label>
                    <input type="number" id="met" name="met" min="1" max="20" step="0.1" value="<?= h($val('met', '5')) ?>">
                    <span class="hint">Yoga : 2,5. Marche rapide : 4. Course : 8. Sert à estimer les calories.</span>
                </div>
                <div class="field">
                    <label for="image">Image (optionnel)</label>
                    <input type="text" id="image" name="image" value="<?= h($val('image')) ?>" maxlength="500" placeholder="https://... ou assets/images/nom.jpg">
                    <span class="field-error" id="err-image"></span>
                </div>
                <div class="field">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" required minlength="10"><?= h($val('description')) ?></textarea>
                    <span class="field-error" id="err-description"></span>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary"><?= $editing ? 'Mettre à jour' : 'Ajouter le sport' ?></button>
                    <?php if ($editing): ?><a class="btn btn-outline" href="index.php?action=mod6_admin_sports">Annuler</a><?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><h2>Aperçu</h2><span class="badge">Catalogue</span></div>
        <p class="muted">Gérez le catalogue des sports proposés sur Hippocrates. Les utilisateurs peuvent consulter ces activités, les filtrer et s'inscrire aux événements associés.</p>
        <ul>
            <li>Image : une adresse https:// ou un fichier placé dans assets/images.</li>
            <li>La suppression d'un sport supprime aussi ses événements.</li>
            <li>Les séances personnelles liées à un sport sont protégées (suppression du sport bloquée si des séances existent).</li>
        </ul>
        <div class="alert alert-info" style="margin-top:12px;">Total : <strong><?= h(count($sports)) ?></strong> activité(s) sportive(s).</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Liste des activités sportives</h2>
        <span class="badge"><?= h(count($sports)) ?></span>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr><th>ID</th><th>Image</th><th>Nom</th><th>Catégorie</th><th>Niveau</th><th>Équipement</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if (empty($sports)): ?>
                    <tr><td colspan="7" class="text-center muted">Aucune activité sportive.</td></tr>
                <?php else: ?>
                    <?php foreach ($sports as $s): ?>
                        <tr>
                            <td>#<?= h($s->getId()) ?></td>
                            <td>
                                <?php if ($s->getImage()): ?>
                                    <img src="<?= h($s->getImage()) ?>" alt="" style="width:56px;height:40px;object-fit:cover;border-radius:6px;">
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= h($s->getName()) ?></strong><br><span class="muted" style="font-size:.82rem;"><?= h(mb_strimwidth($s->getDescription(), 0, 60, '...')) ?></span></td>
                            <td><?= h(catLabel($s->getCategory())) ?></td>
                            <td><?= h(diffLabel($s->getDifficultyLevel())) ?></td>
                            <td><?= h(mb_strimwidth($s->getRequiredEquipment(), 0, 35, '...')) ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-sm btn-outline" href="index.php?action=mod6_admin_sports&edit=<?= h($s->getId()) ?>">Modifier</a>
                                    <form class="inline-form" method="post" action="index.php?action=mod6_sport_delete" onsubmit="return confirm('Supprimer ce sport ? Les événements associés seront aussi supprimés.');">
                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= h($s->getId()) ?>">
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
    var form = document.getElementById('sportForm');
    if (!form) return;
    form.addEventListener('submit', function (e) {
        var ok = true;
        function err(id, msg) { var el = document.getElementById(id); if (el) el.textContent = msg; if (msg) ok = false; }
        var name = form.elements['name'].value.trim();
        var desc = form.elements['description'].value.trim();
        var image = form.elements['image'].value.trim();
        err('err-name', name.length < 2 ? 'Nom obligatoire (min 2 caractères).' : '');
        err('err-description', desc.length < 10 ? 'Description obligatoire (min 10 caractères).' : '');
        if (image) {
            err('err-image', /^(https:\/\/\S+|assets\/images\/[\w-]+\.(jpg|png|webp))$/.test(image) ? '' : 'Adresse https:// ou fichier de assets/images attendu.');
        } else { err('err-image', ''); }
        if (!ok) e.preventDefault();
    });
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_back.php';
