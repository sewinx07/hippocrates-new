<?php
declare(strict_types=1);
$locations = $locations ?? [];
$doctors = $doctors ?? [];
$old = $old ?? [];

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : (int)($old['id'] ?? 0);
$editing = null;
foreach ($locations as $loc) { if ($editId > 0 && $loc->getId() === $editId) { $editing = $loc; break; } }

$keys = ['doctor_id','clinic_name','governorate','city','delegation','address','postal_code','phone','latitude','longitude'];
$cur = $editing ? $editing->toArray() : [];
$val = [];
foreach ($keys as $k) { $val[$k] = (string)($old[$k] ?? $cur[$k] ?? ''); }
if ($val['doctor_id'] === '' && ($preset = Validator::id($_GET['doctor'] ?? null)) > 0) { $val['doctor_id'] = (string)$preset; }
$govs = array_keys(GrvController::governorates());
sort($govs);
$rows = array_map(static fn($l) => $l->toArray(), $locations);
ob_start();
?>
<p class="muted">Choisissez le gouvernorat, zoomez jusqu'à la rue, cliquez sur le cabinet puis ajustez le repère. Vous pouvez aussi saisir les coordonnées GPS.</p>
<div class="map-layout">
    <div class="card"><?php require dirname(__DIR__) . '/partials/_tunis_map.php'; ?></div>
    <div class="card">
        <h3><?= $editing ? 'Modifier le cabinet' : 'Ajouter un cabinet' ?></h3>
        <?php if ($editing): ?><a class="btn btn-sm btn-outline" href="index.php?action=grv_admin_locations">Annuler</a><?php endif; ?>
        <form method="post" action="index.php?action=grv_admin_location_save" class="form-grid" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= h($editing ? $editing->getId() : 0) ?>">
            <div class="field"><label for="doctor_id">Médecin</label><select id="doctor_id" name="doctor_id"><option value="">-- Choisir --</option>
                <?php foreach ($doctors as $d): ?><option value="<?= h($d->getId()) ?>" <?= $val['doctor_id'] === (string)$d->getId() ? 'selected' : '' ?>><?= h($d->getName()) ?> (<?= h($d->getSpecialty()) ?>)</option><?php endforeach; ?></select><?= fe('doctor_id') ?></div>
            <div class="field"><label for="governorate">Gouvernorat</label><select id="governorate" name="governorate"><option value="">-- Choisir --</option>
                <?php foreach ($govs as $g): ?><option <?= $val['governorate'] === $g ? 'selected' : '' ?>><?= h($g) ?></option><?php endforeach; ?></select><?= fe('governorate') ?></div>
            <?php foreach (['clinic_name'=>'Nom du cabinet','city'=>'Ville','delegation'=>'Délégation','address'=>'Adresse complète','postal_code'=>'Code postal','phone'=>'Téléphone (facultatif)','latitude'=>'Latitude (facultatif)','longitude'=>'Longitude (facultatif)'] as $k => $label): ?>
                <div class="field"><label for="<?= $k ?>"><?= $label ?></label><input id="<?= $k ?>" name="<?= $k ?>" value="<?= h($val[$k]) ?>"><?= fe($k) ?></div>
            <?php endforeach; ?>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-head"><h3>Cabinets enregistrés (<span id="n"><?= count($rows) ?></span>)</h3>
        <select id="filter"><option value="">Tous les gouvernorats</option><?php foreach ($govs as $g): ?><option><?= h($g) ?></option><?php endforeach; ?></select></div>
    <div class="table-responsive"><table class="data-table">
        <thead><tr><th>Médecin</th><th>Cabinet</th><th>Gouvernorat</th><th>Adresse</th><th>GPS</th><th></th></tr></thead>
        <tbody><?php foreach ($rows as $l): ?>
            <tr data-gov="<?= h($l['governorate']) ?>"><td><?= h($l['doctor_name']) ?></td><td><?= h($l['clinic_name']) ?></td><td><?= h($l['governorate'] ?: 'À compléter') ?></td><td><?= h($l['address']) ?></td>
            <td><?= $l['latitude'] === null ? '—' : h($l['latitude'] . ', ' . $l['longitude']) ?></td>
            <td><div class="actions"><a class="btn btn-sm btn-outline" href="index.php?action=grv_admin_locations&edit=<?= h($l['id']) ?>">Modifier</a>
                        <form method="post" action="index.php?action=grv_admin_location_delete" data-confirm="Supprimer ce cabinet ? La fiche du médecin est conservée.">
                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger" title="Supprimer" aria-label="Supprimer"><?= icon('trash', 14) ?></button>
                        </form></div></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
</div>
<script>
(function () {
    function $(i) { return document.getElementById(i); }
    var rows = <?= json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>, editId = <?= $editing ? (int)$editing->getId() : 0 ?>;
    function draw() {
        var list = rows.filter(function (l) { return !$('filter').value || l.governorate === $('filter').value; });
        if ($('latitude').value && $('longitude').value) {
            list = list.filter(function (l) { return l.id !== editId; }).concat({ id: 'new', latitude: +$('latitude').value, longitude: +$('longitude').value, clinic_name: 'Position choisie', doctor_name: '' });
        }
        TN.markers(list, 'new');
    }
    TN.onPoint = function (lat, lng, gov) { if (gov && !$('governorate').value) $('governorate').value = gov; $('latitude').value = lat.toFixed(6); $('longitude').value = lng.toFixed(6); draw(); };
    $('governorate').onchange = function () { $('latitude').value = $('longitude').value = ''; TN.select(this.value); draw(); };
    $('latitude').oninput = $('longitude').oninput = draw;
    function focus() { if ($('latitude').value && $('longitude').value) TN.fit([{ latitude: +$('latitude').value, longitude: +$('longitude').value }]); }
    $('latitude').onchange = $('longitude').onchange = focus;
    $('filter').onchange = function () {
        var g = this.value, n = 0;
        document.querySelectorAll('tr[data-gov]').forEach(function (tr) { var ok = !g || tr.dataset.gov === g; tr.hidden = !ok; if (ok) n++; });
        $('n').textContent = n; TN.select(g); draw();
    };
    TN.select($('governorate').value); draw(); focus();
})();
</script>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_back.php';
