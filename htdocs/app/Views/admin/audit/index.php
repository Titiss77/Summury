<?php echo $this->extend('layout'); ?>
<?php echo $this->section('content'); ?>

<div class="actions-container">
    <a href="<?php echo base_url('/'); ?>"
        onclick="return retourAuxCartes(event, this.href);"
        class="btn btn-cancel">Retour aux cartes</a>
</div>

<div class="container php-css-1syhumo">
    <h2>Journal d'Audit & Sécurité</h2>
    <p>Historique des actions récentes effectuées sur la plateforme.</p>

    <div class="php-css-1lqqmtd">
        <a href="<?php echo base_url('a/d'); ?>" class="btn btn-warning">Gérer les liens morts</a>
    </div>

    <div class="admin-table-container fade-in php-css-wfrvv6">
        <table class="admin-table php-css-13hlzwk">
            <thead>
                <tr
                    class="php-css-i3n08z">
                    <th class="php-css-1qyeea5">Date & Heure</th>
                    <th class="php-css-1qyeea5">Utilisateur</th>
                    <th class="php-css-1qyeea5">Action</th>
                    <th class="php-css-1qyeea5">Détails</th>
                    <th class="php-css-1qyeea5">Adresse IP</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)) { ?>
                <tr>
                    <td colspan="5" class="php-css-b8b3nt">Aucun
                        historique disponible.</td>
                </tr>
                <?php } else { ?>
                <?php foreach ($logs as $log) { ?>
                <tr class="php-css-xk2p4e">
                    <td class="php-css-18i57ia">
                        <?php echo date('d/m/Y H:i:s', strtotime($log['created_at'])); ?>
                    </td>

                    <td class="php-css-nglhh8">
                        <?php if ($log['username']) { ?>
                        <span
                            class="php-css-fi8h81">
                            <?php echo esc($log['username']); ?>
                        </span>
                        <?php } else { ?>
                        <span class="php-css-bi7igm">Système / Invité</span>
                        <?php } ?>
                    </td>

                    <td class="php-css-cgf7cp">
                        <?php echo esc($log['action']); ?>
                    </td>

                    <td class="php-css-18i57ia">
                        <?php echo esc($log['details']); ?>
                    </td>

                    <td class="php-css-hrsg46">
                        <?php echo esc($log['ip_address']); ?>
                    </td>
                </tr>
                <?php } ?>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php echo $this->endSection(); ?>
