<?php echo $this->extend('layout'); ?>
<?php echo $this->section('content'); ?>

<div class="actions-container">
    <a href="<?php echo base_url('/'); ?>" onclick="return retourAuxCartes(event, this.href);"
        class="btn btn-cancel">Retour aux cartes</a>
</div>

<div class="container">
    <div
        class="php-css-1yei542">
        <h2 class="php-css-16ogups">Corbeille</h2>

        <?php if (!empty($deletedItems)) { ?>
        <div class="php-css-2x3xb3">
            <form action="<?php echo base_url('ra'); ?>" method="post" style="display: inline; margin: 0;">
                <?php echo csrf_field(); ?>
                <button type="submit" class="btn btn-success"
                    onclick="return confirm('Êtes-vous sûr de vouloir restaurer TOUTES les cartes de la corbeille ?');">
                    Tout restaurer
                </button>
            </form>
            <form action="<?php echo base_url('re'); ?>" method="post" style="display: inline; margin: 0;">
                <?php echo csrf_field(); ?>
                <button type="submit" class="btn php-css-1uu9g9o"
                    onclick="return confirm('ATTENTION ACTION IRRÉVERSIBLE !\nÊtes-vous sûr de vouloir détruire DÉFINITIVEMENT toutes les cartes de cette page ?');">
                    Tout détruire
                </button>
            </form>
        </div>
        <?php } ?>
    </div>

    <?php if (empty($deletedItems)) { ?>
    <div class="empty-state">
        <h3 class="php-css-qtsz96">Aucune carte dans la corbeille.</h3>
        <p>Les cartes supprimées apparaîtront ici.</p>
    </div>
    <?php } else { ?>
    <div class="cards-grid">
        <?php foreach ($deletedItems as $item) { ?>
        <div class="card fade-in" data-id="<?php echo esc($item->id); ?>" style="opacity: 0.8; filter: grayscale(20%);">

            <a href="<?php echo htmlspecialchars($item->getFinalLink()); ?>" target="_blank" rel="noopener noreferrer" class="card-link-block">
                <div class="card-body">
                    <div class="php-css-l10jcj">
                        <span
                            class="php-css-gn2x8m">
                            Supprimée le : <?php echo date('d/m/Y', strtotime($item->deleted_at)); ?>
                        </span>
                    </div>

                    <h4 class="card-title search-target-title"><?php echo htmlspecialchars($item->titre); ?></h4>
                    <p class="php-css-28y9nb">Auteur :
                        <?php echo htmlspecialchars($item->author_name ?? 'Inconnu'); ?></p>

                    <?php if (!empty($item->description)) { ?>
                    <p class="card-desc search-target-desc"><?php echo htmlspecialchars($item->description); ?></p>
                    <?php } ?>

                    <div class="card-badges">
                        <?php if (!empty($item->saison)) { ?>
                        <div class="php-css-1y8tz7n">
                            <span class="badge badge-season">S. <span
                                    id="s-count-<?php echo $item->id; ?>"><?php echo htmlspecialchars($item->saison); ?></span><?php if (!empty($item->total_saisons)) {
                                        echo ' / ' . htmlspecialchars($item->total_saisons);
                                    } ?></span>
                        </div>
                        <?php } ?>

                        <?php if (!empty($item->episode)) { ?>
                        <div class="php-css-1y8tz7n">
                            <span class="badge badge-episode">Ép. <span
                                    id="ep-count-<?php echo $item->id; ?>"><?php echo htmlspecialchars((string) $item->episode); ?></span><?php if (!empty($item->total_episodes)) {
                                        echo ' / ' . htmlspecialchars((string) $item->total_episodes);
                                    } ?></span>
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

            <div class="card-actions-bottom php-css-1bm3fuh">
                <form action="<?php echo base_url('rr/' . $item->id); ?>" method="post"
                    style="display: inline; margin: 0;">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn-icon btn-edit-sm php-css-1qkbaty"
                       >
                        Restaurer
                    </button>
                </form>
                <form action="<?php echo base_url('rd/' . $item->id); ?>" method="post"
                    style="display: inline; margin: 0;">
                    <?php echo csrf_field(); ?>
                    <button type="submit"
                        onclick="return confirm('Êtes-vous sûr de vouloir détruire définitivement cette carte ?');"
                        class="btn-icon btn-delete-sm php-css-w8hqj2"
                       >
                        Détruire
                    </button>
                </form>
            </div>
        </div>
        <?php } ?>
    </div>
    <?php } ?>
</div>

<?php echo $this->endSection(); ?>
