<?php
declare(strict_types=1);

/** Respiration guidée : inspirer 4 s, retenir 4 s, expirer 6 s. Accessible sans connexion, aucune donnée enregistrée. */
ob_start();
?>
<div class="card breathing">
    <h1>Respiration guidée</h1>
    <p class="muted">Installez-vous confortablement. Inspirez 4 secondes, gardez l'air 4 secondes, expirez 6 secondes.</p>
    <div class="breath-stage"><div id="breath-circle" class="breath-circle"><span id="breath-text" aria-live="polite">Prêt ?</span></div></div>
    <div class="btn-row">
        <select id="breath-duration" aria-label="Durée"><option value="1">1 minute</option><option value="3" selected>3 minutes</option><option value="5">5 minutes</option></select>
        <button type="button" class="btn btn-primary" id="breath-start">Commencer</button>
    </div>
    <p id="breath-left" class="muted">&nbsp;</p>
    <p class="muted">Arrêtez l'exercice si vous avez la tête qui tourne et reprenez une respiration normale.</p>
</div>
<script>
(function () {
    var circle = document.getElementById('breath-circle'), text = document.getElementById('breath-text'), button = document.getElementById('breath-start');
    var left = document.getElementById('breath-left'), duration = document.getElementById('breath-duration'), timer = null, second = 0;
    var steps = [['Inspirez', 4, 1], ['Gardez', 4, 1], ['Expirez', 6, 0.55]];
    function stop(message) {
        clearInterval(timer); timer = null; circle.style.transitionDuration = '1s'; circle.style.transform = 'scale(.55)';
        text.textContent = message; button.textContent = 'Commencer'; left.textContent = '\u00a0';
    }
    function tick() {
        var total = Number(duration.value) * 60;
        // On termine toujours un cycle complet de 14 secondes.
        if (second >= total && second % 14 === 0) { stop('Bravo'); return; }
        var t = second % 14, start = 0;
        steps.forEach(function (s) {
            if (t === start) { circle.style.transitionDuration = s[1] + 's'; circle.style.transform = 'scale(' + s[2] + ')'; text.textContent = s[0]; }
            start += s[1];
        });
        var rest = Math.max(0, total - second);
        left.textContent = 'Temps restant : ' + Math.floor(rest / 60) + ' min ' + String(rest % 60).padStart(2, '0') + ' s';
        second++;
    }
    button.addEventListener('click', function () {
        if (timer) { stop('Prêt ?'); return; }
        second = 0; button.textContent = 'Arrêter'; tick(); timer = setInterval(tick, 1000);
    });
})();
</script>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
