<?php
/** Champs communs réservation / modification patient. Attend $v (valeurs) et $directory. Validation : PHP uniquement. */
?>
<div class="book-step"><b>1</b><h2>Choisir le médecin</h2></div>
<div class="field">
    <label for="doctor_id">Médecin</label>
    <select id="doctor_id" name="doctor_id">
        <option value="">— Choisir un médecin —</option>
        <?php foreach ($directory as ['doctor' => $d, 'location' => $loc]):
            $cabinet = $loc === null ? '' : mb_substr($loc->getClinicName() . ', ' . $loc->getAddress() . ', ' . $loc->getCity(), 0, 255); ?>
            <option value="<?= (int)$d->getId() ?>" data-name="<?= h($d->getName()) ?>" data-spec="<?= h($d->getSpecialty()) ?>" data-cabinet="<?= h($cabinet) ?>" <?= (string)$v['doctor_id'] === (string)$d->getId() ? 'selected' : '' ?>><?= h($d->getName()) ?> — <?= h($d->getSpecialty()) ?></option>
        <?php endforeach; ?>
    </select>
    <?= fe('doctor_id') ?>
</div>
<hr style="border:0;border-top:1px solid var(--border);margin:8px 0;">
<div class="book-step"><b>2</b><h2>Date et heure</h2></div>
<div class="field">
    <label for="start_datetime">Date et heure souhaitées</label>
    <input type="datetime-local" id="start_datetime" name="start_datetime" value="<?= h($v['start']) ?>">
    <?= fe('start_datetime') ?>
    <div class="chips" id="slots" aria-live="polite"></div>
</div>
<hr style="border:0;border-top:1px solid var(--border);margin:8px 0;">
<div class="book-step"><b>3</b><h2>Motif de la consultation</h2></div>
<div class="form-row">
    <div class="field">
        <label for="filtre">Type de rendez-vous</label>
        <input type="text" id="filtre" name="filtre" list="filtre-options" value="<?= h($v['filtre']) ?>">
        <datalist id="filtre-options"><option value="Consultation"></option><option value="Suivi"></option><option value="Urgence"></option><option value="Contrôle"></option></datalist>
        <?= fe('filtre') ?>
    </div>
    <div class="field">
        <label for="reason">Motif</label>
        <input type="text" id="reason" name="reason" value="<?= h($v['reason']) ?>" placeholder="Ex : bilan de santé">
        <?= fe('reason') ?>
    </div>
</div>
<div class="field">
    <label for="location">Lieu / cabinet</label>
    <input type="text" id="location" name="location" value="<?= h($v['location']) ?>">
    <?= fe('location') ?>
</div>
<details class="optional" <?= $v['plats'] !== '' || $v['notes'] !== '' ? 'open' : '' ?>>
    <summary>Informations complémentaires (facultatif)</summary>
    <div class="form-grid">
        <div class="field"><label for="plats">Plats / préférence alimentaire</label><input type="text" id="plats" name="plats" value="<?= h($v['plats']) ?>"><?= fe('plats') ?></div>
        <div class="field"><label for="notes">Notes pour le médecin</label><textarea id="notes" name="notes"><?= h($v['notes']) ?></textarea><?= fe('notes') ?></div>
    </div>
</details>
<script>
(function () {
    var select = document.getElementById('doctor_id'), place = document.getElementById('location');
    var last = select.selectedOptions[0] ? select.selectedOptions[0].dataset.cabinet || '' : '';
    function summary() {
        var o = select.selectedOptions[0], box = document.getElementById('summary-doctor');
        if (box) box.textContent = o && o.value ? o.dataset.name + ' — ' + o.dataset.spec : 'À choisir';
    }
    select.addEventListener('change', function () {
        var cabinet = select.selectedOptions[0].dataset.cabinet || '';
        if (place.value === '' || place.value === last) place.value = cabinet;
        last = cabinet; summary();
    });
    // Créneaux libres du médecin choisi, pour le jour choisi.
    var when = document.getElementById('start_datetime'), slots = document.getElementById('slots'), asked = '';
    function loadSlots() {
        var day = when.value.slice(0, 10), key = select.value + day;
        if (key === asked) { mark(); return; }
        asked = key; slots.textContent = '';
        if (!select.value || day.length !== 10) return;
        fetch('index.php?action=grv_slots&doctor_id=' + select.value + '&date=' + day).then(function (r) { return r.json(); }).then(function (list) {
            if (key !== asked) return;
            slots.textContent = list.length ? '' : 'Aucun créneau proposé ce jour-là.';
            list.forEach(function (h) {
                var b = document.createElement('button');
                b.type = 'button'; b.className = 'chip'; b.textContent = h;
                b.addEventListener('click', function () { when.value = day + 'T' + h; mark(); });
                slots.appendChild(b);
            });
            mark();
        }).catch(function () { slots.textContent = ''; });
    }
    function mark() { Array.prototype.forEach.call(slots.children, function (b) { b.setAttribute('aria-current', when.value.slice(11, 16) === b.textContent ? 'true' : 'false'); }); }
    select.addEventListener('change', loadSlots); when.addEventListener('change', loadSlots);
    loadSlots();
    document.addEventListener('DOMContentLoaded', summary);
})();
</script>
