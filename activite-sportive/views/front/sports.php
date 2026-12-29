<?php
declare(strict_types=1);

/**
 * Catalogue des activités sportives (Front Office).
 */
function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$sports = $sports ?? [];
$search = $search ?? '';
$category = $category ?? '';
$difficulty = $difficulty ?? '';
$errors = $errors ?? [];
$success = $success ?? '';

function diffLabel(string $d): string {
    return match($d) { 'beginner' => 'Débutant', 'intermediate' => 'Intermédiaire', 'advanced' => 'Avancé', default => $d };
}
function catLabel(string $c): string {
    return match($c) { 'indoor' => 'Intérieur', 'outdoor' => 'Extérieur', default => $c };
}

ob_start();
?>
<?php if ($success !== ''): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><ul class="error-list"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<div class="card-header" style="margin-bottom:18px;">
    <div>
        <h1>Activités sportives</h1>
        <p class="muted">Découvrez les sports disponibles et choisissez l'activité qui vous convient.</p>
    </div>
    <a class="btn btn-outline" href="index.php?action=mod6_dashboard">Retour au tableau de bord</a>
</div>

<div class="card" style="margin-bottom:20px;">
    <form method="get" action="index.php" class="form-grid" style="align-items:end;">
        <input type="hidden" name="action" value="mod6_sports">
        <div class="grid grid-4" style="align-items:end;">
            <div class="field" style="margin:0;">
                <label for="q">Rechercher un sport</label>
                <input type="text" id="q" name="q" value="<?= h($search) ?>" placeholder="Ex. : yoga, natation">
            </div>
            <div class="field" style="margin:0;">
                <label for="category">Catégorie</label>
                <select id="category" name="category">
                    <option value="">Toutes</option>
                    <option value="indoor" <?= $category === 'indoor' ? 'selected' : '' ?>>Intérieur</option>
                    <option value="outdoor" <?= $category === 'outdoor' ? 'selected' : '' ?>>Extérieur</option>
                </select>
            </div>
            <div class="field" style="margin:0;">
                <label for="difficulty">Niveau</label>
                <select id="difficulty" name="difficulty">
                    <option value="">Tous</option>
                    <option value="beginner" <?= $difficulty === 'beginner' ? 'selected' : '' ?>>Débutant</option>
                    <option value="intermediate" <?= $difficulty === 'intermediate' ? 'selected' : '' ?>>Intermédiaire</option>
                    <option value="advanced" <?= $difficulty === 'advanced' ? 'selected' : '' ?>>Avancé</option>
                </select>
            </div>
            <div class="btn-row" style="margin:0;">
                <button type="submit" class="btn btn-primary">Filtrer</button>
                <a class="btn btn-outline" href="index.php?action=mod6_sports">Réinitialiser</a>
            </div>
        </div>
    </form>
</div>

<?php if (empty($sports)): ?>
    <div class="card empty-state">
        <div class="icon-badge"><?= Hippo::icone('search', 24) ?></div>
        <p>Aucun sport ne correspond à votre recherche.</p>
    </div>
<?php else: ?>
    <div class="grid grid-3">
        <?php foreach ($sports as $sport): ?>
            <article class="card" style="padding:0; overflow:hidden; display:flex; flex-direction:column;">
                <?php if ($sport->getImage()): ?>
                    <img src="<?= h($sport->getImage()) ?>" alt="<?= h($sport->getName()) ?>" style="width:100%; height:180px; object-fit:cover; display:block;">
                <?php else: ?>
                    <div style="width:100%; height:180px; background:linear-gradient(135deg,#E8F5F2,#cfe9e4); display:flex; align-items:center; justify-content:center; font-size:3rem; color:#1B998B;"><?= Hippo::icone('activity', 48) ?></div>
                <?php endif; ?>
                <div style="padding:18px; display:flex; flex-direction:column; gap:10px; flex:1;">
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <span class="badge" style="background:#E8F5F2;color:#0B3C49;"><?= h(catLabel($sport->getCategory())) ?></span>
                        <span class="badge"><?= h(diffLabel($sport->getDifficultyLevel())) ?></span>
                    </div>
                    <h2 style="margin:0; font-size:1.25rem;"><?= h($sport->getName()) ?></h2>
                    <p class="muted" style="margin:0;"><?= h(mb_strimwidth($sport->getDescription(), 0, 120, '...')) ?></p>
                    <p style="margin:0; font-size:.9rem;"><strong>Équipement :</strong> <?= h($sport->getRequiredEquipment() !== '' ? $sport->getRequiredEquipment() : 'Aucun') ?></p>
                    <details style="margin-top:auto;">
                        <summary class="btn btn-sm btn-outline" style="cursor:pointer; display:inline-block;">Voir détails</summary>
                        <div style="margin-top:12px; font-size:.95rem;">
                            <p style="margin:0 0 8px;"><strong>Description :</strong> <?= h($sport->getDescription()) ?></p>
                            <p style="margin:0 0 8px;"><strong>Catégorie :</strong> <?= h(catLabel($sport->getCategory())) ?></p>
                            <p style="margin:0 0 8px;"><strong>Niveau :</strong> <?= h(diffLabel($sport->getDifficultyLevel())) ?></p>
                            <p style="margin:0;"><strong>Équipement requis :</strong> <?= h($sport->getRequiredEquipment() !== '' ? $sport->getRequiredEquipment() : 'Aucun') ?></p>
                        </div>
                    </details>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
