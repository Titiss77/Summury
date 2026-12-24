<?php
use App\Models\ItemModel;

if (empty($isAjax)) { ?>
<?php echo $this->extend('layout'); ?>
<?php echo $this->section('content'); ?>
<?php } ?>

<?php if (!auth()->loggedIn()) { ?>
<!-- VUE VISITEURS : Présentation et invitation à créer un compte -->
<div class="landing-hero fade-in shadow-card php-css-10v9ukx"
   >
    <h2
        class="php-css-bb6vz4">
        Centralisez vos œuvres et <span class="php-css-19irvnf">suivez votre progression</span>
    </h2>
    <p
        class="php-css-12bd9ge">
        <?php echo env('SITENAME'); ?> est votre tableau de bord personnel. Organisez vos séries, films, animes, mangas
        et liens favoris.
        Gérez automatiquement les métadonnées, gérez vos statuts de visionnage et explorez les collections publiques !
    </p>
    <div class="php-css-u31oq7">
        <a href="<?php echo base_url('y'); ?>" class="btn btn-primary php-css-3b42qz"
           >Créer mon compte gratuit</a>
        <a href="<?php echo base_url('z'); ?>" class="btn btn-cancel php-css-3b42qz">Me
            connecter</a>
    </div>
</div>

<div class="public-invitation fade-in php-css-108bvwu">
    <h3 class="php-css-zc35u9">Explorez les cartes publiques</h3>
    <p class="php-css-t00jq">
        Naviguez via les onglets ci-dessus pour découvrir les liens, outils et recommandations partagés par la
        communauté <?php echo env('SITENAME'); ?>.
    </p>
</div>
<?php } else { ?>
<!-- VUE UTILISATEUR CONNECTÉ : Notifications de sorties -->
<?php if (!empty($passedReleases)) { ?>
<div class="php-css-ud271p">
    <?php
    foreach ($passedReleases as $release) {
        $releaseKey = $release->id.'_'.strtotime($release->date_sortie);
        ?>
    <span class="release-badge php-css-pziu1m" data-key="<?php echo $releaseKey; ?>"

        title="Cliquez pour masquer">
        🔥 <strong><?php echo htmlspecialchars($release->titre ?? ''); ?></strong>
        (<?php echo htmlspecialchars($release->nom ?? ''); ?>)
    </span>
    <?php } ?>
</div>
<?php } ?>
<?php } ?>

