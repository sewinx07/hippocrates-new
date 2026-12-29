<?php
declare(strict_types=1);
$specialties = $specialties ?? [];
$located = $located ?? null;      // fourni par GrvController::locateDoctor() (route locate_doctor)
$filters = $filters ?? ['q' => '', 'governorate' => '', 'specialty' => ''];
ob_start();
?>
<style>.doctor-name{background:none;border:0;padding:0;font:inherit;font-weight:700;color:#0B3C49;text-decoration:underline;cursor:pointer;text-align:left}a.doctor-name{display:inline-block}</style>
<div class="page-title"><h1>Carte des cabinets en Tunisie</h1><p>Recherchez un médecin ou cliquez sur un gouvernorat.</p></div>
<div class="card">
    <div class="form-row">
        <div class="field"><label for="q">Recherche</label><input id="q" value="<?= h($filters['q']) ?>" placeholder="Médecin, spécialité, cabinet, gouvernorat..."><div id="sug" class="btn-row"></div></div>
        <div class="field"><label for="gov">Gouvernorat</label><select id="gov"><option value="">Tous les gouvernorats</option></select></div>
        <div class="field"><label for="sp">Spécialité</label><select id="sp"><option value="">Toutes</option>
            <?php foreach ($specialties as $s): ?><option<?= $s === $filters['specialty'] ? ' selected' : '' ?>><?= h($s) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="btn-row"><button type="button" class="btn btn-primary" id="all">Voir tous les médecins</button>
        <button type="button" class="btn btn-outline" id="reset">Réinitialiser les filtres</button><button type="button" class="btn btn-outline" id="country">Toute la Tunisie</button><strong id="count" aria-live="polite"></strong></div>
</div>
<div class="map-layout">
    <div class="card"><?php require dirname(__DIR__) . '/partials/_tunis_map.php'; ?></div>
    <div class="card">
        <?php if ($located !== null): ?>
        <section id="locate-panel" class="locate-panel" aria-live="polite">
            <h3><?= h($located['name']) ?></h3>
            <p><strong>Spécialité :</strong> <?= h($located['specialty']) ?></p>
            <p><strong>Gouvernorat :</strong> <?= $located['governorate'] !== null ? h($located['governorate']) . ($located['inferred'] ? ' <span class="muted">(déduit de la ville du cabinet)</span>' : '') : '<span class="muted">Non renseigné</span>' ?></p>
            <p><strong>Adresse du cabinet :</strong> <?= $located['address'] !== '' ? h(($located['clinic'] !== '' ? $located['clinic'] . ' — ' : '') . $located['address']) : '<span class="muted">Non renseignée</span>' ?></p>
            <?php if ($located['governorate'] === null): ?>
                <p class="field-error" role="alert" style="display:block;"><?= $located['has_location']
                    ? 'Le gouvernorat de ce médecin n’est pas renseigné ou n’existe pas sur la carte.'
                    : 'Aucun cabinet n’est encore enregistré pour ce médecin.' ?></p>
            <?php endif; ?>
            <?php if (($currentRole ?? '') !== 'professionnel'): ?>
                <a class="btn btn-sm btn-primary" href="index.php?action=grv_book&amp;doctor_id=<?= (int)$located['doctor_id'] ?>">Prendre rendez-vous</a>
            <?php endif; ?>
            <a class="btn btn-sm btn-outline" href="index.php?action=grv_map">Fermer</a>
        </section>
        <?php endif; ?>
        <div id="detail"></div><div id="list"></div>
    </div>
</div>
<script>
var LOCATED = <?= json_encode($located === null ? null : ['id' => $located['doctor_id'], 'governorate' => $located['governorate']], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
var FILTERS = <?= json_encode($filters, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<script>
(function () {
    function $(i) { return document.getElementById(i); }
    var data = [], seq = 0, timer, focus = (LOCATED && LOCATED.governorate) || '';
    function add(p, tag, text, cls) { var e = document.createElement(tag); e.textContent = text; if (cls) e.className = cls; p.appendChild(e); return e; }
    function norm(s) { return s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); }
    TN.names.forEach(function (n) { add($('gov'), 'option', n); });
    $('gov').value = FILTERS.governorate;
    var canBook = <?= ($currentRole ?? '') !== 'professionnel' ? 'true' : 'false' ?>;
    function info(p, l) {
        add(p, 'h3', l.doctor_name);
        var address = [l.address, l.delegation, l.postal_code, l.city, l.governorate].filter(Boolean).join(', ');
        var phone = l.phone || l.doctor_phone;
        [l.specialty, l.clinic_name, address].forEach(function (t) { add(p, 'p', t); });
        if (phone) add(add(p, 'p', ''), 'a', phone).href = 'tel:' + phone.replace(/[^+\d]/g, '');
        else add(p, 'p', 'Téléphone non renseigné', 'muted');
        if (canBook) add(p, 'a', 'Prendre rendez-vous', 'btn btn-sm btn-primary').href = 'index.php?action=grv_book&doctor_id=' + l.doctor_id;
    }
    function details(l) {
        var d = $('detail'); d.textContent = '';
        info(d, l);
        if (l.latitude === null) { add(d, 'p', 'Localisation du cabinet indisponible.', 'muted'); return; }
        var a = add(d, 'a', 'Itinéraire / OpenStreetMap', 'btn btn-sm btn-outline');
        a.target = '_blank'; a.rel = 'noopener';
        a.href = 'https://www.openstreetmap.org/?mlat=' + l.latitude + '&mlon=' + l.longitude + '#map=17/' + l.latitude + '/' + l.longitude;
    }
    function popup(l) {
        var box = document.createElement('div');
        var close = add(box, 'button', 'Fermer ×', 'btn btn-sm btn-outline'); close.type = 'button'; close.onclick = TN.close;
        // des marqueurs superposés sont tous listés
        data.filter(function (o) { return o.id === l.id || TN.near(l, o); })
            .sort(function (a, b) { return (b.id === l.id) - (a.id === l.id); }).forEach(function (o) {
            var part = add(box, 'div', '');
            info(part, o);
            var b = add(part, 'button', 'Voir les détails', 'btn btn-sm btn-outline'); b.type = 'button';
            b.onclick = function () { details(o); $('detail').scrollIntoView({ behavior: 'smooth', block: 'nearest' }); };
        });
        TN.popup(l, box);
    }
    function load() {
        var n = ++seq, q = $('q').value.trim();
        // un nom de gouvernorat saisi en entier le sélectionne
        TN.names.forEach(function (g) { if (q && norm(g) === norm(q)) { $('gov').value = g; $('q').value = q = ''; $('sug').textContent = ''; } });
        TN.select(focus || $('gov').value);
        fetch('index.php?' + new URLSearchParams({ action: 'grv_locations_search', q: q, governorate: $('gov').value, specialty: $('sp').value }))
            .then(function (r) { if (!r.ok) throw 0; return r.json(); })
            .then(function (rows) {
                if (n !== seq) return;
                data = rows; TN.close(); TN.markers(focus ? [] : rows);
                if (!focus && (q || $('gov').value || $('sp').value)) TN.fit(rows);
                var missing = rows.filter(function (l) { return l.latitude === null; }).length;
                $('count').textContent = rows.length + ' résultat(s)' + ($('gov').value ? ' – ' + $('gov').value : '') + (missing ? ' (' + missing + ' sans position GPS)' : '');
                $('list').textContent = ''; $('detail').textContent = '';
                if (!rows.length) add($('list'), 'p', 'Aucun médecin avec un cabinet enregistré ne correspond à votre recherche.', 'muted');
                rows.forEach(function (l) {
                    var card = add($('list'), 'div', '', 'doctor-item');
                    var name = add(card, 'a', l.doctor_name, 'doctor-name');
                    name.href = 'index.php?' + new URLSearchParams({ action: 'locate_doctor', id: l.doctor_id, q: $('q').value.trim(), governorate: $('gov').value, specialty: $('sp').value });
                    if (LOCATED && LOCATED.id === l.doctor_id) card.classList.add('active');
                    add(card, 'p', l.specialty + ' · ' + l.clinic_name + ' · ' + l.address, 'doctor-meta');
                    if (l.latitude === null) add(card, 'p', 'Localisation du cabinet indisponible', 'doctor-meta');
                });
            })
            .catch(function () { if (n === seq) $('count').textContent = 'Recherche indisponible, rechargez la page.'; });
    }
    function choose(g) { focus = ''; $('gov').value = g; $('q').value = ''; $('sug').textContent = ''; load(); }
    $('q').addEventListener('input', function () { focus = '';
        var q = norm($('q').value.trim()); $('sug').textContent = '';
        if (q) TN.names.filter(function (g) { return norm(g).indexOf(q) === 0; }).forEach(function (g) {
            var b = add($('sug'), 'button', g, 'btn btn-sm btn-outline'); b.type = 'button'; b.onclick = function () { choose(g); };
        });
        clearTimeout(timer); timer = setTimeout(load, 250);
    });
    $('gov').onchange = $('sp').onchange = function () { focus = ''; load(); };
    $('all').onclick = $('reset').onclick = function () { $('sp').value = ''; choose(''); };
    TN.onGov = choose;
    TN.onMark = function (l) { details(l); popup(l); };
    $('country').onclick = function () { focus = ''; TN.select(''); };
    TN.strong = !!focus;
    load();
})();
</script>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
