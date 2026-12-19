<?php echo $this->extend('layout'); ?>
<?php echo $this->section('content'); ?>

<div class="actions-container">
    <a href="<?php echo base_url('/'); ?>" onclick="return retourAuxCartes(event, this.href);"
        class="btn btn-cancel">Retour aux cartes</a>
</div>

<div class="container">
    <h2>Tableau de bord de Modération</h2>
    <p>Gérez les nouvelles publications et les propositions de modifications en attente.</p>

    <?php if (session()->has('message')) { ?>
    <div class="alert alert-success"><?php echo esc(session('message')); ?></div>
    <?php } ?>
    <?php if (session()->has('error')) { ?>
    <div class="alert alert-danger"><?php echo esc(session('error')); ?></div>
    <?php } ?>

    <?php if (empty($pendingItems) && empty($pendingRevisions)) { ?>
    <div class="empty-state">
        <p>🎉 Super, aucune carte ni modification n'est en attente d'inspection !</p>
    </div>
    <?php } else { ?>

    <!-- BLOC 1 : Nouvelles cartes demandant à devenir publiques -->
    <?php if (!empty($pendingItems)) { ?>
    <h3 class="php-css-1nqkx34">Nouvelles cartes en attente</h3>
    <div class="admin-table-container fade-in">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Titre de l'œuvre</th>
                    <th>Description / Info</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pendingItems as $item) { ?>
                <tr>
                    <td><strong><?php echo esc($item->titre); ?></strong></td>
                    <td><?php echo esc($item->description); ?></td>
                    <td>
                        <div class="action-links">
                            <a href="<?php echo base_url('m/' . $item->id); ?>" class="btn-action btn-edit">Examiner</a>
                            <form action="<?php echo base_url('a/i/' . $item->id); ?>" method="post"
                                style="display: inline; margin: 0;">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="btn-action php-css-142ztax"
                                   >Valider</button>
                            </form>
                            <form action="<?php echo base_url('a/i/' . $item->id . '/x'); ?>" method="post"
                                style="display: inline; margin: 0;">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="btn-action btn-ban php-css-1aggb6m"
                                   
                                    onclick="return confirm('Refuser cette carte ? Elle redeviendra privée.')">Refuser</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    <?php } ?>

    <!-- BLOC 2 : Propositions de modifications sur des cartes déjà publiques -->
    <?php if (!empty($pendingRevisions)) { ?>
    <h3 class="php-css-1oxg3vj">Modifications en attente</h3>
    <div class="admin-table-container fade-in">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Carte Originale</th>
                    <th>Modifications apportées</th>
                    <th>Modifié par</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pendingRevisions as $revision) { ?>
                <tr>
                    <td>
                        <strong><?php echo esc($revision['original_titre']); ?></strong><br>
                        <small class="php-css-1vkpsqq">ID Original:
                            <?php echo esc($revision['original_item_id']); ?></small>
                    </td>

                    <td>
                        <?php if (!empty($revision['changes'])) { ?>
                        <ul class="php-css-15nlm8x">
                            <?php foreach ($revision['changes'] as $change) { ?>
                            <li
                                class="php-css-1a03v0u">
                                <strong
                                    class="php-css-xeju0d"><?php echo esc($change['label']); ?>
                                    :</strong><br>

                                <?php if ('image' === $change['field']) { ?>
                                <div class="php-css-1swjgrw">
                                    <div class="php-css-r3etn2">
                                        <?php if (!empty($change['old'])) { ?>
                                        <img src="<?php echo esc($change['old']); ?>" alt="Ancienne"
                                            style="max-height: 60px; border-radius: var(--radius-md); border: 1px solid var(--border-color); opacity: 0.5;">
                                        <?php } else { ?>
                                        <span
                                            class="php-css-12ts4au">Aucune</span>
                                        <?php } ?>
                                        <div class="php-css-3lazj0">Ancienne</div>
                                    </div>

                                    <span
                                        class="php-css-1vhfehr">👉</span>

                                    <div class="php-css-r3etn2">
                                        <?php if (!empty($change['new'])) { ?>
                                        <img src="<?php echo esc($change['new']); ?>" alt="Nouvelle"
                                            style="max-height: 60px; border-radius: var(--radius-md); border: 2px solid var(--success);">
                                        <?php } else { ?>
                                        <span
                                            class="php-css-1d7ae3h">Supprimée</span>
                                        <?php } ?>
                                        <div class="php-css-3lazj0">Nouvelle</div>
                                    </div>
                                </div>
                                <?php } else { ?>
                                <span
                                    class="php-css-jr5p2o">
                                    <?php echo !empty($change['old']) ? esc($change['old']) : '<em>Vide</em>'; ?>
                                </span>
                                <br>
                                <span
                                    class="php-css-1vyiy21">
                                    👍 <?php echo !empty($change['new']) ? esc($change['new']) : '<em>Vide</em>'; ?>
                                </span>
                                <?php } ?>
                            </li>
                            <?php } ?>
                        </ul>
                        <?php } else { ?>
                        <span class="php-css-fb5eup">Aucun changement
                            détecté sur les valeurs.</span>
                        <?php } ?>
                    </td>

                    <td>
                        <span
                            class="php-css-fi8h81">
                            <?php echo esc($revision['author_name']); ?>
                        </span>
                    </td>

                    <td>
                        <div class="action-links">
                            <form action="<?php echo base_url('a/v/' . $revision['id']); ?>" method="post"
                                style="display: inline; margin: 0;">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="btn-action php-css-142ztax"
                                   
                                    onclick="return confirm('Approuver cette modification ? Elle écrasera la version publique actuelle.')">Approuver</button>
                            </form>
                            <form action="<?php echo base_url('a/v/' . $revision['id'] . '/x'); ?>" method="post"
                                style="display: inline; margin: 0;">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="btn-action btn-ban php-css-1aggb6m"
                                   
                                    onclick="return confirm('Refuser cette modification ? Elle sera rejetée sans impacter la carte publique.')">Refuser</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    <?php } ?>
    <?php } ?>
</div>

<?php echo $this->endSection(); ?>