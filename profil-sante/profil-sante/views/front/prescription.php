<?php
declare(strict_types=1);

/** Ordonnance imprimable d'une consultation. */
if (!function_exists('h')) {
    function h(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
ob_start();
?>
<article class="card" style="max-width:760px;margin:0 auto;padding:36px;">
    <div class="card-header"><h2>Ordonnance</h2><span class="muted">N° <?= h($consultation->getId()) ?></span></div>
    <dl class="details">
        <dt>Médecin</dt><dd><strong><?= h($consultation->getDoctorUsername()) ?></strong></dd>
        <dt>Patient</dt><dd><strong><?= h($consultation->getPatientUsername()) ?></strong><?= $consultation->getPatientAge() !== null ? ', ' . h($consultation->getPatientAge()) . ' ans' : '' ?></dd>
        <dt>Consultation</dt><dd><?= h($consultation->getFormattedDate()) ?></dd>
    </dl>
    <div class="divider"></div>
    <p style="white-space:pre-line;font-size:1.05rem;"><?= h($consultation->getPrescription()) ?></p>
    <div class="divider"></div>
    <p class="muted">Document généré par une application pédagogique : il n'a pas de valeur légale.</p>
    <div class="btn-row"><button type="button" class="btn btn-primary" onclick="window.print()">Imprimer</button><a class="btn btn-outline" href="index.php">Retour</a></div>
</article>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/' . ($currentRole === 'user' ? 'layout_front.php' : 'layout_back.php');
