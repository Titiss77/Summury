<?php
echo $this->extend('layout');
echo $this->section('content');

$stats = $dashboardStats ?? [];
$inProgress = (int) ($stats['status_en_cours'] ?? 0);
$toWatch = (int) ($stats['status_a_voir'] ?? 0);
$completed = (int) ($stats['status_termine'] ?? 0);
$total = (int) ($stats['total_items'] ?? 0);
?>



<main class="dashboard-page">
    <section class="dashboard-welcome">
        <p class="dashboard-eyebrow">Votre espace Summury</p>
        <h2>Ravi de vous revoir, <?php echo esc($dashboardUsername); ?>.</h2>
        <p>Retrouvez votre collection, reprenez vos séries et gardez un œil sur les prochaines sorties depuis un seul endroit.</p>
        <div class="dashboard-quick-actions">
            <a class="dashboard-primary-action" href="<?php echo base_url('m'); ?>">＋ Ajouter une œuvre</a>
            <a class="dashboard-secondary-action" href="<?php echo base_url('p'); ?>">Voir mon profil</a>
            <a class="dashboard-secondary-action" href="<?php echo base_url('community'); ?>">Communauté</a>
        </div>
    </section>

    <section class="dashboard-stats" aria-label="Résumé de votre collection">
        <article class="dashboard-stat">
            <span class="dashboard-stat-label">Œuvres enregistrées</span>
            <strong class="dashboard-stat-value"><?php echo number_format($total, 0, ',', ' '); ?></strong>
            <span class="dashboard-stat-note">Dans votre collection</span>
        </article>
        <article class="dashboard-stat">
            <span class="dashboard-stat-label">En cours</span>
            <strong class="dashboard-stat-value"><?php echo number_format($inProgress, 0, ',', ' '); ?></strong>
            <span class="dashboard-stat-note">À reprendre</span>
        </article>
        <article class="dashboard-stat">
            <span class="dashboard-stat-label">À découvrir</span>
            <strong class="dashboard-stat-value"><?php echo number_format($toWatch, 0, ',', ' '); ?></strong>
            <span class="dashboard-stat-note">Dans votre liste</span>
        </article>
        <article class="dashboard-stat">
            <span class="dashboard-stat-label">Terminées</span>
            <strong class="dashboard-stat-value"><?php echo number_format($completed, 0, ',', ' '); ?></strong>
            <span class="dashboard-stat-note">Déjà parcourues</span>
        </article>
    </section>

    <section class="dashboard-section">
        <div class="dashboard-section-heading">
            <div>
                <h3>Reprendre là où vous en étiez</h3>
                <p>Vos dernières œuvres marquées comme « En cours ».</p>
            </div>
            <a class="dashboard-text-link" href="<?php echo base_url('p'); ?>">Ma collection →</a>
        </div>

        <?php if (!empty($dashboardItems)) { ?>
        <div class="dashboard-items">
            <?php foreach ($dashboardItems as $item) {
                $divisionName = mb_strtolower((string) ($item->division_nom ?? ''));
                $isManga = str_contains($divisionName, 'manga');
                // Les mangas utilisent le compteur de chapitres local : episode_global concerne les séries synchronisées.
                $currentProgress = max(0, (int) ($item->episode ?? 0));
                $totalProgress = max(0, (int) ($item->total_episodes ?? 0));
                $progress = $totalProgress > 0
                    ? min(100, max(0, (($currentProgress - 1) / $totalProgress) * 100))
                    : null;
                if ('Terminé' === (string) $item->status) {
                    $progress = 100;
                }
                if ($isManga) {
                    $progressLabel = $currentProgress > 0
                        ? 'Chapitre '.$currentProgress.($totalProgress > 0 ? ' / '.$totalProgress : '')
                        : 'Progression non renseignée';
                } else {
                    $season = trim((string) ($item->saison ?? ''));
                    $seasonLabel = '' !== $season
                        ? 'S'.(ctype_digit($season) ? str_pad($season, 2, '0', STR_PAD_LEFT) : $season)
                        : 'S--';
                    $progressLabel = $currentProgress > 0
                        ? $seasonLabel.' · EP '.$currentProgress.($totalProgress > 0 ? ' / '.$totalProgress : '')
                        : ($seasonLabel.' · Progression non renseignée');
                }
                ?>
            <article class="dashboard-item">
                <?php if (!empty($item->image)) { ?>
                    <img src="<?php echo esc($item->image); ?>" alt="" loading="lazy" decoding="async">
                <?php } else { ?>
                    <div class="dashboard-item-placeholder" aria-hidden="true">▧</div>
                <?php } ?>
                <div class="dashboard-item-content">
                    <span class="dashboard-item-category"><?php echo esc($item->division_nom ?? 'Collection'); ?></span>
                    <h4 class="dashboard-item-title"><?php echo esc($item->titre); ?><?php if ('dead' === (string) ($item->link_status ?? '')) { ?> <img src="<?php echo base_url('assets/images/link-dead.svg'); ?>" class="card-dead-link-icon" alt="Lien mort" title="Ce lien a été déclaré mort." width="18" height="18" loading="lazy" decoding="async"><?php } ?></h4>
                    <p class="dashboard-item-meta">
                        <?php echo esc($progressLabel); ?>
                    </p>
                    <?php if (null !== $progress) { ?>
                    <div class="dashboard-item-progress" role="progressbar" aria-label="Progression de <?php echo esc($item->titre); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int) round($progress); ?>">
                        <span class="progress-width-<?php echo (int) round($progress); ?>"></span>
                    </div>
                    <?php } ?>
                    <?php if ('dead' === (string) ($item->link_status ?? '')) { ?>
                    <span class="dashboard-item-action dashboard-item-action--disabled" aria-disabled="true" title="Ce lien a été déclaré mort.">Lien indisponible</span>
                    <?php } else { ?>
                    <a class="dashboard-item-action" href="<?php echo esc($item->getFinalLink()); ?>" target="_blank" rel="noopener noreferrer">Reprendre ↗</a>
                    <?php } ?>
                </div>
            </article>
            <?php } ?>
        </div>
        <?php } else { ?>
        <div class="dashboard-empty">
            <strong>Rien à reprendre pour le moment.</strong>
            Ajoutez une œuvre ou changez le statut d'une carte pour la retrouver ici.
            <div class="php-css-1szjopp"><a class="dashboard-text-link" href="<?php echo base_url('m'); ?>">Ajouter une œuvre →</a></div>
        </div>
        <?php } ?>
    </section>

    <section class="dashboard-section">
        <div class="dashboard-section-heading">
            <div>
                <h3>Prochaines sorties</h3>
                <p>Les dates à venir enregistrées dans votre collection.</p>
            </div>
        </div>
        <?php if (!empty($upcomingReleases)) { ?>
        <div class="dashboard-releases">
            <?php foreach ($upcomingReleases as $release) { ?>
            <article class="dashboard-release">
                <div class="php-css-5ew4ww">
                    <div class="dashboard-release-title"><?php echo esc($release->titre); ?></div>
                    <span class="dashboard-release-category"><?php echo esc($release->division_nom ?? 'Collection'); ?></span>
                </div>
                <time class="dashboard-release-date" datetime="<?php echo esc(date('c', strtotime($release->date_sortie))); ?>">
                    <?php echo esc(date('d/m/Y à H:i', strtotime($release->date_sortie))); ?>
                </time>
            </article>
            <?php } ?>
        </div>
        <?php } else { ?>
        <div class="dashboard-empty">Aucune sortie future n'est renseignée dans votre collection.</div>
        <?php } ?>
    </section>
</main>

<?php echo $this->endSection(); ?>
