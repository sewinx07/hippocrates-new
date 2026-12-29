<?php
declare(strict_types=1);

/**
 * Back Office PROFESSIONNEL : consultations du médecin avec les informations
 * de ses patients (jointure consultations ⨝ health_profiles ⨝ users) + CRUD complet.
 */
if (!function_exists('h')) {
    function h(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$consultations    = $consultations ?? [];
$stats            = $stats ?? ['total' => 0, 'upcoming' => 0, 'patients' => 0];
$patients         = $patients ?? [];
$editConsultation = $editConsultation ?? null;
$errors           = $errors ?? [];
$old              = $old ?? [];
$success          = $success ?? '';
$isEdit           = $editConsultation !== null;

$valDate    = (string)($old['consultationdate'] ?? ($editConsultation?->getInputDate() ?? ''));
$valPresc   = (string)($old['prescription'] ?? ($editConsultation?->getPrescription() ?? ''));
$valProfile = (string)($old['healthcareprofileid'] ?? '');
$genres     = HealthProfileController::GENRES;

ob_start();
?>
<script src="assets/js/validators.js"></script>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= h($success) ?></div>
<?php endif; ?>
<?php if ($errors !== []): ?>
    <div class="alert alert-danger">
        <strong>Erreurs :</strong>
        <ul class="error-list">
            <?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="stats">
    <div class="stat-card petrol"><div class="stat-label">Mes consultations</div><div class="stat-value"><?= h($stats['total']) ?></div><span class="stat-icon"><?= Hippo::icone('calendar') ?></span></div>
    <div class="stat-card warning"><div class="stat-label">À venir</div><div class="stat-value"><?= h($stats['upcoming']) ?></div><span class="stat-icon"><?= Hippo::icone('clock') ?></span></div>
    <div class="stat-card"><div class="stat-label">Patients suivis</div><div class="stat-value"><?= h($stats['patients']) ?></div><span class="stat-icon"><?= Hippo::icone('users') ?></span></div>
</div>

<div class="card">
    <div class="card-header">
        <h2><?= $isEdit ? 'Modifier la consultation #' . h($editConsultation->getId()) : 'Nouvelle consultation' ?></h2>
        
    </div>

    <?php if (!$isEdit && $patients === []): ?>
        <div class="alert alert-warning">
            <strong>&#9888; Aucun patient disponible.</strong>
            Une consultation ne peut être créée que pour un patient ayant déjà créé son profil santé.
        </div>
    <?php endif; ?>

    <form id="proConsultationForm" method="post"
          action="index.php?action=<?= $isEdit ? 'mod1_pro_consultation_update' : 'mod1_pro_consultation_create' ?>"
          data-mode="<?= $isEdit ? 'edit' : 'create' ?>" novalidate>
        <fieldset <?= (!$isEdit && $patients === []) ? 'disabled' : '' ?> style="border:0;padding:0;margin:0;min-width:0;">
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= h($editConsultation->getId()) ?>">
            <?php endif; ?>
            <div class="form-grid">
                <div class="form-row">
                    <div class="field">
                        <label for="healthcareprofileid">Patient</label>
                        <?php if ($isEdit): ?>
                            <input type="text" id="healthcareprofileid" value="<?= h($editConsultation->getPatientUsername()) ?> (<?= h($editConsultation->getPatientEmail()) ?>)" disabled>
                            <span class="hint">Le patient ne peut pas être changé : supprimez puis recréez la consultation si besoin.</span>
                        <?php else: ?>
                            <select id="healthcareprofileid" name="healthcareprofileid">
                                <option value="">— Choisir un patient —</option>
                                <?php foreach ($patients as $p): ?>
                                    <option value="<?= h($p['profileid']) ?>"
                                            data-email="<?= h($p['email']) ?>"
                                            data-birthdate="<?= h($p['birthdate'] ?? '') ?>"
                                            data-genre="<?= h($p['genre'] ?? '') ?>"
                                            data-blood="<?= h($p['bloodtype'] ?? '') ?>"
                                            <?= $valProfile === (string)$p['profileid'] ? 'selected' : '' ?>>
                                        <?= h($p['username']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="hint" id="patientPreview">Sélectionnez un patient pour voir ses informations.</span>
                            <span class="field-error" data-error-for="healthcareprofileid"></span>
                        <?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="consultationdate">Date et heure</label>
                        <input type="datetime-local" id="consultationdate" name="consultationdate" value="<?= h($valDate) ?>">
                        <span class="field-error" data-error-for="consultationdate"></span>
                    </div>
                </div>
                <div class="field">
                    <label for="prescription">Prescription</label>
                    <textarea id="prescription" name="prescription" maxlength="3000" placeholder="Ordonnance, recommandations médicales…"><?= h($valPresc) ?></textarea>
                    <span class="hint">Saisie possible uniquement à partir de l'heure de la consultation. <span id="prescriptionCount"></span></span>
                    <span class="field-error" data-error-for="prescription"></span>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer les modifications' : 'Ajouter la consultation' ?></button>
                    <?php if ($isEdit): ?>
                        <a class="btn btn-outline" href="index.php?action=mod1_pro_consultations">Annuler</a>
                    <?php endif; ?>
                </div>
            </div>
        </fieldset>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2>Mes consultations &amp; informations patients</h2>
        <span class="badge"><?= h(count($consultations)) ?> consultation(s)</span>
    </div>
    <div class="field" style="max-width:340px;margin-bottom:14px;">
        <input type="search" id="consultationSearch" placeholder="Rechercher un patient, une date, une prescription…" aria-label="Rechercher dans les consultations">
    </div>
    <div class="table-responsive">
        <table class="data-table" id="consultationsTable">
            <thead>
                <tr>
                    <th>Date</th><th>Patient</th><th>Âge</th><th>Genre</th><th>Groupe sanguin</th><th>Prescription</th><th>Statut</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($consultations === []): ?>
                    <tr><td colspan="8" class="text-center muted">Aucune consultation pour le moment.</td></tr>
                <?php else: ?>
                    <?php foreach ($consultations as $c): ?>
                        <?php $search = mb_strtolower(($c->getPatientUsername() ?? '') . ' ' . ($c->getPatientEmail() ?? '') . ' ' . $c->getFormattedDate() . ' ' . ($c->getPrescription() ?? '')); ?>
                        <tr data-search="<?= h($search) ?>">
                            <td><?= h($c->getFormattedDate()) ?></td>
                            <td>
                                <strong><?= h($c->getPatientUsername()) ?></strong><br>
                                <span class="muted"><?= h($c->getPatientEmail()) ?></span>
                            </td>
                            <td><?= $c->getPatientAge() !== null ? h($c->getPatientAge()) . ' ans' : '—' ?></td>
                            <td><?= h($genres[$c->getPatientGenre() ?? ''] ?? '—') ?></td>
                            <td><?= h($c->getPatientBloodtype() ?? '—') ?></td>
                            <td><?php if ($c->hasPrescription()): ?><?= h($c->getPrescription()) ?><br><a href="index.php?action=mod1_prescription&amp;id=<?= h($c->getId()) ?>">Ordonnance</a><?php else: ?>—<?php endif; ?></td>
                            <td>
                                <?php if ($c->isUpcoming()): ?>
                                    <span class="badge pending">À venir</span>
                                <?php else: ?>
                                    <span class="badge completed">Terminée</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-sm btn-outline" href="index.php?action=mod1_pro_consultation_edit&amp;id=<?= h($c->getId()) ?>">Modifier</a>
                                    <form class="inline-form" method="post" action="index.php?action=mod1_pro_consultation_delete"
                                          data-confirm="Supprimer cette consultation ?">
                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= h($c->getId()) ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <p id="consultationsNoResult" class="muted text-center" hidden>Aucun résultat.</p>
</div>

<script src="assets/js/pro-consultations.js"></script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_back.php';
