<?php echo $this->extend('layout'); ?>
<?php echo $this->section('content'); ?>

<div class="actions-container">
    <a href="<?php echo base_url('/'); ?>" onclick="return retourAuxCartes(event, this.href);"
        class="btn btn-cancel">Retour aux cartes</a>
</div>

<div style="margin-bottom: 2.5rem;">
    <h2>Cartes intéressantes</h2>
    <p style="color: var(--text-muted);">Voici les cartes publiques créées par la communauté. (Non vérifiées par
        l'Admin).</p>
</div>

<?php if (empty($items)) { ?>
<div class="empty-state">
    <h3 style="color: var(--text-main);">Aucune carte publique à transférer.</h3>
    <p>Les cartes partagées par les utilisateurs apparaîtront ici.</p>
</div>
<?php } else { ?>
<div class="cards-grid">
    <?php foreach ($items as $item) { ?>
    <div class="card fade-in <?php echo 'Terminé' === $item->status ? 'status-completed' : ''; ?>"
        id="card-<?php echo esc($item->id); ?>" data-id="<?php echo esc($item->id); ?>"
        data-status="<?php echo esc($item->status); ?>"
        data-url="<?php echo htmlspecialchars($item->getFinalLink()); ?>">

        <a href="<?php echo htmlspecialchars($item->getFinalLink()); ?>" target="_blank" rel="noopener noreferrer" class="card-link-block">
            <div class="card-body">
                <?php
                $isFuture = false;
                $dateSortieFormatted = '';
                $textColor = '';

                if (!empty($item->date_sortie)) {
                    $timezone = new DateTimeZone('Europe/Paris');
                    $dateSortie = new DateTime($item->date_sortie, $timezone);
                    $now = new DateTime('now', $timezone);
                    if ($dateSortie > $now) {
                        $isFuture = true;
                        $dateSortieFormatted = $dateSortie->format('d/m/Y à H:i');
                        $textColor = 'color: var(--danger);';
                    }
                }
                ?>

                <h4 class="card-title search-target-title" style="<?php echo $textColor; ?>">
                    <?php echo htmlspecialchars($item->titre); ?></h4>

                <?php if ($isFuture) { ?>
                <p class="card-date" style="<?php echo $textColor; ?>">Suivant le : <?php echo $dateSortieFormatted; ?>
                </p>
                <?php } ?>

                <p style="font-size: 0.8rem; color: var(--text-muted); margin: 0;">Status :
                    <span
                        id="status-text-<?php echo $item->id; ?>"><?php echo htmlspecialchars($item->status); ?></span>
                </p>

                <?php
                $isPendingNew = (2 == $item->is_public && auth()->loggedIn() && (int) $item->id_user === (int) auth()->id());
                $hasPendingRevision = isset($pendingRevisionIds[(int) $item->id]);

                if ($isPendingNew || $hasPendingRevision) {
                    ?>
                <div
                    style="background-color: var(--warning); color: var(--text-main); padding: 3px 8px; border-radius: var(--radius-md); font-size: 0.8rem; display: inline-block; margin-top: 5px; margin-bottom: 5px;">
                    <?php echo $isPendingNew ? "En cours d'inspection (Non public)" : 'Modification en attente de validation'; ?>
                </div>
                <?php } ?>

                <?php if (!empty($item->description)) { ?>
                <p class="card-desc search-target-desc"><?php echo htmlspecialchars($item->description); ?></p>
                <?php } ?>

                <div class="card-badges">
                    <?php if (!empty($item->saison)) { ?>
                    <div style="display: flex; flex-direction: column; align-items: center;">
                        <span class="badge badge-season">
                            Saison <span
                                id="s-count-<?php echo $item->id; ?>"><?php echo htmlspecialchars((string) $item->saison); ?></span><?php if (!empty($item->total_saisons)) {
                                    echo ' / ' . htmlspecialchars((string) $item->total_saisons);
                                } ?>
                        </span>
                        <?php if (!empty($item->total_saisons) && !empty($item->saison)) {
                            $saisons_restantes = max(0, $item->total_saisons - $item->saison);
                            if ($saisons_restantes > 0) {
                                echo "<span style='font-size: 0.75rem; color: var(--text-muted); display: block; margin-top: 4px; font-weight: 500;'>({$saisons_restantes} restantes)</span>";
                            } else {
                                echo "<span style='font-size: 0.75rem; color: var(--success); display: block; margin-top: 4px; font-weight: 500;'>Terminée</span>";
                            }
                        } ?>
                    </div>
                    <?php } ?>

                    <?php if (!empty($item->episode)) { ?>
                    <div style="display: flex; flex-direction: column; align-items: center;">
                        <span class="badge badge-episode">
                            Ép. <span
                                id="ep-count-<?php echo $item->id; ?>"><?php echo htmlspecialchars((string) $item->episode); ?></span><span
                                id="ep-total-<?php echo $item->id; ?>"><?php if (!empty($item->total_episodes)) {
                                    echo ' / ' . htmlspecialchars((string) $item->total_episodes);
                                } ?></span>

                            <?php if (auth()->loggedIn() && (int) $item->id_user === (int) auth()->id()) { ?>
                            <button type="button" class="btn-increment btn-increment-episode"
                                data-id="<?php echo $item->id; ?>">+1</button>
                            <?php } ?>
                        </span>

                        <?php if (!empty($item->total_episodes) && !empty($item->episode)) {
                            $restants = max(0, $item->total_episodes - $item->episode);
                            if ($restants > 0) {
                                echo "<span style='font-size: 0.75rem; color: var(--text-muted); display: block; margin-top: 4px; font-weight: 500;'>({$restants} restants)</span>";
                            } else {
                                echo "<span style='font-size: 0.75rem; color: var(--success); display: block; margin-top: 4px; font-weight: 500;'>Terminé</span>";
                            }
                        } ?>
                    </div>
                    <?php } ?>
                </div>
            </div>

            <?php if (!empty($item->image)) { ?>
            <div class="card-image">
                <img src="<?php echo htmlspecialchars($item->image); ?>"
                    alt="<?php echo htmlspecialchars($item->titre); ?>" class="image-view" loading="lazy"
                    decoding="async" fetchpriority="low">
            </div>
            <?php } ?>
        </a>

        <div class="card-actions-bottom" style="justify-content: space-between;">
            <?php if (!empty($canManageTransfers)) { ?>
            <form action="<?php echo base_url('g/' . (int) $item->id . '/leave'); ?>" method="post"
                style="display: inline; margin: 0;">
                <?php echo csrf_field(); ?>
                <button type="submit" class="btn-icon btn-leave-sm"
                    style="background: none; border: none; padding: 0; cursor: pointer; font-family: inherit;">Laisser</button>
            </form>
            <?php } ?>
            <form action="<?php echo base_url('u/' . esc($item->id)); ?>" method="post"
                style="display: inline; margin: 0;">
                <?php echo csrf_field(); ?>
                <button type="submit" class="btn-icon btn-edit-sm"
                    style="background: none; border: none; padding: 0; cursor: pointer; font-family: inherit;">S'approprier
                    la
                    carte (Admin)</button>
            </form>
        </div>
    </div>
    <?php } ?>
</div>
<?php } ?>

<?php if (!empty($canManageTransfers)) { ?>
<section style="margin-top: 3rem;">
    <h3>Cartes transférées à l’administration</h3>
    <?php if (empty($transferredItems)) { ?>
    <p style="color: var(--text-muted);">Aucune carte transférée à rendre pour le moment.</p>
    <?php } else { ?>
    <div style="display: grid; gap: 0.75rem;">
        <?php foreach ($transferredItems as $transferredItem) { ?>
        <div class="card-actions-bottom"
            style="justify-content: space-between; border: 1px solid var(--border-color); border-radius: var(--radius-md);">
            <div>
                <strong><?php echo htmlspecialchars($transferredItem->titre); ?></strong>
                <span style="color: var(--text-muted);"> — propriétaire d’origine :
                    <?php echo htmlspecialchars((string) $transferredItem->original_owner_name); ?></span>
            </div>
            <form action="<?php echo base_url('g/' . (int) $transferredItem->id . '/return'); ?>" method="post"
                style="display: inline; margin: 0;">
                <?php echo csrf_field(); ?>
                <button type="submit" class="btn-icon btn-edit-sm"
                    style="background: none; border: none; padding: 0; cursor: pointer; font-family: inherit;">Rendre à son propriétaire</button>
            </form>
        </div>
        <?php } ?>
    </div>
    <?php } ?>
</section>
<?php } ?>

<?php if (!empty($canManageTransfers)) { ?>
<section style="margin-top: 2rem;">
    <h3>Cartes ignorées</h3>
    <?php if (empty($ignoredItems)) { ?>
    <p style="color: var(--text-muted);">Aucune carte ignorée.</p>
    <?php } else { ?>
    <div style="display: grid; gap: 0.75rem;">
        <?php foreach ($ignoredItems as $ignoredItem) { ?>
        <div class="card-actions-bottom"
            style="justify-content: space-between; border: 1px solid var(--border-color); border-radius: var(--radius-md);">
            <div>
                <strong><?php echo htmlspecialchars($ignoredItem->titre); ?></strong>
                <span style="color: var(--text-muted);"> — propriétaire :
                    <?php echo htmlspecialchars((string) ($ignoredItem->owner_name ?? 'Compte supprimé')); ?></span>
            </div>
            <form action="<?php echo base_url('g/' . (int) $ignoredItem->id . '/reconsider'); ?>" method="post"
                style="display: inline; margin: 0;">
                <?php echo csrf_field(); ?>
                <button type="submit" class="btn-icon btn-edit-sm"
                    style="background: none; border: none; padding: 0; cursor: pointer; font-family: inherit;">Reproposer</button>
            </form>
        </div>
        <?php } ?>
    </div>
    <?php } ?>
</section>
<?php } ?>

<script>
window.siteSupportedDomains = <?php echo json_encode($supportedDomains ?? []); ?>;
</script>

<?php echo $this->endSection(); ?>
