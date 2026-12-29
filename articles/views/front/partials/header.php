<?php ob_start(); // Le contenu est transmis au gabarit commun dans footer.php ?>
<?php if (!empty($notice)): ?>
    <div class="alert alert-<?= $notice['type'] === 'error' ? 'danger' : e($notice['type']) ?>" role="status"><?= e($notice['text']) ?></div>
<?php endif; ?>
