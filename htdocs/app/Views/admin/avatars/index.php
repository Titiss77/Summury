<?php echo $this->extend('layout'); ?>

<?php echo $this->section('content'); ?>
<div class="actions-container">
    <a href="<?php echo base_url('/'); ?>" onclick="return retourAuxCartes(event, this.href);"
        class="btn btn-cancel">Retour aux cartes</a>
</div>

<div class="container fade-in php-css-1oldvzr">
    <h2 class="header-title php-css-15dw8th">Gestion des Avatars</h2>
    <p class="php-css-9vn10s">
        Recherchez une œuvre, comparez les packs proposés par chaque source et importez le lot complet en un clic.
    </p>

    <?php if (session()->has('message')) { ?>
    <div class="alert alert-success"><?php echo esc(session('message')); ?></div>
    <?php } ?>
    <?php if (session()->has('error')) { ?>
    <div class="alert alert-danger"><?php echo esc(session('error')); ?></div>
    <?php } ?>

    <!-- FORMULAIRE DE RECHERCHE -->
    <div class="card shadow-card php-css-mj9jwi">
        <div class="card-body">
            <h3 class="php-css-y1pdpc">Rechercher un pack de personnages</h3>
            <form action="<?php echo base_url('a/av/search'); ?>" method="POST"
                style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
                <?php echo csrf_field(); ?>
                <div class="php-css-15dpll7">
                    <label for="query" class="form-label">Nom de l'œuvre (animé, série, cartoon)</label>
                    <input type="text" id="query" name="query" class="form-control"
                        placeholder="ex: One Piece, South Park, Frieren..." value="<?php echo esc($query ?? ''); ?>"
                        required>
                </div>
                <div class="php-css-1ji15bw">
                    <label for="limit" class="form-label">Limite (1-20)</label>
                    <input type="number" id="limit" name="limit" class="form-control" min="1" max="20"
                        value="<?php echo esc((string) ($limit ?? 7)); ?>" required>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary php-css-1o8co4l">Rechercher</button>
                </div>
            </form>
        </div>
    </div>

    <!-- RÉSULTATS DE LA RECHERCHE PAR SOURCE -->
    <?php if (is_array($searchResults)) { ?>
    <div class="php-css-11kxckb">
        <h3 class="php-css-72wa23">Résultats pour « <?php echo esc($query); ?> » (limite :
            <?php echo esc((string) $limit); ?>)</h3>

        <div class="php-css-1fg3eso">
            <?php foreach ($searchResults as $pack) {
                $count = count($pack['items']);
                $urls  = array_column($pack['items'], 'url');
                ?>
            <div class="card shadow-card">
                <div class="card-body">
                    <div
                        class="php-css-1ncf04g">
                        <div>
                            <strong class="php-css-13u1jee">
                                <?php echo esc($pack['source']); ?>
                            </strong>
                            <span class="badge badge-episode php-css-1s5kf3g">
                                <?php echo $count; ?> personnage(s)
                            </span>
                            <?php if ($count > 0) { ?>
                            <div class="php-css-1gbefx4">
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
                    <div class="php-css-1htza64">
                        <?php foreach ($pack['items'] as $char) { ?>
                        <div class="php-css-y3czag" title="<?php echo esc($char['name'], 'attr'); ?>">
                            <img src="<?php echo esc($char['url'], 'attr'); ?>"
                                alt="<?php echo esc($char['name'], 'attr'); ?>" loading="lazy" decoding="async"
                                style="width: 68px; height: 68px; object-fit: cover; border-radius: var(--radius-md); border: 1px solid var(--border-color); display: block; margin: 0 auto;">
                            <small
                                class="php-css-1fbctgd">
                                <?php echo esc($char['name']); ?>
                            </small>
                        </div>
                        <?php } ?>
                    </div>
                    <?php } else { ?>
                    <p class="php-css-19c10q6">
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
    <h3 class="php-css-72wa23">Catégories existantes (<?php echo count($categories); ?>)</h3>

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
                        <div class="php-css-5x93x9">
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
                            <button type="submit" class="btn-action btn-ban php-css-nq67q">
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