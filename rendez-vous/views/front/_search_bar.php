<form class="search-bar" method="get" action="index.php" role="search">
    <input type="hidden" name="action" value="grv_doctors">
    <label><?= icon('search') ?><input type="search" name="q" value="<?= h($q ?? '') ?>" placeholder="Nom, spécialité, cabinet ou ville" aria-label="Médecin, spécialité ou ville"></label>
    <label><?= icon('pin') ?><select name="governorate" aria-label="Gouvernorat">
        <option value="">Toute la Tunisie</option>
        <?php $govList = $governorates; sort($govList); foreach ($govList as $g): ?>
            <option value="<?= h($g) ?>" <?= ($governorate ?? '') === $g ? 'selected' : '' ?>><?= h($g) ?></option>
        <?php endforeach; ?>
    </select></label>
    <button type="submit" class="btn btn-primary btn-lg">Rechercher</button>
</form>
