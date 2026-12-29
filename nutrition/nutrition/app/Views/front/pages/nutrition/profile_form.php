<?php /** Créer ou modifier mon profil nutritionnel. Variables : $profile (null = création), $errors, $old, $recommendations */ ?>
<div class="page-head"><div><p class="crumbs"><a href="<?= e(url('nutrition')) ?>">Ma nutrition</a> / Profil</p><h1><?= e($title) ?></h1></div></div>
<div class="cols">
    <section class="card">
        <form method="post" action="<?= e(url('nutrition.profile')) ?>" class="form-grid" novalidate data-validate>
            <?= csrf_field() ?>
            <?php require __DIR__ . '/../../../nutrition/_profile_fields.php'; ?>
            <div class="btn-row"><button type="submit" class="btn btn-primary"><?= $profile ? 'Enregistrer' : 'Créer mon profil' ?></button><a href="<?= e(url('nutrition')) ?>" class="btn btn-outline">Annuler</a></div>
        </form>
    </section>
    <section class="card">
        <h2>Recommandation calorique</h2>
        <?php if ($recommendations): ?>
            <p class="muted">Estimation (équation de Mifflin-St Jeor, activité légère) calculée à partir de votre profil santé. Demandez conseil à un professionnel avant de changer votre alimentation.</p>
            <table class="data-table"><tbody>
                <?php foreach ($recommendations as $objective => $kcal): ?>
                    <tr><td><?= e(NutritionalProfileModel::OBJECTIVES[$objective]) ?></td><td class="text-right nowrap"><strong><?= (int) $kcal ?> kcal</strong></td>
                        <td class="text-right"><a class="btn btn-outline btn-sm" href="<?= e(url('nutrition.profile', ['objective' => $objective, 'calories' => $kcal])) ?>">Utiliser</a></td></tr>
                <?php endforeach; ?>
            </tbody></table>
        <?php else: ?>
            <p class="muted">Une recommandation personnalisée demande votre date de naissance, votre sexe, votre taille et votre poids.
                <?php if (Hippo::estInstalle('profil-sante')): ?><a href="../profil-sante/index.php?action=mod1_profile">Compléter mon profil santé</a>.<?php else: ?>Ces informations se renseignent dans le module Utilisateurs.<?php endif; ?></p>
        <?php endif; ?>
    </section>
</div>
