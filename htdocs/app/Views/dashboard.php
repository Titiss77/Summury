<?php
echo $this->extend('layout');
echo $this->section('content');

$stats = $dashboardStats ?? [];
$inProgress = (int) ($stats['status_en_cours'] ?? 0);
$toWatch = (int) ($stats['status_a_voir'] ?? 0);
$completed = (int) ($stats['status_termine'] ?? 0);
$total = (int) ($stats['total_items'] ?? 0);
?>

<style>
.dashboard-page{max-width:1180px;margin:0 auto 3rem;padding:1rem 0 2rem;color:var(--text-main)}
.dashboard-welcome{position:relative;overflow:hidden;padding:clamp(1.5rem,4vw,3rem);border:1px solid var(--border-color);border-radius:var(--radius-lg);background:linear-gradient(125deg,var(--primary-light),var(--bg-card) 68%);margin-bottom:1.5rem}
.dashboard-welcome:after{content:"";position:absolute;width:230px;height:230px;border-radius:50%;right:-75px;top:-105px;background:var(--primary);opacity:.09;pointer-events:none}
.dashboard-eyebrow{font-size:.76rem;font-weight:800;letter-spacing:.13em;text-transform:uppercase;color:var(--primary);margin:0 0 .65rem}
.dashboard-welcome h2{font-size:clamp(1.65rem,4vw,2.55rem);line-height:1.12;font-weight:850;letter-spacing:-.04em;margin:0 0 .7rem}
.dashboard-welcome p{max-width:620px;color:var(--text-muted);margin:0;line-height:1.65}
.dashboard-quick-actions{display:flex;gap:.7rem;flex-wrap:wrap;margin-top:1.35rem}
.dashboard-quick-actions a{display:inline-flex;align-items:center;justify-content:center;gap:.45rem;padding:.7rem 1rem;border-radius:var(--radius-md);font-weight:700;text-decoration:none}
.dashboard-primary-action{background:var(--primary);color:var(--bg-body)}
.dashboard-secondary-action{background:var(--bg-card);border:1px solid var(--border-color);color:var(--text-main)}
.dashboard-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.9rem;margin:0 0 2rem}
.dashboard-stat{padding:1.15rem 1.2rem;background:var(--bg-card);border:1px solid var(--border-color);border-radius:var(--radius-lg);min-width:0}
.dashboard-stat-label{display:block;color:var(--text-muted);font-size:.8rem;font-weight:650;margin-bottom:.5rem}
.dashboard-stat-value{font-size:clamp(1.5rem,3vw,2rem);font-weight:850;letter-spacing:-.04em;line-height:1.1}
.dashboard-stat-note{display:block;color:var(--text-subtle);font-size:.75rem;margin-top:.4rem}
.dashboard-section{margin-top:2rem}
.dashboard-section-heading{display:flex;justify-content:space-between;align-items:end;gap:1rem;margin-bottom:.9rem}
.dashboard-section-heading h3{font-size:1.25rem;font-weight:800;margin:0}
.dashboard-section-heading p{color:var(--text-muted);font-size:.85rem;margin:.25rem 0 0}
.dashboard-text-link{color:var(--primary);font-weight:700;text-decoration:none;white-space:nowrap}
.dashboard-items{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1rem}
.dashboard-item{display:flex;gap:.9rem;min-width:0;padding:.85rem;background:var(--bg-card);border:1px solid var(--border-color);border-radius:var(--radius-lg);transition:transform .18s ease,border-color .18s ease}
.dashboard-item:hover{transform:translateY(-2px);border-color:var(--primary)}
.dashboard-item img{width:76px;height:108px;object-fit:cover;border-radius:var(--radius-md);background:var(--bg-body);flex-shrink:0}
.dashboard-item-placeholder{width:76px;height:108px;display:grid;place-items:center;border-radius:var(--radius-md);background:var(--bg-body);color:var(--text-subtle);font-size:1.5rem;flex-shrink:0}
.dashboard-item-content{display:flex;flex-direction:column;align-items:flex-start;min-width:0;flex:1}
.dashboard-item-category{font-size:.7rem;text-transform:uppercase;letter-spacing:.06em;color:var(--text-subtle);font-weight:750;margin:.1rem 0 .35rem}
.dashboard-item-title{font-size:.96rem;font-weight:800;line-height:1.3;margin:0 0 .4rem;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.dashboard-item-meta{font-size:.78rem;color:var(--text-muted);margin:0 0 .55rem}
.dashboard-item-progress{width:100%;height:5px;background:var(--bg-body);border-radius:99px;overflow:hidden;margin-top:auto}
.dashboard-item-progress span{display:block;height:100%;background:var(--primary);border-radius:99px}
.dashboard-item-action{font-size:.78rem;color:var(--primary);font-weight:750;text-decoration:none;margin-top:.45rem}
.dashboard-empty{padding:1.5rem;text-align:center;background:var(--bg-card);border:1px dashed var(--border-color);border-radius:var(--radius-lg);color:var(--text-muted)}
.dashboard-empty strong{display:block;color:var(--text-main);margin-bottom:.35rem}
.dashboard-releases{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.65rem}
.dashboard-release{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.85rem 1rem;background:var(--bg-card);border:1px solid var(--border-color);border-radius:var(--radius-md)}
.dashboard-release-title{font-weight:750;font-size:.88rem;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.dashboard-release-category{display:block;font-size:.72rem;color:var(--text-muted);font-weight:500;margin-top:.2rem}
.dashboard-release-date{flex-shrink:0;color:var(--primary);font-size:.78rem;font-weight:750;text-align:right}
@media(max-width:850px){.dashboard-items{grid-template-columns:repeat(2,minmax(0,1fr))}.dashboard-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:560px){.dashboard-page{padding-top:.4rem}.dashboard-items,.dashboard-releases{grid-template-columns:1fr}.dashboard-item{padding:.75rem}.dashboard-item img,.dashboard-item-placeholder{width:66px;height:94px}.dashboard-section-heading{align-items:flex-start}.dashboard-welcome{padding:1.4rem}}
@media(prefers-reduced-motion:reduce){.dashboard-item{transition:none}.dashboard-item:hover{transform:none}}
</style>

<main class="dashboard-page">
    <section class="dashboard-welcome">
        <p class="dashboard-eyebrow">Votre espace Summury</p>
        <h2>Ravi de vous revoir, <?= esc($dashboardUsername) ?>.</h2>
        <p>Retrouvez votre collection, reprenez vos séries et gardez un œil sur les prochaines sorties depuis un seul endroit.</p>
        <div class="dashboard-quick-actions">
            <a class="dashboard-primary-action" href="<?= base_url('m') ?>">＋ Ajouter une œuvre</a>
            <a class="dashboard-secondary-action" href="<?= base_url('p') ?>">Voir mon profil</a>
            <a class="dashboard-secondary-action" href="<?= base_url('community') ?>">Communauté</a>
        </div>
    </section>

    <section class="dashboard-stats" aria-label="Résumé de votre collection">
        <article class="dashboard-stat">
            <span class="dashboard-stat-label">Œuvres enregistrées</span>
            <strong class="dashboard-stat-value"><?= number_format($total, 0, ',', ' ') ?></strong>
            <span class="dashboard-stat-note">Dans votre collection</span>
        </article>
        <article class="dashboard-stat">
            <span class="dashboard-stat-label">En cours</span>
            <strong class="dashboard-stat-value"><?= number_format($inProgress, 0, ',', ' ') ?></strong>
            <span class="dashboard-stat-note">À reprendre</span>
        </article>
        <article class="dashboard-stat">
            <span class="dashboard-stat-label">À découvrir</span>
            <strong class="dashboard-stat-value"><?= number_format($toWatch, 0, ',', ' ') ?></strong>
            <span class="dashboard-stat-note">Dans votre liste</span>
        </article>
        <article class="dashboard-stat">
            <span class="dashboard-stat-label">Terminées</span>
            <strong class="dashboard-stat-value"><?= number_format($completed, 0, ',', ' ') ?></strong>
            <span class="dashboard-stat-note">Déjà parcourues</span>
        </article>
    </section>

    <section class="dashboard-section">
        <div class="dashboard-section-heading">
            <div>
                <h3>Reprendre là où vous en étiez</h3>
                <p>Vos dernières œuvres marquées comme « En cours ».</p>
            </div>
            <a class="dashboard-text-link" href="<?= base_url('p') ?>">Ma collection →</a>
        </div>

        <?php if (!empty($dashboardItems)) : ?>
        <div class="dashboard-items">
            <?php foreach ($dashboardItems as $item) :
                $divisionName = mb_strtolower((string) ($item->division_nom ?? ''));
                $isManga = str_contains($divisionName, 'manga');
                // Les mangas utilisent le compteur de chapitres local : episode_global concerne les séries synchronisées.
                $currentProgress = max(0, (int) ($item->episode ?? 0));
                $totalProgress = max(0, (int) ($item->total_episodes ?? 0));
                $progress = $totalProgress > 0
                    ? min(100, max(0, ((($currentProgress - 1) / $totalProgress) * 100)))
                    : null;
                if ('Terminé' === (string) $item->status) {
                    $progress = 100;
                }
                if ($isManga) {
                    $progressLabel = $currentProgress > 0
                        ? 'Chapitre ' . $currentProgress . ($totalProgress > 0 ? ' / ' . $totalProgress : '')
                        : 'Progression non renseignée';
                } else {
                    $season = trim((string) ($item->saison ?? ''));
                    $seasonLabel = $season !== ''
                        ? 'S' . (ctype_digit($season) ? str_pad($season, 2, '0', STR_PAD_LEFT) : $season)
                        : 'S--';
                    $progressLabel = $currentProgress > 0
                        ? $seasonLabel . ' · EP ' . $currentProgress . ($totalProgress > 0 ? ' / ' . $totalProgress : '')
                        : ($seasonLabel . ' · Progression non renseignée');
                }
            ?>
            <article class="dashboard-item">
                <?php if (!empty($item->image)) : ?>
                    <img src="<?= esc($item->image) ?>" alt="" loading="lazy" decoding="async">
                <?php else : ?>
                    <div class="dashboard-item-placeholder" aria-hidden="true">▧</div>
                <?php endif; ?>
                <div class="dashboard-item-content">
                    <span class="dashboard-item-category"><?= esc($item->division_nom ?? 'Collection') ?></span>
                    <h4 class="dashboard-item-title"><?= esc($item->titre) ?></h4>
                    <p class="dashboard-item-meta">
                        <?= esc($progressLabel) ?>
                    </p>
                    <?php if ($progress !== null) : ?>
                    <div class="dashboard-item-progress" role="progressbar" aria-label="Progression de <?= esc($item->titre) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) round($progress) ?>">
                        <span style="width:<?= $progress ?>%"></span>
                    </div>
                    <?php endif; ?>
                    <a class="dashboard-item-action" href="<?= esc($item->getFinalLink()) ?>" target="_blank" rel="noopener noreferrer">Reprendre ↗</a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php else : ?>
        <div class="dashboard-empty">
            <strong>Rien à reprendre pour le moment.</strong>
            Ajoutez une œuvre ou changez le statut d'une carte pour la retrouver ici.
            <div style="margin-top:.8rem"><a class="dashboard-text-link" href="<?= base_url('m') ?>">Ajouter une œuvre →</a></div>
        </div>
        <?php endif; ?>
    </section>

    <section class="dashboard-section">
        <div class="dashboard-section-heading">
            <div>
                <h3>Prochaines sorties</h3>
                <p>Les dates à venir enregistrées dans votre collection.</p>
            </div>
        </div>
        <?php if (!empty($upcomingReleases)) : ?>
        <div class="dashboard-releases">
            <?php foreach ($upcomingReleases as $release) : ?>
            <article class="dashboard-release">
                <div style="min-width:0">
                    <div class="dashboard-release-title"><?= esc($release->titre) ?></div>
                    <span class="dashboard-release-category"><?= esc($release->division_nom ?? 'Collection') ?></span>
                </div>
                <time class="dashboard-release-date" datetime="<?= esc(date('c', strtotime($release->date_sortie))) ?>">
                    <?= esc(date('d/m/Y à H:i', strtotime($release->date_sortie))) ?>
                </time>
            </article>
            <?php endforeach; ?>
        </div>
        <?php else : ?>
        <div class="dashboard-empty">Aucune sortie future n'est renseignée dans votre collection.</div>
        <?php endif; ?>
    </section>
</main>

<?php echo $this->endSection(); ?>
