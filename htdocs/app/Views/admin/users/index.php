<?php echo $this->extend('layout'); ?>

<?php echo $this->section('content'); ?>
<!-- Implémentation de Simple DataTables pour trier et paginer les utilisateurs (JS) -->
<link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" type="text/css">
<script src="https://cdn.jsdelivr.net/npm/simple-datatables@latest" type="text/javascript"></script>



<div class="actions-container">
    <a href="<?php echo base_url('/'); ?>" onclick="return retourAuxCartes(event, this.href);"
        class="btn btn-cancel">Retour aux cartes</a>
</div>

<div class="container fade-in">
    <h2 class="header-title php-css-mj9jwi">Gestion des Utilisateurs</h2>

    <?php if (session()->has('message')) { ?>
    <div class="alert alert-success"><?php echo esc(session('message')); ?></div>
    <?php } ?>
    <?php if (session()->has('error')) { ?>
    <div class="alert alert-danger"><?php echo esc(session('error')); ?></div>
    <?php } ?>

    <div class="card shadow-card">
        <div class="card-body php-css-w70x5r">
            <table id="myAdminTable" class="dataTable-table">
                <thead>
                    <tr>
                        <th class="php-css-1kjpu5g">ID</th>
                        <th class="php-css-oji7t0">Nom d'utilisateur</th>
                        <th class="php-css-1pu9mez">Statut</th>
                        <th class="php-css-w0t3ex">Mail</th>
                        <th class="php-css-xd1a07">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user) { ?>
                    <tr class="<?php echo $user->isBanned() ? 'user-banned' : ''; ?>">
                        <td class="php-css-nwy5in"><?php echo esc($user->id); ?></td>
                        <td>
                            <div class="php-css-j66r9p">
                                <?php echo \App\Libraries\AvatarCatalog::render($user, 'admin-user-avatar', 28); ?>
                                <strong><?php echo esc($user->username); ?></strong>
                            </div>
                        </td>
                        <td>
                            <?php if ($user->isBanned()) { ?>
                            <span class="status-badge banned">Suspendu</span>
                            <?php } else { ?>
                            <span class="status-badge active">Actif</span>
                            <?php } ?>
                        </td>
                        <td class="php-css-1vkpsqq"><?php echo esc($user->email); ?></td>
                        <td>
                            <div class="action-links">
                                <a href="<?php echo base_url('a/u/' . $user->id); ?>"
                                    class="btn-action btn-edit">Modifier</a>
                                <?php if ($user->isBanned()) { ?>
                                <form action="<?php echo base_url('a/u/' . $user->id . '/b'); ?>" method="post"
                                    style="display: inline; margin: 0;">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="btn-action btn-unban php-css-1a9swb9"
                                       
                                        onclick="return confirm('Réhabiliter cet utilisateur ?')">Débannir</button>
                                </form>
                                <?php } else { ?>
                                <form action="<?php echo base_url('a/u/' . $user->id . '/x'); ?>" method="post"
                                    style="display: inline; margin: 0;">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="btn-action btn-ban php-css-1a9swb9"
                                       
                                        onclick="return confirm('Suspendre ce compte ?')">Bannir</button>
                                </form>
                                <?php } ?>
                            </div>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Initialisation et traduction de Simple DataTables
    const table = document.getElementById("myAdminTable");
    if (table) {
        new simpleDatatables.DataTable(table, {
            searchable: true,
            fixedHeight: false,
            labels: {
                placeholder: "Rechercher un utilisateur...",
                perPage: "utilisateurs par page",
                noRows: "Aucun utilisateur trouvé",
                info: "Affichage de {start} à {end} sur {rows} utilisateurs",
            }
        });
    }
});
</script>
<?php echo $this->endSection(); ?>