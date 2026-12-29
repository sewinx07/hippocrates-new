<?php
declare(strict_types=1);

/**
 * Back Office ADMIN : gestion des utilisateurs (patients et professionnels).
 * Lister, créer et supprimer. Aucune modification de profil n'est possible.
 */
if (!function_exists('h')) {
    function h(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$users   = $users ?? [];
$stats   = $stats ?? ['total' => 0, 'patients' => 0, 'professionals' => 0];
$errors  = $errors ?? [];
$old     = $old ?? [];
$success = $success ?? '';
$roleLabels = ['user' => 'Patient', 'professionnel' => 'Professionnel'];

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
    <div class="stat-card petrol"><div class="stat-label">Utilisateurs</div><div class="stat-value"><?= h($stats['total']) ?></div><span class="stat-icon"><?= Hippo::icone('users') ?></span></div>
    <div class="stat-card"><div class="stat-label">Patients</div><div class="stat-value"><?= h($stats['patients']) ?></div><span class="stat-icon"><?= Hippo::icone('user') ?></span></div>
    <div class="stat-card anthracite"><div class="stat-label">Professionnels</div><div class="stat-value"><?= h($stats['professionals']) ?></div><span class="stat-icon"><?= Hippo::icone('stetho') ?></span></div>
</div>

<div class="card">
    <div class="card-header"><h2>Créer un compte</h2></div>
    <form id="createUserForm" method="post" action="index.php?action=mod1_admin_users_create" novalidate>
        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
        <div class="form-grid">
            <div class="form-row">
                <div class="field">
                    <label for="username">Nom d'utilisateur</label>
                    <input type="text" id="username" name="username" value="<?= h($old['username'] ?? '') ?>">
                    <span class="field-error" data-error-for="username"></span>
                </div>
                <div class="field">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" value="<?= h($old['email'] ?? '') ?>">
                    <span class="field-error" data-error-for="email"></span>
                </div>
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" autocomplete="new-password">
                    <span class="hint">8 caractères minimum, une majuscule, une minuscule et un chiffre.</span>
                    <span class="field-error" data-error-for="password"></span>
                </div>
                <div class="field">
                    <label for="role">Rôle</label>
                    <select id="role" name="role">
                        <?php foreach ($roleLabels as $value => $label): ?>
                            <option value="<?= h($value) ?>" <?= ($old['role'] ?? 'user') === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-error" data-error-for="role"></span>
                </div>
            </div>
            <div><button type="submit" class="btn btn-primary">Créer le compte</button></div>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header"><h2>Liste des utilisateurs</h2><span class="badge"><?= h(count($users)) ?> compte(s)</span></div>
    <div class="alert alert-info">Bloquer un compte lui retire l'accès à tous les modules. Le supprimer efface aussi son profil santé et ses consultations.</div>

    <div class="btn-row" style="margin-bottom:14px;">
        <button type="button" class="btn btn-sm btn-primary" data-filter-role="all">Tous</button>
        <button type="button" class="btn btn-sm btn-outline" data-filter-role="user">Patients</button>
        <button type="button" class="btn btn-sm btn-outline" data-filter-role="professionnel">Professionnels</button>
        <input type="search" id="userSearch" placeholder="Rechercher…" aria-label="Rechercher un utilisateur" style="max-width:260px;">
    </div>

    <div class="table-responsive">
        <table class="data-table" id="usersTable">
            <thead>
                <tr><th>ID</th><th>Utilisateur</th><th>E-mail</th><th>Rôle</th><th>Statut</th><th>Créé le</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php if ($users === []): ?>
                    <tr><td colspan="7" class="text-center muted">Aucun utilisateur.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <tr data-role="<?= h($user->getRole()) ?>" data-search="<?= h(mb_strtolower($user->getUsername() . ' ' . $user->getFullName() . ' ' . $user->getEmail())) ?>">
                            <td>#<?= h($user->getId()) ?></td>
                            <td><strong><?= h($user->getUsername()) ?></strong><?php if ($user->getFullName() !== ''): ?><br><span class="muted"><?= h($user->getFullName()) ?></span><?php endif; ?></td>
                            <td><?= h($user->getEmail()) ?></td>
                            <td>
                                <?php if ($user->getRole() === 'professionnel'): ?>
                                    <span class="badge pro">Professionnel</span>
                                <?php else: ?>
                                    <span class="badge">Patient</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= h($user->getStatus()) ?>"><?= $user->getStatus() === 'active' ? 'Actif' : 'Bloqué' ?></span></td>
                            <td class="nowrap"><?= h($user->getCreatedAt() !== null ? date('d/m/Y', (int)strtotime($user->getCreatedAt())) : '—') ?></td>
                            <td><div class="actions">
                                <form method="post" action="index.php?action=mod1_admin_users_status">
                                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= h($user->getId()) ?>">
                                    <button type="submit" class="btn btn-sm btn-outline"><?= $user->getStatus() === 'active' ? 'Bloquer' : 'Débloquer' ?></button>
                                </form>
                                <form class="inline-form" method="post" action="index.php?action=mod1_admin_users_delete"
                                      data-confirm="Supprimer définitivement « <?= h($user->getUsername()) ?> » ?">
                                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= h($user->getId()) ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                                </form></div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <p id="usersNoResult" class="muted text-center" hidden>Aucun résultat.</p>
</div>

<script src="assets/js/admin-users.js"></script>

<?php
$content = ob_get_clean();
$pageActions = '<a class="btn btn-outline" href="index.php?action=mod1_admin_users_export">' . Hippo::icone('download') . ' Exporter en CSV</a>';
require dirname(__DIR__) . '/layouts/layout_back.php';
