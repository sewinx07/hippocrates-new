<?php
/** Champs communs du formulaire d'article (Front pro et Back admin). Variables : $old, $errors, $categories, $isAdminForm */
?>
<div class="field">
    <label for="title">Titre <span class="req">*</span></label>
    <input type="text" id="title" name="title" maxlength="200" value="<?= e($old['title']) ?>" placeholder="Ex. Les bienfaits de la marche">
</div>

<div class="field">
    <label for="id_category">Catégorie <span class="req">*</span></label>
    <select id="id_category" name="id_category">
        <option value="">— Choisir une catégorie —</option>
        <?php foreach ($categories as $category): ?>
            <option value="<?= $category->getId() ?>" <?= (int) $old['category'] === $category->getId() ? 'selected' : '' ?>><?= e($category->getName()) ?></option>
        <?php endforeach; ?>
    </select>
</div>

<div class="field">
    <label for="content">Contenu <span class="req">*</span></label>
    <textarea id="content" name="content" rows="10" maxlength="5000" placeholder="Rédigez votre article (30 caractères minimum)"><?= e($old['content']) ?></textarea>
</div>

<div class="field">
    <label for="image">Image d'illustration <small>(JPG, PNG ou WebP, 2 Mo max — facultatif)</small></label>
    <?php if (!empty($old['image'])): ?>
        <div class="current-image">
            <img src="uploads/<?= e($old['image']) ?>" alt="Image actuelle">
            <label class="check"><input type="checkbox" name="remove_image" value="1"> Supprimer l'image actuelle</label>
        </div>
    <?php endif; ?>
    <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
</div>

<?php if (!empty($isAdminForm)): ?>
<div class="field">
    <label for="status">Statut</label>
    <select id="status" name="status">
        <?php foreach (ArticleModel::STATUSES as $s): ?>
            <option value="<?= e($s) ?>" <?= $old['status'] === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<?php endif; ?>
