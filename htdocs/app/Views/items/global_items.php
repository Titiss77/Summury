<?php echo $this->extend('layout'); ?>
<?php echo $this->section('content'); ?>

<div class="actions-container">
    <a href="<?php echo base_url('/'); ?>" onclick="return retourAuxCartes(event, this.href);"
        class="btn btn-cancel">Retour aux cartes</a>
</div>

<div class="php-css-11kxckb">
    <h2>Cartes intéressantes</h2>
    <p class="php-css-1vkpsqq">Voici les cartes publiques créées par la communauté. (Non vérifiées par
        l'Admin).</p>
</div>

<?php if (empty($items)) { ?>
<div class="empty-state">
    <h3 class="php-css-qtsz96">Aucune carte publique à transférer.</h3>
    <p>Les cartes partagées par les utilisateurs apparaîtront ici.</p>
</div>
<?php } else { ?>
<div class="cards-grid">
    <?php foreach ($items as $item) { ?>
    <div class="card fade-in <?php echo 'Terminé' === $item->status ? 'status-completed' : ''; ?>"
        id="card-<?php echo esc($item->id); ?>" data-id="<?php echo esc($item->id); ?>"
        data-status="<?php echo esc($item->status); ?>"
        data-url="<?php echo 'dead' === (string) ($item->link_status ?? '') ? '' : htmlspecialchars($item->getFinalLink()); ?>">

        <?php if ('dead' === (string) ($item->link_status ?? '')) { ?>
        <div class="card-link-block card-link-block--dead" role="button" tabindex="0"
            aria-label="Lien indisponible : site signalé comme mort" title="Ce lien a été déclaré mort.">
        <?php } else { ?>
        <a href="<?php echo htmlspecialchars($item->getFinalLink()); ?>" target="_blank" rel="noopener noreferrer" class="card-link-block">
        <?php } ?>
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

                <h4 class="card-title search-target-title <?php echo !empty($isFuture) ? 'is-future-release' : ''; ?>">
                    <?php echo htmlspecialchars($item->titre); ?><?php if ('dead' === (string) ($item->link_status ?? '')) { ?> <img src="<?php echo base_url('assets/images/link-dead.svg'); ?>" class="card-dead-link-icon" alt="Lien mort" title="Ce lien a été déclaré mort." width="18" height="18" loading="lazy" decoding="async"><?php } ?></h4>

                <?php if ($isFuture) { ?>
                <p class="card-date <?php echo !empty($isFuture) ? 'is-future-release' : ''; ?>">Suivant le : <?php echo $dateSortieFormatted; ?>
                </p>
                <?php } ?>

                <p class="php-css-28y9nb">Status :
                    <span
                        id="status-text-<?php echo $item->id; ?>"><?php echo htmlspecialchars($item->status); ?></span>
                </p>

                <?php
        $isPendingNew = (2 == $item->is_public && auth()->loggedIn() && (int) $item->id_user === (int) auth()->id());
        $hasPendingRevision = isset($pendingRevisionIds[(int) $item->id]);

        if ($isPendingNew || $hasPendingRevision) {
            ?>
                <div
                    class="php-css-ej0hk4">
                    <?php echo $isPendingNew ? "En cours d'inspection (Non public)" : 'Modification en attente de validation'; ?>
                </div>
                <?php } ?>

                <?php if (!empty($item->description)) { ?>
                <p class="card-desc search-target-desc"><?php echo htmlspecialchars($item->description); ?></p>
                <?php } ?>

                <div class="card-badges">
                    <?php if (!empty($item->saison)) { ?>
                    <div class="php-css-1y8tz7n">
                        <span class="badge badge-season">
                            Saison <span
                                id="s-count-<?php echo $item->id; ?>"><?php echo htmlspecialchars((string) $item->saison); ?></span><?php if (!empty($item->total_saisons)) {
                                    echo ' / '.htmlspecialchars((string) $item->total_saisons);
                                } ?>
                        </span>
                        <?php if (!empty($item->total_saisons) && !empty($item->saison)) {
                            $saisons_restantes = max(0, $item->total_saisons - $item->saison);
                            if ($saisons_restantes > 0) {
                                echo '<span class="php-css-1kok0w1">('.$saisons_restantes.' restantes)</span>';
                            } else {
                                echo '<span class="php-css-3s0s19">Terminée</span>';
                            }
                        } ?>
                    </div>
                    <?php } ?>

                    <?php if (!empty($item->episode)) { ?>
                    <div class="php-css-1y8tz7n">
                        <span class="badge badge-episode">
                            Ép. <span
                                id="ep-count-<?php echo $item->id; ?>"><?php echo htmlspecialchars((string) $item->episode); ?></span><span
                                id="ep-total-<?php echo $item->id; ?>"><?php if (!empty($item->total_episodes)) {
                                    echo ' / '.htmlspecialchars((string) $item->total_episodes);
                                } ?></span>

                            <?php if (auth()->loggedIn() && (int) $item->id_user === (int) auth()->id()) { ?>
                            <button type="button" class="btn-increment btn-increment-episode"
                                data-id="<?php echo $item->id; ?>">+1</button>
                            <?php } ?>
                        </span>

                        <?php if (!empty($item->total_episodes) && !empty($item->episode)) {
                            $restants = max(0, $item->total_episodes - $item->episode);
                            if ($restants > 0) {
                                echo '<span class="php-css-1kok0w1">('.$restants.' restants)</span>';
                            } else {
                                echo '<span class="php-css-3s0s19">Terminé</span>';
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
        <?php echo 'dead' === (string) ($item->link_status ?? '') ? '</div>' : '</a>'; ?>

        <div class="card-actions-bottom php-css-1bm3fuh">
            <?php if (!empty($canManageTransfers)) { ?>
            <form action="<?php echo base_url('g/'.(int) $item->id.'/leave'); ?>" method="post"
                class="php-css-cucers">
                <?php echo csrf_field(); ?>
                <button type="submit" class="btn-icon btn-leave-sm php-css-1en0y2t"
                   >Laisser</button>
            </form>
            <?php } ?>
            <form action="<?php echo base_url('u/'.esc($item->id)); ?>" method="post"
                class="php-css-cucers">
                <?php echo csrf_field(); ?>
                <button type="submit" class="btn-icon btn-edit-sm php-css-1en0y2t"
                   >S'approprier
                    la
                    carte (Admin)</button>
            </form>
        </div>
    </div>
    <?php } ?>
</div>
<?php } ?>

<?php if (!empty($canManageTransfers)) { ?>
<section class="php-css-8fhz6p">
    <h3>Cartes transférées à l’administration</h3>
    <?php if (empty($transferredItems)) { ?>
    <p class="php-css-1vkpsqq">Aucune carte transférée à rendre pour le moment.</p>
    <?php } else { ?>
    <div class="php-css-kyrhup">
        <?php foreach ($transferredItems as $transferredItem) { ?>
        <div class="card-actions-bottom php-css-1ghf6a2"
           >
            <div>
                <strong><?php echo htmlspecialchars($transferredItem->titre); ?></strong>
                <span class="php-css-1vkpsqq"> — propriétaire d’origine :
                    <?php echo htmlspecialchars((string) $transferredItem->original_owner_name); ?></span>
            </div>
            <form action="<?php echo base_url('g/'.(int) $transferredItem->id.'/return'); ?>" method="post"
                class="php-css-cucers">
                <?php echo csrf_field(); ?>
                <button type="submit" class="btn-icon btn-edit-sm php-css-1en0y2t"
                   >Rendre à son propriétaire</button>
            </form>
        </div>
        <?php } ?>
    </div>
    <?php } ?>
</section>
<?php } ?>

<?php if (!empty($canManageTransfers)) { ?>
<section class="php-css-1qo4d1q">
    <h3>Cartes ignorées</h3>
    <?php if (empty($ignoredItems)) { ?>
    <p class="php-css-1vkpsqq">Aucune carte ignorée.</p>
    <?php } else { ?>
    <div class="php-css-kyrhup">
        <?php foreach ($ignoredItems as $ignoredItem) { ?>
        <div class="card-actions-bottom php-css-1ghf6a2"
           >
            <div>
                <strong><?php echo htmlspecialchars($ignoredItem->titre); ?></strong>
                <span class="php-css-1vkpsqq"> — propriétaire :
                    <?php echo htmlspecialchars((string) ($ignoredItem->owner_name ?? 'Compte supprimé')); ?></span>
            </div>
            <form action="<?php echo base_url('g/'.(int) $ignoredItem->id.'/reconsider'); ?>" method="post"
                class="php-css-cucers">
                <?php echo csrf_field(); ?>
                <button type="submit" class="btn-icon btn-edit-sm php-css-1en0y2t"
                   >Reproposer</button>
            </form>
        </div>
        <?php } ?>
    </div>
    <?php } ?>
</section>
<?php } ?>

<script>
document.addEventListener('click', function (event) {
    const deadCard = event.target.closest('.card-link-block--dead');
    if (deadCard) {
        event.preventDefault();
        alert('Le site à été signalé comme mort');
    }
});

document.addEventListener('keydown', function (event) {
    if ((event.key === 'Enter' || event.key === ' ') && event.target.matches('.card-link-block--dead')) {
        event.preventDefault();
        alert('Le site à été signalé comme mort');
    }
});
</script>

<script>
window.siteSupportedDomains = <?php echo json_encode($supportedDomains ?? []); ?>;
</script>

<?php echo $this->endSection(); ?>
