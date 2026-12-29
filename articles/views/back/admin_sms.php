<?php require __DIR__ . '/partials/header.php'; ?>
<div class="alert alert-info">
    Mode d'envoi : <strong><?= $driver === 'twilio' ? 'Twilio (réel)' : 'Simulation (journal)' ?></strong>.
    <?php if ($driver !== 'twilio'): ?>Les SMS sont enregistrés dans le journal sans être envoyés. Voir <code>config/sms.php</code> pour activer Twilio.<?php endif; ?>
</div>
<div class="cols cols-wide-right">
    <section class="card">
        <h2>Envoyer un SMS</h2>
        <?php if ($errors): ?>
            <div class="alert alert-danger"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
        <?php endif; ?>
        <form method="post" action="<?= e(url_for('admin_sms_send')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="field">
                <label for="target">Destinataires</label>
                <select id="target" name="target">
                    <option value="all" <?= $old['target'] === 'all' ? 'selected' : '' ?>>Tous les utilisateurs avec téléphone</option>
                    <option value="category" <?= $old['target'] === 'category' ? 'selected' : '' ?>>Abonnés d'une catégorie</option>
                    <option value="single" <?= $old['target'] === 'single' ? 'selected' : '' ?>>Un numéro précis</option>
                </select>
            </div>
            <div class="field">
                <label for="category">Catégorie <small>(si « Abonnés d'une catégorie »)</small></label>
                <select id="category" name="category">
                    <option value="">— Choisir —</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c->getId() ?>" <?= (int) $old['category'] === $c->getId() ? 'selected' : '' ?>><?= e($c->getName()) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="phone">Numéro <small>(si « Un numéro précis »)</small></label>
                <input type="text" id="phone" name="phone" value="<?= e($old['phone']) ?>" placeholder="20 123 456">
            </div>
            <div class="field">
                <label for="message">Message <span class="req">*</span></label>
                <textarea id="message" name="message" rows="4" maxlength="160"><?= e($old['message']) ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Envoyer</button>
        </form>
    </section>
    <section class="card">
        <h2>Journal des SMS <small>30 derniers</small></h2>
        <?php if (!$logs): ?>
            <p class="muted">Aucun SMS pour l'instant.</p>
        <?php else: ?>
        <div class="table-responsive">
        <table class="data-table">
            <thead><tr><th>Date</th><th>Destinataire</th><th>Message</th><th>Statut</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?= e(date('d/m/Y H:i', strtotime((string) $log['created_at']))) ?></td>
                    <td><?= e($log['phone']) ?><?php if (!empty($log['username'])): ?><br><span class="muted"><?= e($log['username']) ?></span><?php endif; ?></td>
                    <td><?= e($log['message']) ?></td>
                    <td><span class="badge <?= e($log['status']) ?>"><?= e(status_label($log['status'])) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
