<?php
declare(strict_types=1);
$doctors = $doctors ?? [];
$old = $old ?? [];
$editId = isset($_GET['edit']) ? Validator::id($_GET['edit']) : (int)($old['id'] ?? 0);
$editing = null;
foreach ($doctors as $d) { if ($d->getId() === $editId) { $editing = $d; } }
$showForm = $editing !== null || isset($_GET['add']);
$nameValue = $old['name'] ?? ($editing ? $editing->getName() : '');
$specialtyValue = $old['specialty'] ?? ($editing ? $editing->getSpecialty() : '');
$phoneValue = $old['phone'] ?? ($editing ? ($editing->getPhone() ?? '') : '');

$q = Validator::query('q');
$fs = Validator::query('specialty');
$specialties = [];
$filtered = [];
foreach ($doctors as $d) {
    $specialties[$d->getSpecialty()] = $d->getSpecialty();
    if ($q !== '' && !str_contains(mb_strtolower($d->getName()), mb_strtolower($q))) { continue; }
    if ($fs !== '' && $d->getSpecialty() !== $fs) { continue; }
    $filtered[] = $d;
}
sort($specialties);
$cabinets = [];
foreach (GrvController::allDoctorLocations() as $l) { $cabinets[$l->getDoctorId()] = $l; }
$appointmentCounts = [];
foreach (GrvController::allAppointments() as $a) { $appointmentCounts[(int)$a->getDoctorId()] = ($appointmentCounts[(int)$a->getDoctorId()] ?? 0) + 1; }

$pageActions = '<a class="btn btn-primary" href="index.php?action=grv_admin_doctors&add=1">' . icon('plus') . ' Ajouter un médecin</a>';
ob_start();
?>
<?php if ($showForm): ?>
<form method="post" action="index.php?action=grv_admin_doctor_save" enctype="multipart/form-data" class="card form-grid" novalidate>
    <div class="card-head" style="margin-bottom:0;"><h2><?= $editing ? 'Modifier un médecin' : 'Nouveau médecin' ?></h2><a class="btn btn-sm btn-outline" href="index.php?action=grv_admin_doctors">Fermer</a></div>
    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
    <input type="hidden" name="id" value="<?= $editing ? (int)$editing->getId() : 0 ?>">
    <div class="form-row">
        <div class="field"><label for="name">Nom</label><input type="text" id="name" name="name" value="<?= h($nameValue) ?>" placeholder="Dr. Prénom Nom"><?= fe('name') ?></div>
        <div class="field"><label for="specialty">Spécialité</label><input type="text" id="specialty" name="specialty" value="<?= h($specialtyValue) ?>"><?= fe('specialty') ?></div>
        <div class="field"><label for="phone">Téléphone</label><input type="text" id="phone" name="phone" value="<?= h($phoneValue) ?>" placeholder="+216 71 100 200"><?= fe('phone') ?></div>
        <div class="field"><label for="user_id">Compte de connexion (facultatif)</label><select id="user_id" name="user_id"><option value="">Aucun compte relié</option>
            <?php $accountValue = (int)($old['user_id'] ?? ($editing ? $editing->getUserId() : 0)); foreach (GrvController::professionalAccounts() as $p): ?><option value="<?= (int)$p['id'] ?>" <?= $accountValue === (int)$p['id'] ? 'selected' : '' ?>><?= h($p['name']) ?></option><?php endforeach; ?></select>
            <?= fe('user_id') ?></div>
        <div class="field"><label for="photo">Photo (JPG, PNG ou WEBP, 2 Mo max.)</label><input type="file" id="photo" name="photo"><?= fe('photo') ?></div>
    </div>
    <div class="btn-row"><button type="submit" class="btn btn-primary"><?= $editing ? 'Enregistrer' : 'Ajouter le médecin' ?></button></div>
</form>
<?php endif; ?>

<form method="get" action="index.php" class="card filters">
    <input type="hidden" name="action" value="grv_admin_doctors">
    <div class="field"><label for="q">Nom</label><input type="search" id="q" name="q" value="<?= h($q) ?>"></div>
    <div class="field"><label for="fs">Spécialité</label><select id="fs" name="specialty"><option value="">Toutes</option><?php foreach ($specialties as $sp): ?><option value="<?= h($sp) ?>" <?= $fs === $sp ? 'selected' : '' ?>><?= h($sp) ?></option><?php endforeach; ?></select></div>
    <button type="submit" class="btn btn-primary">Filtrer</button>
    <a class="btn btn-outline" href="index.php?action=grv_admin_doctors">Réinitialiser</a>
</form>

<section class="card">
    <div class="card-head"><h2>Liste des médecins</h2><span class="badge"><?= count($filtered) ?></span></div>
    <div class="table-responsive"><table class="data-table">
        <thead><tr><th>Médecin</th><th>Téléphone</th><th>Cabinet</th><th>Rendez-vous</th><th></th></tr></thead>
        <tbody>
        <?php if ($filtered === []): ?><tr><td colspan="5" class="empty">Aucun médecin trouvé.</td></tr><?php endif; ?>
        <?php foreach ($filtered as $d): $cab = $cabinets[$d->getId()] ?? null; $n = $appointmentCounts[$d->getId()] ?? 0; ?>
            <tr>
                <td><div class="cell-person"><?= doctor_avatar($d->getName(), $d->getPhoto()) ?><div><strong><?= h($d->getName()) ?></strong><small><?= h($d->getSpecialty()) ?></small></div></div></td>
                <td class="nowrap"><?= h($d->getPhone() ?? '—') ?></td>
                <td><?php if ($cab !== null): ?><?= h($cab->getClinicName()) ?><?php else: ?><a href="index.php?action=grv_admin_locations&amp;doctor=<?= (int)$d->getId() ?>">Ajouter un cabinet</a><?php endif; ?></td>
                <td><a href="index.php?action=grv_admin&amp;doctor=<?= (int)$d->getId() ?>"><?= $n ?></a></td>
                <td><div class="actions">
                    <a class="btn btn-sm btn-outline" href="index.php?action=grv_admin_doctors&amp;edit=<?= (int)$d->getId() ?>"><?= icon('edit', 14) ?> Modifier</a>
                    <form method="post" action="index.php?action=grv_admin_doctor_delete" data-confirm="<?= h('Supprimer ' . $d->getName() . ' ? Son cabinet sera supprimé. ' . $n . ' rendez-vous seront conservés sans médecin.') ?>">
                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= (int)$d->getId() ?>">
                        <button type="submit" class="btn btn-sm btn-danger"><?= icon('trash', 14) ?> Supprimer</button>
                    </form>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_back.php';
