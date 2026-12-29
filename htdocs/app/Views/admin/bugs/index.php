<?php echo $this->extend('layout'); ?>
<?php echo $this->section('content'); ?>

<div class="container bug-center">
    <div class="actions-container">
        <a href="<?php echo base_url('/'); ?>" class="btn btn-cancel">Retour aux cartes</a>
    </div>

    <h2>Centre de suivi des bugs</h2>
    <p><?php echo (int) $activeCount; ?> incident(s) à traiter, dont <?php echo (int) $openCount; ?> nouveau(x). Les incidents identiques sont regroupés automatiquement.</p>

    <div class="bug-center-filters">
        <a class="btn btn-cancel" href="<?php echo base_url('a/bugs?status=all'); ?>">Tous</a>
        <a class="btn btn-cancel" href="<?php echo base_url('a/bugs?status=open'); ?>">Nouveaux</a>
        <a class="btn btn-cancel" href="<?php echo base_url('a/bugs?status=in_progress'); ?>">En cours</a>
        <a class="btn btn-cancel" href="<?php echo base_url('a/bugs?status=resolved'); ?>">Résolus</a>
        <a class="btn btn-cancel" href="<?php echo base_url('a/bugs?status=ignored'); ?>">Ignorés</a>
        <a class="btn btn-primary" href="<?php echo base_url('a/bugs/export'.(!empty($currentStatus) ? '?status='.rawurlencode($currentStatus) : '')); ?>">
            <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i> Exporter en Markdown
        </a>
    </div>

    <div class="bug-center-list">
        <?php if (empty($bugs)) { ?>
            <div class="bug-center-empty">Aucun incident trouvé.</div>
        <?php } else {
            foreach ($bugs as $bug) { ?>
            <article class="bug-center-card">
                <header class="bug-center-card-header">
                    <div class="bug-center-title">
                        <span class="bug-center-type"><?php echo esc($bug['type']); ?> · <?php echo esc($bug['severity']); ?></span>
                        <h3><?php echo esc($bug['message'] ?: 'Incident sans titre'); ?></h3>
                    </div>
                    <span class="bug-center-occurrences"><?php echo (int) $bug['occurrences']; ?> occurrence(s)</span>
                </header>

                <div class="bug-center-meta">
                    <div><span>Date</span><strong><?php echo esc($bug['created_at']); ?></strong></div>
                    <div><span>Dernière occurrence</span><strong><?php echo esc($bug['last_seen_at']); ?></strong></div>
                    <div><span>Page / méthode</span><strong><?php echo esc(trim(($bug['http_method'] ?? '').' '.($bug['url'] ?? '')) ?: 'Non renseignée'); ?></strong></div>
                    <div><span>Utilisateur</span><strong><?php echo esc($bug['username'] ?? 'Identité indisponible'); ?></strong></div>
                </div>

                <?php if (!empty($bug['details'])) {
                    $decodedDetails = json_decode($bug['details'], true);
                    $formattedDetails = is_array($decodedDetails)
                        ? json_encode($decodedDetails, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                        : (string) $bug['details'];
                    ?>
                    <section class="bug-center-details">
                        <h4>Détails techniques</h4>
                        <pre><?php echo esc(false !== $formattedDetails ? $formattedDetails : $bug['details']); ?></pre>
                    </section>
                <?php } ?>

                <footer class="bug-center-actions">
                    <form method="post" action="<?php echo base_url('a/bugs/'.(int) $bug['id']); ?>">
                        <?php echo csrf_field(); ?>
                        <label for="bug-status-<?php echo (int) $bug['id']; ?>">Modifier le suivi</label>
                        <select id="bug-status-<?php echo (int) $bug['id']; ?>" name="status" aria-label="Modifier le suivi du bug">
                            <?php foreach (['open' => 'Nouveau', 'in_progress' => 'En cours', 'resolved' => 'Résolu', 'ignored' => 'Ignoré'] as $value => $label) { ?>
                                <option value="<?php echo esc($value); ?>" <?php echo $bug['status'] === $value ? 'selected' : ''; ?>><?php echo esc($label); ?></option>
                            <?php } ?>
                        </select>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </form>
                </footer>
            </article>
        <?php }
            } ?>
    </div>
</div>

<?php echo $this->endSection(); ?>
