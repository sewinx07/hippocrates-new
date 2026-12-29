<?php
declare(strict_types=1);
$info = $location?->toArray() ?? [];
$phone = ($info['phone'] ?? '') !== '' ? $info['phone'] : (string)$doctor->getPhone();
$address = implode(', ', array_filter([$info['address'] ?? '', $info['delegation'] ?? '', $info['postal_code'] ?? '', $info['city'] ?? '', $info['governorate'] ?? '']));
ob_start();
?>
<p><a href="index.php?action=grv_doctors"><?= icon('left', 16) ?> Retour aux médecins</a></p>
<div class="cols">
    <div>
        <div class="card profile-head">
            <?= doctor_avatar($doctor->getName(), $doctor->getPhoto()) ?>
            <div>
                <h1 style="margin:0;"><?= h($doctor->getName()) ?></h1>
                <p class="muted" style="margin:0 0 12px;"><?= h($doctor->getSpecialty()) ?></p>
                <?php if (!Security::hasRole('professionnel')): ?><a class="btn btn-primary" href="index.php?action=grv_book&amp;doctor_id=<?= (int)$doctor->getId() ?>"><?= icon('calendar') ?> Prendre rendez-vous</a><?php endif; ?>
            </div>
        </div>
        <div class="card">
            <h2>Cabinet et contact</h2>
            <ul class="info-list">
                <li><?= icon('home') ?><span><?= $location !== null ? h($location->getClinicName()) : 'Cabinet non renseigné' ?></span></li>
                <li><?= icon('pin') ?><span><?= $address !== '' ? h($address) : 'Adresse non renseignée' ?></span></li>
                <li><?= icon('phone') ?><span><?php if ($phone !== ''): ?><a href="tel:<?= h(preg_replace('/[^+\d]/', '', $phone)) ?>"><?= h($phone) ?></a><?php else: ?>Téléphone non renseigné<?php endif; ?></span></li>
            </ul>
        </div>
    </div>
    <div class="card">
        <h2>Localisation</h2>
        <?php if ($location !== null): ?>
            <p class="muted">Situez le cabinet sur la carte de Tunisie.</p>
            <a class="btn btn-outline btn-block" href="index.php?action=locate_doctor&amp;id=<?= (int)$doctor->getId() ?>"><?= icon('pin') ?> Voir sur la carte</a>
        <?php else: ?>
            <p class="muted" style="margin:0;">La position de ce cabinet n'est pas encore disponible.</p>
        <?php endif; ?>
    </div>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
