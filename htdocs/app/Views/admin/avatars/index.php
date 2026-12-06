<?php echo $this->extend('layout'); ?>

<?php echo $this->section('content'); ?>
<div class="actions-container">
    <a href="<?php echo base_url('/'); ?>" onclick="return retourAuxCartes(event, this.href);"
        class="btn btn-cancel">Retour aux cartes</a>
</div>

<div class="container fade-in" style="max-width: 1120px; margin: 0 auto;">
    <h2 class="header-title" style="margin-bottom: 0.5rem;">Gestion des Avatars</h2>
    <p style="color: var(--text-muted); margin-top: 0; margin-bottom: 2rem;">
        Recherchez une œuvre, comparez les packs proposés par chaque source et importez le lot complet en un clic.
    </p>

    <?php if (session()->has('message')) { ?>
    <div class="alert alert-success"><?php echo esc(session('message')); ?></div>
    <?php } ?>
    <?php if (session()->has('error')) { ?>
    <div class="alert alert-danger"><?php echo esc(session('error')); ?></div>
    <?php } ?>

    <!-- FORMULAIRE DE RECHERCHE -->
    <div class="card shadow-card" style="margin-bottom: 2rem;">
        <div class="card-body">
            <h3 style="margin-top: 0; margin-bottom: 1rem;">Rechercher un pack de personnages</h3>
            <form action="<?php echo base_url('a/av/search'); ?>" method="POST"
                style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
                <?php echo csrf_field(); ?>
                <div style="flex: 2; min-width: 240px;">
                    <label for="query" class="form-label">Nom de l'œuvre (animé, série, cartoon)</label>
                    <input type="text" id="query" name="query" class="form-control"
                        placeholder="ex: One Piece, South Park, Frieren..." value="<?php echo esc($query ?? ''); ?>"
                        required>
                </div>
                <div style="width: 130px;">
                    <label for="limit" class="form-label">Limite (1-20)</label>
                    <input type="number" id="limit" name="limit" class="form-control" min="1" max="20"
                        value="<?php echo esc((string) ($limit ?? 8)); ?>" required>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary" style="height: 48px;">Rechercher</button>
                </div>
            </form>
        </div>
    </div>

    <!-- RÉSULTATS DE LA RECHERCHE PAR SOURCE -->
    <?php if (is_array($searchResults)) { ?>
    <div style="margin-bottom: 2.5rem;">
        <h3 style="margin-bottom: 1rem;">Résultats pour « <?php echo esc($query); ?> » (limite :
            <?php echo esc((string) $limit); ?>)</h3>

        <div style="display: flex; flex-direction: column; gap: 1.25rem;">
            <?php foreach ($searchResults as $pack) {
                $count = count($pack['items']);
                $urls  = array_column($pack['items'], 'url');
                ?>
            <div class="card shadow-card">
                <div class="card-body">
                    <div
                        style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 1rem;">
                        <div>
                            <strong style="font-size: 1.1rem; color: var(--text-main);">
                                <?php echo esc($pack['source']); ?>
                            </strong>
                            <span class="badge badge-episode" style="margin-left: 8px;">
                                <?php echo $count; ?> personnage(s)
                            </span>
                            <?php if ($count > 0) { ?>
                            <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 4px;">
                                Catégorie détectée : <strong><?php echo esc($pack['categorie']); ?></strong>
                            </div>
                            <?php } ?>
                        </div>

                        <?php if ($count > 0) { ?>
                        <form action="<?php echo base_url('a/av/import'); ?>" method="POST"
                            style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="source" value="<?php echo esc($pack['source'], 'attr'); ?>">
                            <input type="hidden" name="urls_json"
                                value="<?php echo esc((string) json_encode($urls), 'attr'); ?>">
                            <input type="text" name="categorie" class="form-control"
                                value="<?php echo esc($pack['categorie'], 'attr'); ?>"
                                title="Nom de la catégorie en base"
                                style="width: 200px; padding: 0.45rem 0.8rem; font-size: 0.9rem;" required>
                            <button type="submit" class="btn btn-success">
                                &#10003; Valider les <?php echo $count; ?> avatars
                            </button>
                        </form>
                        <?php } ?>
                    </div>

                    <?php if ($count > 0) { ?>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <?php foreach ($pack['items'] as $char) { ?>
                        <div style="width: 72px; text-align: center;" title="<?php echo esc($char['name'], 'attr'); ?>">
                            <img src="<?php echo esc($char['url'], 'attr'); ?>"
                                alt="<?php echo esc($char['name'], 'attr'); ?>" loading="lazy" decoding="async"
                                style="width: 68px; height: 68px; object-fit: cover; border-radius: var(--radius-md); border: 1px solid var(--border-color); display: block; margin: 0 auto;">
                            <small
                                style="display: block; font-size: 0.7rem; color: var(--text-muted); margin-top: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <?php echo esc($char['name']); ?>
                            </small>
                        </div>
                        <?php } ?>
                    </div>
                    <?php } else { ?>
                    <p style="margin: 0; color: var(--text-muted); font-size: 0.9rem;">
                        <?php echo esc($pack['error'] ?? 'Aucun portrait de personnage trouvé sur cette source.'); ?>
                    </p>
                    <?php } ?>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>
    <?php } ?>

    <!-- CATÉGORIES EXISTANTES EN BASE -->
    <h3 style="margin-bottom: 1rem;">Catégories existantes (<?php echo count($categories); ?>)</h3>

    <?php if (empty($categories)) { ?>
    <div class="empty-state">
        <p>Aucune catégorie d'avatars enregistrée pour le moment.</p>
    </div>
    <?php } else { ?>
    <div class="admin-table-container">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Catégorie</th>
                    <th>Aperçu</th>
                    <th>Images</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat) { ?>
                <tr>
                    <td><strong><?php echo esc($cat['name']); ?></strong></td>
                    <td>
                        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                            <?php foreach ($cat['previews'] as $av) { ?>
                            <img src="<?php echo esc($av['url'], 'attr'); ?>" alt="" width="36" height="36"
                                loading="lazy" decoding="async"
                                style="width: 36px; height: 36px; object-fit: cover; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                            <?php } ?>
                        </div>
                    </td>
                    <td>
                        <span class="badge badge-season"><?php echo esc((string) $cat['count']); ?></span>
                    </td>
                    <td>
                        <form action="<?php echo base_url('a/av/delete-category'); ?>" method="POST"
                            onsubmit="return confirm('Supprimer la catégorie « <?php echo esc($cat['name'], 'js'); ?> » et ses <?php echo (int) $cat['count']; ?> image(s) ?');">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="categorie" value="<?php echo esc($cat['name'], 'attr'); ?>">
                            <button type="submit" class="btn-action btn-ban" style="border: none; cursor: pointer;">
                                Supprimer la catégorie
                            </button>
                        </form>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    <?php } ?>
</div>
<?php echo $this->endSection(); ?>