<!-- AFFICHAGE DES CARTES (État vide ou Grille) -->
<?php if (empty($groupedItems)) { ?>
<?php if (auth()->loggedIn()) { ?>
<div class="empty-state">
    <h2>Vous n'avez pas encore de cartes.</h2>
    <p>Commencez par en ajouter une !</p>
    <br>
    <a href="<?php echo base_url('m'); ?>" class="btn btn-success">+ Ajouter une carte</a>
</div>
<?php } else { ?>
<div class="empty-state php-css-1qo4d1q">
    <h3 class="php-css-qtsz96">Aucune carte publique dans cette catégorie.</h3>
    <p>Créez un compte pour partager les vôtres !</p>
</div>
<?php } ?>
<?php } else { ?>

<!-- Bandeau discret affiché uniquement lorsqu'une recherche ou un filtre est actif -->
<div id="active-filters-bar" class="active-filters-bar" hidden>
    <div id="active-filters-summary" class="active-filters-summary"></div>
    <button type="button" id="btn-clear-active-filters" class="active-filters-reset">Réinitialiser</button>
</div>

<?php
    $openDivision = $_GET['open'] ?? null;
    $openSub = $_GET['subopen'] ?? null;
    ?>

<!-- Boucle principale d'affichage : Header > Division > Sous-catégories > Cartes -->
<?php foreach ($groupedItems as $headerName => $divisions) { ?>
<section class="header-section">
    <div class="header-section-heading">
        <h2 class="header-title"><?php echo htmlspecialchars($headerName); ?></h2>
        <button type="button" class="accordion-toggle-all" data-accordion-toggle aria-expanded="false">
            Tout déplier
        </button>
    </div>
    <?php
        foreach ($divisions as $divisionName => $subCategories) {
            $currentDivisionId = null;
            foreach ($subCategories as $items) {
                if (!empty($items)) {
                    $currentDivisionId = $items[0]->id_division;

                    break;
                }
            }
            $isOpen = ($openDivision && $openDivision == $currentDivisionId) ? 'open' : '';
            $hasMultipleGroups = count($subCategories) > 1;
            ?>
    <details class="division-section" id="div-<?php echo $currentDivisionId; ?>" <?php echo $isOpen; ?>>
        <summary class="division-title">
            <span class="toggle-icon">&#x25B6;</span> <?php echo htmlspecialchars($divisionName); ?>
        </summary>
        <div class="division-body sortable-division" data-division-id="<?php echo $currentDivisionId; ?>">
            <?php
                foreach ($subCategories as $subCatName => $items) {
                    $isSansSub = ('Sans sous-catégorie' === $subCatName);
                    $displayTitle = $isSansSub ? 'Autres cartes' : $subCatName;
                    $opacity = $isSansSub ? '0.6' : '0.9';
                    $lineOpacity = $isSansSub ? '0.4' : '0.7';
                    $useDetails = (!$isSansSub || $hasMultipleGroups);

                    $canDragSub = false;
                    if (auth()->loggedIn()) {
                        $isSuperAdmin = auth()->user()->inGroup('superadmin');
                        $currentUserId = (int) auth()->id();
                        foreach ($items as $itm) {
                            if ($isSuperAdmin || (int) $itm->id_user === $currentUserId) {
                                $canDragSub = true;

                                break;
                            }
                        }
                    }
                    ?>
            <div class="subcategory-wrapper">
                <?php
                    if ($useDetails) {
                        $isSubOpen = '';
                        if ('open' === $isOpen) {
                            if ($openSub && $openSub === $subCatName) {
                                $isSubOpen = 'open';
                            } elseif (!$openSub) {
                                $isSubOpen = 'open';
                            }
                        }
                        ?>
                <details id="sub-<?php echo $currentDivisionId; ?>-<?php echo md5($subCatName); ?>"
                    class="subcategory-details php-css-1p3jm1b"
                    <?php echo $isSubOpen; ?>>
                    <summary class="php-css-1rws4vo">
                        <?php if ($canDragSub) { ?>
                        <span class="drag-handle-sub" title="Déplacer ce groupe">&#x2630;</span>
                        <?php } ?>
                        <span class="sub-toggle">&#x25B6;</span>
                        <h3 class="subcategory-title subcategory-title--dynamic <?php echo $isSansSub ? 'subcategory-title--other' : 'subcategory-title--normal'; ?>">
                            <?php echo htmlspecialchars($displayTitle); ?>
                        </h3>
                        <div
                            class="subcategory-divider <?php echo $isSansSub ? 'subcategory-divider--other' : 'subcategory-divider--normal'; ?>">
                        </div>
                    </summary>
                    <div class="cards-grid sortable-grid php-css-1p631u5">
                        <?php } else { ?>
                        <div class="subcategory-details php-css-1p3jm1b"
                           >
                            <?php if ($hasMultipleGroups) { ?>
                            <div class="php-css-l6y8ag">
                                <?php if ($canDragSub) { ?>
                                <span class="drag-handle-sub" title="Déplacer les cartes principales">&#x2630;</span>
                                <?php } ?>
                                <h3 class="subcategory-title php-css-z23h3m"
                                   >
                                    Autres cartes
                                </h3>
                                <div
                                    class="php-css-1g1dgeu">
                                </div>
                            </div>
                            <?php } ?>
                            <div class="cards-grid sortable-grid cards-grid--grouped <?php echo $hasMultipleGroups ? 'is-multiple-groups' : 'is-single-group'; ?>">
                                <?php } ?>

                                <!-- Affichage individuel des cartes -->
                                <?php
                                    foreach ($items as $item) {
                                        $isOwner = auth()->loggedIn() && (int) $item->id_user === (int) auth()->id();
                                        $canDragItem = auth()->loggedIn() && (auth()->user()->inGroup('superadmin') || $isOwner);
                                        $isPersonalDivision = ItemModel::PERSONAL_DIVISION_ID === (int) $item->id_division;

                                        $linkForReportHost = trim((string) $item->lien);
                                        if (str_starts_with($linkForReportHost, '//')) {
                                            $linkForReportHost = 'https:'.$linkForReportHost;
                                        } elseif (!preg_match('~^https?://~i', $linkForReportHost)) {
                                            $linkForReportHost = 'https://'.$linkForReportHost;
                                        }
                                        $reportHost = parse_url($linkForReportHost, PHP_URL_HOST);
                                        $reportHost = is_string($reportHost) ? (string) preg_replace('/^www\./i', '', strtolower(rtrim($reportHost, '.'))) : '';
                                        $domainReportState = $reportDomainStates[$reportHost] ?? null;
                                        $isReported = !$isPersonalDivision && ('dead' === $item->link_status || 'confirmed' === $domainReportState);
                                        $isPendingReport = !$isPersonalDivision && ('reported' === $item->link_status || 'pending' === $domainReportState);
                                        $isWhitelistedReport = !$isPersonalDivision && 'whitelist' === $domainReportState;
                                        $canReport = !$isPersonalDivision && auth()->loggedIn() && !empty($item->lien) && !$isReported && !$isPendingReport && !$isWhitelistedReport;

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
                                        $statusClass = match ((string) $item->status) {
                                            'En cours' => 'status-in-progress',
                                            'À voir' => 'status-to-watch',
                                            'En pause' => 'status-paused',
                                            'Terminé' => 'status-finished',
                                            default => 'status-neutral',
                                        };
                                        $canToggleStatus = $isOwner && in_array($item->status, ['En cours', 'En pause', 'À voir'], true);
                                        $watchedEpisodes = 'Terminé' === (string) $item->status ? (int) $item->total_episodes : max(0, (int) $item->episode - 1);
                                        $episodeProgress = !empty($item->episode) && !empty($item->total_episodes) && (int) $item->total_episodes > 0 ? min(100, max(0, ($watchedEpisodes / (int) $item->total_episodes) * 100)) : null;
                                        ?>
                                <div class="card fade-in searchable-card <?php echo $canDragItem ? 'card-sortable ' : ''; ?><?php echo 'Terminé' === $item->status ? 'status-completed' : ((!empty($item->episode) && !$isFuture) ? 'needs-dispo-check' : ''); ?>"
                                    id="card-<?php echo esc($item->id); ?>" data-id="<?php echo esc($item->id); ?>"
                                    data-report-host="<?php echo esc($reportHost); ?>"
                                    data-status="<?php echo esc($item->status); ?>"
                                    data-category="<?php echo esc($divisionName); ?>"
                                    data-season="<?php echo esc($item->saison ?? ''); ?>"
                                    data-total-seasons="<?php echo esc($item->total_saisons ?? ''); ?>"
                                    data-episode="<?php echo esc($item->episode ?? ''); ?>"
                                    data-total-episodes="<?php echo esc($item->total_episodes ?? ''); ?>"
                                    data-url="<?php echo $isReported ? '' : htmlspecialchars($item->getFinalLink()); ?>">

                                    <?php if ($canDragItem) { ?>
                                    <div class="drag-handle" title="Déplacer cette carte"
                                        aria-label="Déplacer cette carte">&#x2630;</div>
                                    <?php } ?>

                                    <div class="card-status-row">
                                        <?php if ($canToggleStatus) { ?>
                                        <button type="button" class="card-status-chip <?php echo $statusClass; ?>"
                                            data-status-toggle data-id="<?php echo esc($item->id); ?>"
                                            aria-label="Changer le statut de <?php echo esc($item->titre); ?>"
                                            title="Cliquer pour changer le statut">
                                            <span class="card-status-dot" aria-hidden="true"></span>
                                            <span
                                                class="card-status-label"><?php echo htmlspecialchars($item->status); ?></span>
                                        </button>
                                        <?php } else { ?>
                                        <span class="card-status-chip <?php echo $statusClass; ?>">
                                            <span class="card-status-dot" aria-hidden="true"></span>
                                            <span
                                                class="card-status-label"><?php echo htmlspecialchars($item->status); ?></span>
                                        </span>
                                        <?php } ?>
                                    </div>

                                    <?php if (!$isReported) { ?>
                                    <a href="<?php echo htmlspecialchars($item->getFinalLink()); ?>" target="_blank" rel="noopener noreferrer"
                                        class="card-link-block">
                                    <?php } else { ?>
                                    <div class="card-link-block card-link-block--dead" role="button" tabindex="0"
                                        aria-label="Lien indisponible : site signalé comme mort"
                                        title="Ce lien a été déclaré mort.">
                                    <?php } ?>
                                        <div class="card-body">
                                            <div class="date-container" id="date-container-<?php echo $item->id; ?>">
                                                <?php if ($isFuture) { ?>
                                                <p class="card-date <?php echo $isFuture ? 'is-future-release' : ''; ?>">Sortie le :
                                                    <?php echo $dateSortieFormatted; ?></p>
                                                <?php } ?>
                                            </div>

                                            <?php
                                                $isCheckable = false;
                                        if (!empty($item->episode) && !$isFuture && isset($supportedDomains) && is_array($supportedDomains)) {
                                            foreach ($supportedDomains as $domain) {
                                                if (str_contains($item->getFinalLink(), $domain)) {
                                                    $isCheckable = true;

                                                    break;
                                                }
                                            }
                                        }
                                        if ('Terminé' !== $item->status && $isCheckable) {
                                            ?>
                                            <div class="live-status" id="live-status-<?php echo $item->id; ?>" class="live-status-indicator">
                                                Vérification...</div>
                                            <?php } ?>

                                            <h4 class="card-title search-target-title <?php echo $isFuture ? 'is-future-release' : ''; ?>">
                                                <?php echo htmlspecialchars($item->titre); ?><?php if ($isReported) { ?> <img src="<?php echo base_url('assets/images/link-dead.svg'); ?>" class="card-dead-link-icon" alt="Lien mort" title="Ce lien a été déclaré mort." width="18" height="18" loading="lazy" decoding="async"><?php } ?></h4>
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
                                            <p class="card-desc search-target-desc">
                                                <?php echo htmlspecialchars($item->description); ?></p>
                                            <?php } ?>

                                            <?php if (!$isOwner && ($isReported || $isPendingReport || $canReport)) { ?>
                                            <div class="card-report-inline">
                                                <?php if ($isPendingReport) { ?>
                                                <span class="dead-link-badge-inline"
                                                    title="En attente de vérification par l’administration.">⚠️
                                                    Signalé</span>
                                                <?php } elseif ($isReported) { ?>
                                                <span class="dead-link-badge-inline"
                                                    title="Signalement traité par l’administration.">❌</span>
                                                <?php } elseif ($canReport) { ?>
                                                <button type="button" class="btn-report-link-inline"
                                                    data-id="<?php echo esc($item->id); ?>"
                                                    title="Signaler un problème sur ce domaine (validation admin requise)">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13"
                                                        fill="currentColor" viewBox="0 0 16 16">
                                                        <path
                                                            d="M7.938 2.016A.13.13 0 0 1 8.002 2a.13.13 0 0 1 .063.016.146.146 0 0 1 .054.057l6.857 11.667c.036.06.035.124.002.183a.163.163 0 0 1-.054.06.116.116 0 0 1-.066.017H1.146a.115.115 0 0 1-.066-.017.163.163 0 0 1-.054-.06.176.176 0 0 1 .002-.183L7.884 2.073a.147.147 0 0 1 .054-.057zm1.044-.45a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566z" />
                                                        <path
                                                            d="M7.002 12a1 1 0 1 1 2 0 1 1 0 0 1-2 0zM7.1 5.995a.905.905 0 1 1 1.8 0l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995z" />
                                                    </svg>
                                                    Signaler
                                                </button>
                                                <?php } ?>
                                            </div>
                                            <?php } ?>

                                            <!-- Badges Saisons / Episodes -->
                                            <div class="card-badges">
                                                <?php if (!empty($item->saison)) { ?>
                                                <div
                                                    class="php-css-1y8tz7n">
                                                    <span class="badge badge-season">S. <span
                                                            id="s-count-<?php echo $item->id; ?>"><?php echo htmlspecialchars($item->saison); ?></span><?php if (!empty($item->total_saisons)) {
                                                                echo ' / '.htmlspecialchars($item->total_saisons);
                                                            } ?></span>
                                                </div>
                                                <?php } ?>
                                                <?php if (!empty($item->episode)) { ?>
                                                <div
                                                    class="php-css-1y8tz7n">
                                                    <span class="badge badge-episode">Ép. <span
                                                            id="ep-count-<?php echo $item->id; ?>"><?php echo htmlspecialchars($item->episode); ?></span><span
                                                            id="ep-total-<?php echo $item->id; ?>"><?php if (!empty($item->total_episodes)) {
                                                                echo ' / '.htmlspecialchars($item->total_episodes);
                                                            } ?></span>
                                                        <?php if ($isOwner) { ?>
                                                        <button type="button"
                                                            class="btn-increment btn-increment-episode"
                                                            data-id="<?php echo $item->id; ?>"
                                                            data-division="<?php echo $item->id_division; ?>"
                                                            data-sub="<?php echo htmlspecialchars($item->sous_categorie ?? ''); ?>"
                                                            title="Épisode suivant">+1</button>
                                                        <?php } ?>
                                                    </span>
                                                </div>
                                                <?php } ?>
                                            </div>
                                        </div>

                                        <?php if (!empty($item->image)) { ?>
                                        <div class="card-image">
                                            <img src="<?php echo htmlspecialchars($item->image); ?>"
                                                alt="<?php echo htmlspecialchars($item->titre); ?>" class="image-view"
                                                loading="lazy" decoding="async" fetchpriority="low">
                                        </div>
                                        <?php } ?>
                                    <?php echo $isReported ? '</div>' : '</a>'; ?>

                                    <?php if ($isOwner || $canReport || $isPendingReport || $isReported) { ?>
                                    <details class="card-menu">
                                        <summary class="card-menu-trigger" aria-label="Actions de la carte"
                                            title="Actions">⋮</summary>
                                        <div class="card-menu-panel">
                                            <?php if ($isOwner) { ?>
                                            <a href="<?php echo base_url('m/'.$item->id); ?>"
                                                class="card-menu-action">✎ <span>Modifier</span></a>
                                            <?php } ?>
                                            <?php if ($canReport) { ?>
                                            <button type="button" class="card-menu-action btn-report-link-inline"
                                                data-id="<?php echo esc($item->id); ?>">⚑ <span>Signaler</span></button>
                                            <?php } elseif ($isPendingReport || $isReported) { ?>
                                            <span
                                                class="card-menu-state"><?php echo $isPendingReport ? '⚠ Signalement en attente' : 'Lien déclaré mort'; ?></span>
                                            <?php } ?>
                                            <?php if ($isOwner) { ?>
                                            <form action="<?php echo base_url('d/'.$item->id); ?>" method="post"
                                                data-ajax-delete-card>
                                                <?php echo csrf_field(); ?>
                                                <button type="submit" class="card-menu-action card-menu-danger">⌫
                                                    <span>Mettre à la corbeille</span></button>
                                            </form>
                                            <?php } ?>
                                        </div>
                                    </details>
                                    <?php } ?>
                                    <?php if (null !== $episodeProgress) { ?>
                                    <div class="card-progress" role="progressbar" aria-label="Progression des épisodes"
                                        aria-valuemin="0" aria-valuemax="100"
                                        aria-valuenow="<?php echo (int) round($episodeProgress); ?>">
                                        <span class="card-progress-track">
                                            <span class="card-progress-fill progress-width-<?php echo (int) round($episodeProgress); ?>"></span>
                                        </span>
                                        <span class="card-progress-label progress-left-<?php echo (int) round($episodeProgress); ?><?php echo $episodeProgress <= 4 ? ' is-at-start' : ($episodeProgress >= 96 ? ' is-at-end' : ''); ?>"
                                            aria-hidden="true"><?php echo (int) round($episodeProgress); ?>%</span>
                                    </div>
                                    <?php } ?>
                                </div>
                                <?php } ?>

                                <?php if ($useDetails) { ?>
                            </div>
                </details>
                <?php } else { ?>
            </div>
        </div>
        <?php } ?>
        </div>
        <?php } ?>
        </div>
    </details>
    <?php } ?>
</section>
<?php } ?>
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
sessionStorage.setItem('last_cards_url', window.location.href);
</script>

<?php if (empty($isAjax)) { ?>
<?php echo $this->endSection(); ?>
<?php } ?>
