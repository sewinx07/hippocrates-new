<?php
declare(strict_types=1);

/** Profil santé du patient et suivi de ses consultations. */
if (!function_exists('h')) {
    function h(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$errors        = $errors ?? [];
$old           = $old ?? [];
$success       = $success ?? '';
$profile       = $profile ?? null;
$doctors       = $doctors ?? [];
$consultations = $consultations ?? [];
$editConsultation = $editConsultation ?? null;

ob_start();
?>
<script src="assets/js/validators.js"></script>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= h($success) ?></div>
<?php endif; ?>
<?php if ($errors !== []): ?>
    <div class="alert alert-danger">
        <strong>Veuillez corriger les erreurs suivantes :</strong>
        <ul class="error-list">
            <?php foreach ($errors as $error): ?>
                <li><?= h($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

    <section>
        <div class="card-header">
            <div>
                <h1>Mon profil santé</h1>
                <p class="muted">Renseignez votre profil : il est indispensable pour planifier une consultation.</p>
            </div>
        </div>

        <div class="grid grid-2">
            <div class="card">
                <h2><?= $profile === null ? 'Créer mon profil' : 'Modifier mon profil' ?></h2>
                <form id="profileForm" method="post" action="index.php?action=mod1_profile_save" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <div class="form-grid">
                        <div class="field">
                            <label for="birthdate">Date de naissance</label>
                            <input type="date" id="birthdate" name="birthdate" max="<?= date('Y-m-d') ?>" value="<?= h($old['birthdate'] ?? $profile?->getBirthdate() ?? '') ?>">
                            <span class="field-error" data-error-for="birthdate"></span>
                        </div>
                        <div class="form-row">
                            <div class="field">
                                <label for="genre">Genre</label>
                                <?php $currentGenre = (string)($old['genre'] ?? $profile?->getGenre() ?? ''); ?>
                                <select id="genre" name="genre">
                                    <option value="">— Choisir —</option>
                                    <?php foreach (HealthProfileController::GENRES as $value => $label): ?>
                                        <option value="<?= h($value) ?>" <?= $currentGenre === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <span class="field-error" data-error-for="genre"></span>
                            </div>
                            <div class="field">
                                <label for="bloodtype">Groupe sanguin</label>
                                <?php $currentBlood = (string)($old['bloodtype'] ?? $profile?->getBloodtype() ?? ''); ?>
                                <select id="bloodtype" name="bloodtype">
                                    <option value="">— Choisir —</option>
                                    <?php foreach (HealthProfileController::BLOOD_TYPES as $group): ?>
                                        <option value="<?= h($group) ?>" <?= $currentBlood === $group ? 'selected' : '' ?>><?= h($group) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <span class="field-error" data-error-for="bloodtype"></span>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="field">
                                <label for="height_cm">Taille en cm (facultatif)</label>
                                <input type="text" inputmode="numeric" id="height_cm" name="height_cm" value="<?= h($old['height_cm'] ?? $profile?->getHeightCm() ?? '') ?>">
                                <span class="field-error" data-error-for="height_cm"></span>
                            </div>
                            <div class="field">
                                <label for="weight_kg">Poids en kg (facultatif)</label>
                                <input type="text" inputmode="decimal" id="weight_kg" name="weight_kg" value="<?= h($old['weight_kg'] ?? $profile?->getWeightKg() ?? '') ?>">
                                <span class="field-error" data-error-for="weight_kg"></span>
                            </div>
                        </div>
                        <div class="btn-row">
                            <button type="submit" class="btn btn-primary"><?= $profile === null ? 'Créer le profil' : 'Enregistrer le profil' ?></button>
                            <?php if ($profile !== null): ?>
                                <button type="submit" form="profileDeleteForm" class="btn btn-danger">Supprimer</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
                <?php if ($profile !== null): ?>
                    <form id="profileDeleteForm" method="post" action="index.php?action=mod1_profile_delete" style="display:none;"
                          data-confirm="Supprimer définitivement votre profil santé et toutes vos consultations ?">
                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    </form>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2>Aperçu du profil santé</h2>
                <?php if ($profile === null): ?>
                    <div class="empty-state">
                        <div class="icon-badge"><?= Hippo::icone('user', 26) ?></div>
                        <p>Aucun profil santé renseigné pour le moment.</p>
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <tbody>
                            <tr><th>Date de naissance</th><td><?= h($profile->getBirthdate() ?? '—') ?><?= $profile->getCalculatedAge() !== null ? ' (' . h($profile->getCalculatedAge()) . ' ans)' : '' ?></td></tr>
                            <tr><th>Genre</th><td><?= h(HealthProfileController::GENRES[$profile->getGenre() ?? ''] ?? '—') ?></td></tr>
                            <tr><th>Groupe sanguin</th><td><?= h($profile->getBloodtype() ?? '—') ?></td></tr>
                            <tr><th>Taille et poids</th><td><?= $profile->getHeightCm() !== null ? h($profile->getHeightCm()) . ' cm' : '—' ?>, <?= $profile->getWeightKg() !== null ? h(str_replace('.', ',', (string)$profile->getWeightKg())) . ' kg' : '—' ?></td></tr>
                            <tr><th>IMC</th><td><?php if ($profile->getBmi() !== null): ?><strong><?= h(number_format($profile->getBmi(), 1, ',', '')) ?></strong> <?php if ($profile->getBmiLabel() !== ''): ?><span class="badge"><?= h($profile->getBmiLabel()) ?></span><?php endif; ?><?php else: ?>Renseignez votre taille et votre poids<?php endif; ?></td></tr>
                            <tr><th>Dernière mise à jour</th><td><?= h($profile->getUpdatedAt() ?? '—') ?></td></tr>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <div class="divider"></div>

        <div class="card-header">
            <div>
                <h2>Mes consultations</h2>
                <p class="muted">Planifiez une consultation avec un médecin et suivez vos prescriptions.</p>
            </div>
        </div>

        <?php if ($profile === null): ?>
            <div class="alert alert-warning" id="profileWarning">
                <strong>&#9888; Profil santé requis.</strong>
                Vous devez d'abord créer votre profil santé (formulaire ci-dessus) pour pouvoir planifier une consultation.
            </div>
        <?php endif; ?>

        <div>
            <div class="card">
                <h3><?= $editConsultation !== null ? 'Modifier la consultation #' . h($editConsultation->getId()) : 'Planifier une consultation' ?></h3>
                <?php
                $formAction  = $editConsultation !== null ? 'mod1_consultation_update' : 'mod1_consultation_create';
                $valDate     = (string)($old['consultationdate'] ?? ($editConsultation?->getInputDate() ?? ''));
                $valDoctor   = (string)($old['doctorid'] ?? ($editConsultation !== null ? (string)$editConsultation->getDoctorid() : ''));
                ?>
                <form id="consultationForm" method="post" action="index.php?action=<?= h($formAction) ?>"<?= $profile === null ? ' data-requires-profile="1"' : '' ?> novalidate>
                    <fieldset style="border:0;padding:0;margin:0;min-width:0;">
                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                        <?php if ($editConsultation !== null): ?>
                            <input type="hidden" name="id" value="<?= h($editConsultation->getId()) ?>">
                        <?php endif; ?>
                        <div class="form-grid">
                            <div class="form-row">
                                <div class="field">
                                    <label for="consultationdate">Date et heure</label>
                                    <input type="datetime-local" id="consultationdate" name="consultationdate" value="<?= h($valDate) ?>">
                                    <span class="field-error" data-error-for="consultationdate"></span>
                                </div>
                                <div class="field">
                                    <label for="doctorid">Médecin</label>
                                    <select id="doctorid" name="doctorid">
                                        <option value="">— Choisir un médecin —</option>
                                        <?php foreach ($doctors as $doc): ?>
                                            <option value="<?= h($doc->getId()) ?>" <?= $valDoctor === (string)$doc->getId() ? 'selected' : '' ?>>
                                                <?= h($doc->getDisplayName()) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <span class="field-error" data-error-for="doctorid"></span>
                                </div>
                            </div>
                            <p class="hint muted">Date future uniquement. La prescription sera rédigée par le médecin après la consultation.</p>
                            <div class="btn-row">
                                <button type="submit" class="btn btn-primary"><?= $editConsultation !== null ? 'Enregistrer les modifications' : 'Planifier la consultation' ?></button>
                                <?php if ($editConsultation !== null): ?>
                                    <a class="btn btn-outline" href="index.php?action=mod1_profile">Annuler</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </fieldset>
                </form>
            </div>

            <div class="card">
                <h3>Historique des consultations</h3>
                <?php if ($consultations === []): ?>
                    <p class="muted">Aucune consultation enregistrée.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Médecin</th>
                                    <th>Statut</th>
                                    <th>Prescription</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($consultations as $c): ?>
                                    <tr>
                                        <td><?= h($c->getFormattedDate()) ?></td>
                                        <td><?= h($c->getDoctorUsername() ?? ('#' . $c->getDoctorid())) ?></td>
                                        <td>
                                            <?php if ($c->isUpcoming()): ?>
                                                <span class="badge pending">À venir</span>
                                            <?php else: ?>
                                                <span class="badge completed">Terminée</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php if ($c->hasPrescription()): ?><?= h($c->getPrescription()) ?><br><a href="index.php?action=mod1_prescription&amp;id=<?= h($c->getId()) ?>">Voir l'ordonnance</a><?php else: ?>—<?php endif; ?></td>
                                        <td>
                                            <?php if ($c->isEditableByPatient()): ?>
                                                <div class="actions">
                                                    <a class="btn btn-sm btn-outline" href="index.php?action=mod1_consultation_edit&amp;id=<?= h($c->getId()) ?>">Modifier</a>
                                                    <form class="inline-form" method="post" action="index.php?action=mod1_consultation_delete" data-confirm="Annuler cette consultation ?">
                                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                                        <input type="hidden" name="id" value="<?= h($c->getId()) ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger">Annuler</button>
                                                    </form>
                                                </div>
                                            <?php else: ?>
                                                <span class="muted">Verrouillée</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <script src="assets/js/profile.js"></script>



<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_front.php';
