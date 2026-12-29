<?php
declare(strict_types=1);
ob_start();
?>
<section class="auth">
    <div class="auth-side"><h2>Rejoignez Hippocrates</h2><p>Un compte patient permet de réserver, suivre vos rendez-vous et créer des rappels.</p></div>
    <div class="auth-form">
    <h2>Créer un compte patient</h2>
    <?php $formAction = 'grv_register_submit'; $submitLabel = 'Créer mon compte'; require dirname(__DIR__) . '/partials/_register_form.php'; ?>
    <p class="muted">Déjà inscrit ? <a href="index.php?action=grv_login">Se connecter</a></p>
</div>
</section>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
