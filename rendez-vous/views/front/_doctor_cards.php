<?php
/** Cartes médecins. Attend $directory = [['doctor'=>DoctorModel,'location'=>?DoctorLocationModel], ...]. */
?>
<div class="doctor-grid">
<?php foreach ($directory as ['doctor' => $d, 'location' => $loc]): ?>
    <article class="doctor-card">
        <?= doctor_avatar($d->getName(), $d->getPhoto()) ?>
        <h3><?= h($d->getName()) ?></h3>
        <span class="spec"><?= h($d->getSpecialty()) ?></span>
        <div class="meta"><?= icon('pin', 16) ?>
            <span><?php if ($loc !== null): ?><?= h($loc->getClinicName()) ?> · <?= h($loc->getCity()) ?><?php else: ?>Cabinet non renseigné<?php endif; ?></span>
        </div>
        <div class="actions">
            <a class="btn btn-outline" href="index.php?action=grv_doctor&amp;id=<?= (int)$d->getId() ?>">Consulter le profil</a>
            <?php if (!Security::hasRole('professionnel')): ?><a class="btn btn-primary" href="index.php?action=grv_book&amp;doctor_id=<?= (int)$d->getId() ?>">Prendre rendez-vous</a><?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>
</div>
