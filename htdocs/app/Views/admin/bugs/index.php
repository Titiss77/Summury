<?php echo $this->extend('layout'); ?>
<?php echo $this->section('content'); ?>

<div class="container php-css-1syhumo">
    <div class="actions-container">
        <a href="<?php echo base_url('/'); ?>" class="btn btn-cancel">Retour aux cartes</a>
    </div>

    <h2>Centre de suivi des bugs</h2>
    <p><?php echo (int) $activeCount; ?> incident(s) à traiter, dont <?php echo (int) $openCount; ?> nouveau(x). Les incidents identiques sont regroupés automatiquement.</p>

    <div class="php-css-1lqqmtd">
        <a class="btn btn-cancel" href="<?php echo base_url('a/bugs'); ?>">Tous</a>
        <a class="btn btn-cancel" href="<?php echo base_url('a/bugs?status=open'); ?>">Nouveaux</a>
        <a class="btn btn-cancel" href="<?php echo base_url('a/bugs?status=in_progress'); ?>">En cours</a>
        <a class="btn btn-cancel" href="<?php echo base_url('a/bugs?status=resolved'); ?>">Résolus</a>
        <a class="btn btn-cancel" href="<?php echo base_url('a/bugs?status=ignored'); ?>">Ignorés</a>
        <a class="btn btn-primary" href="<?php echo base_url('a/bugs/export' . (!empty($currentStatus) ? '?status=' . rawurlencode($currentStatus) : '')); ?>">
            <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i> Exporter en Markdown
        </a>
    </div>

    <div class="admin-table-container fade-in">
        <table class="admin-table">
            <thead><tr>
                <th>Date / dernière occurrence</th><th>Type</th><th>Incident</th><th>Page / méthode</th>
                <th>Utilisateur</th><th>Occurrences</th><th>Statut</th><th>Actions</th>
            </tr></thead>
            <tbody>
            <?php if (empty($bugs)) { ?>
                <tr><td colspan="8">Aucun incident trouvé.</td></tr>
            <?php } else { foreach ($bugs as $bug) { ?>
                <tr>
                    <td><?php echo esc($bug['created_at']); ?><br><small>Vu : <?php echo esc($bug['last_seen_at']); ?></small></td>
                    <td><?php echo esc($bug['type']); ?><br><small><?php echo esc($bug['severity']); ?></small></td>
                    <td>
                        <strong><?php echo esc($bug['message']); ?></strong>
                        <?php if (!empty($bug['details'])) { ?>
                            <details><summary>Détails techniques</summary><pre style="white-space:pre-wrap;max-width:520px;overflow:auto"><?php echo esc(json_encode(json_decode($bug['details'], true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?></pre></details>
                        <?php } ?>
                    </td>
                    <td><?php echo esc($bug['http_method'] . ' ' . $bug['url']); ?></td>
                    <td><?php echo esc($bug['username'] ?? 'Invité'); ?><br><small><?php echo esc($bug['browser'] ?? ''); ?></small></td>
                    <td><?php echo (int) $bug['occurrences']; ?></td>
                    <td><?php echo esc($bug['status']); ?></td>
                    <td>
                        <form method="post" action="<?php echo base_url('a/bugs/' . (int) $bug['id']); ?>">
                            <?php echo csrf_field(); ?>
                            <select name="status" aria-label="Statut du bug">
                                <?php foreach (['open' => 'Nouveau', 'in_progress' => 'En cours', 'resolved' => 'Résolu', 'ignored' => 'Ignoré'] as $value => $label) { ?>
                                    <option value="<?php echo esc($value); ?>" <?php echo $bug['status'] === $value ? 'selected' : ''; ?>><?php echo esc($label); ?></option>
                                <?php } ?>
                            </select>
                            <button type="submit" class="btn btn-primary">Enregistrer</button>
                        </form>
                    </td>
                </tr>
            <?php } } ?>
            </tbody>
        </table>
    </div>
</div>

<?php echo $this->endSection(); ?>
