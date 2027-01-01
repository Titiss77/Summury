<?php echo $this->extend('layout'); ?>

<?php echo $this->section('content'); ?>
<div class="actions-container">
    <a href="<?php echo base_url('a/sc/new'); ?>" class="btn btn-success">+ Ajouter une configuration</a>
    <form action="<?php echo base_url('a/sc/scan'); ?>" method="post" class="php-css-cucers">
        <?php echo csrf_field(); ?>
        <button type="submit" class="btn btn-primary"
            onclick="return confirm('Scanner tous les liens des cartes et ajouter uniquement les domaines manquants ? Les configurations existantes ne seront pas modifiées.');">
            <i class="bi bi-search"></i> Scanner les liens
        </button>
    </form>
    <a href="<?php echo base_url('/'); ?>" onclick="return retourAuxCartes(event, this.href);"
        class="btn btn-cancel">Retour aux cartes</a>
</div>

<div class="container fade-in">
    <h2 class="header-title php-css-mj9jwi">Configuration des Domaines (Scraping)</h2>

    <?php if (session()->has('message')) { ?>
    <div class="alert alert-success"><?php echo esc(session('message')); ?></div>
    <?php } ?>

    <?php if (session()->has('error')) { ?>
    <div class="alert alert-danger"><?php echo esc(session('error')); ?></div>
    <?php } ?>

    <div class="admin-table-container">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Domaine</th>
                    <th>Regex Épisode</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($configs as $config) { ?>
                <tr>
                    <td>
                        <strong>
                            <a href="<?php echo esc('https://' . $config['domain'], 'attr'); ?>"
                                target="_blank" rel="noopener noreferrer">
                                <?php echo esc($config['domain']); ?>
                            </a>
                        </strong>
                    </td>
                    <td class="php-css-tyzxeo">
                        <?php echo esc($config['regex_episode']); ?></td>
                    <td>
                        <?php if ($config['is_active']) { ?>
                        <span class="status-badge active">Actif</span>
                        <?php } else { ?>
                        <span class="status-badge banned">Inactif</span>
                        <?php } ?>
                    </td>
                    <td>
                        <div class="action-links">
                            <a href="<?php echo base_url('a/sc/'.$config['id']); ?>"
                                class="btn-action btn-edit">Modifier</a>
                            <form action="<?php echo base_url('a/sc/delete/'.$config['id']); ?>" method="post"
                                class="php-css-cucers">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="btn-action btn-ban php-css-19be48s"

                                    onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette configuration ?');">Supprimer</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php } ?>
                <?php if (empty($configs)) { ?>
                <tr>
                    <td colspan="4" class="php-css-12hpohz">Aucune
                        configuration enregistrée.</td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php echo $this->endSection(); ?>