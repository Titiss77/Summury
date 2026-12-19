<?php echo $this->extend('layout'); ?>

<?php echo $this->section('content'); ?>
<div class="actions-container">
    <a href="<?php echo base_url('/'); ?>" onclick="return retourAuxCartes(event, this.href);"
        class="btn btn-cancel">Retour aux cartes</a>
</div>
<div class="container php-css-1syhumo">
    <div
        class="php-css-e4zxai">
        <div>
            <h2 class="php-css-1tlwea9">Signalements de liens</h2>
            <p class="php-css-wfu82d">Les signalements en attente doivent être vérifiés avant d’affecter les cartes.
            </p>
        </div>
    </div>

    <?php if (session()->has('message')) { ?>
    <div class="alert alert-success php-css-2c2equ"><?php echo esc(session('message')); ?></div>
    <?php } ?>

    <?php if (session()->has('error')) { ?>
    <div class="alert alert-danger php-css-2c2equ"><?php echo esc(session('error')); ?></div>
    <?php } ?>

    <div
        class="php-css-18y78bl">
        <h4 class="php-css-sx7ihq">🔄 Migration
            de Domaine</h4>
        <p class="php-css-kadefc">
            Sélectionnez l'ancien domaine et entrez la nouvelle adresse pour mettre à jour tous les liens cassés d'un
            coup.
        </p>
        <form action="<?php echo base_url('a/b'); ?>" method="post"
            style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <?php echo csrf_field(); ?>
            <select name="old_domain" required
                class="php-css-1r0o1ry">
                <option value="">-- Sélectionner l'ancien domaine --</option>
                <?php foreach ($domains as $domain) { ?>
                <option value="<?php echo esc($domain); ?>"><?php echo esc($domain); ?></option>
                <?php } ?>
            </select>
            <span class="php-css-1b1b9na">➔</span>
            <input type="text" name="new_domain" placeholder="Nouveau domaine (ex: https://site.fr)" required
                class="php-css-1r0o1ry">
            <button type="submit" class="btn php-css-h799o9"
               
                onclick="return confirm('⚠️ Attention : Cette action va chercher TOUTES les cartes contenant l\'ancien domaine et les modifier. Êtes-vous sûr ?')">
                Mettre à jour les liens
            </button>
        </form>
    </div>

    <h3>Signalements en attente (<?php echo count($pendingReports); ?>)</h3>
    <?php if (!empty($pendingReports)) { ?>
    <div class="admin-table-container fade-in php-css-151s2k9">
        <table class="admin-table php-css-13hlzwk">
            <thead>
                <tr>
                    <th>Domaine</th>
                    <th>Carte signalée</th>
                    <th>Date</th>
                    <th>Modération</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pendingReports as $report) { ?>
                <tr class="php-css-xk2p4e">
                    <td class="php-css-avsqhy"><?php echo esc($report['url_testee']); ?></td>
                    <td class="php-css-nglhh8"><?php echo esc($report['titre']); ?></td>
                    <td class="php-css-nglhh8"><?php echo esc($report['last_run']); ?></td>
                    <td class="php-css-nglhh8">
                        <div class="action-links php-css-3ep11r">
                            <form action="<?php echo base_url('a/d/report/' . $report['id'] . '/approve'); ?>"
                                method="post" style="display: inline; margin: 0;">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="btn-action php-css-1o000gf"
                                   >Confirmer
                                    mort</button>
                            </form>
                            <form action="<?php echo base_url('a/d/report/' . $report['id'] . '/reject'); ?>"
                                method="post" style="display: inline; margin: 0;">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="btn-action php-css-cqbjrn"
                                   >Rejeter
                                    / fonctionnel</button>
                            </form>
                            <a href="<?php echo esc($report['url_testee'], 'attr'); ?>" target="_blank"
                                rel="noopener noreferrer" class="btn-action"
                                style="background: var(--text-muted); color: #fff;">Tester</a>
                        </div>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    <?php } else { ?>
    <p class="text-muted">Aucun signalement à modérer.</p>
    <?php } ?>

    <h3>Domaines confirmés comme morts</h3>
    <?php if (empty($deadItems)) { ?>
    <div class="empty-state php-css-1r0ajtz"
       >
        <p class="php-css-1j2dn27">Aucun domaine n’a été signalé comme mort pour le moment.</p>
    </div>
    <?php
} else {
    $grouped = [];
    foreach ($deadItems as $item) {
        $url = $item['url_testee'];
        if (!isset($grouped[$url])) {
            $grouped[$url] = [];
        }
        $grouped[$url][] = $item;
    }
    ?>
    <div class="admin-table-container fade-in php-css-151s2k9">
        <table class="admin-table php-css-13hlzwk">
            <thead>
                <tr>
                    <th>Domaine signalé cassé</th>
                    <th>Cartes impactées</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($grouped as $url => $items) { ?>
                <tr class="php-css-2th44w">
                    <td
                        class="php-css-1h7ss3p">
                        <strong><?php echo esc($url); ?></strong>
                    </td>
                    <td class="php-css-nglhh8">
                        <ul class="php-css-13lqk7o">
                            <?php foreach ($items as $i) { ?>
                            <li><strong><?php echo esc($i['titre']); ?></strong></li>
                            <?php } ?>
                        </ul>
                    </td>
                    <td class="php-css-nglhh8">
                        <div class="action-links php-css-3ep11r">
                            <form action="<?php echo base_url('a/fnd'); ?>" method="post"
                                style="display: inline; margin: 0;">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="url" value="<?php echo esc($url, 'attr'); ?>">
                                <button type="submit" class="btn-action php-css-rm3ooi"
                                   
                                    onclick="return confirm('Marquer ce domaine comme fonctionnel (Faux Négatif) pour toutes ces cartes ? L\'alerte disparaîtra.');">Faux
                                    Négatif</button>
                            </form>
                            <a href="<?php echo esc($url, 'attr'); ?>" target="_blank" rel="noopener noreferrer"
                                class="btn-action" style="background: var(--text-muted); color: #fff;">Tester le
                                lien</a>
                        </div>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    <?php } ?>

    <h3>Domaines déclarés comme valides (<?php echo count($validDomains ?? []); ?>)</h3>
    <?php if (empty($validDomains)) { ?>
    <div class="empty-state php-css-pbz725"
       >
        <p class="php-css-1j2dn27">Aucun domaine n’a été déclaré comme valide pour le moment.</p>
    </div>
    <?php } else { ?>
    <div class="admin-table-container fade-in">
        <table class="admin-table php-css-13hlzwk">
            <thead>
                <tr>
                    <th>Domaine déclaré valide</th>
                    <th>Validé le</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($validDomains as $validDomain) { ?>
                <tr class="php-css-xk2p4e">
                    <td
                        class="php-css-qiz4kx">
                        <strong><?php echo esc($validDomain['url']); ?></strong>
                    </td>
                    <td class="php-css-1xj0pgn">
                        <div><?php echo esc($validDomain['created_at'] ?? '-'); ?></div>
                        <?php if (!empty($validDomain['is_protected'])) { ?>
                        <small class="php-css-1ocxu66">
                            Protection 7j active<?php if (!empty($validDomain['expires_at'])) { ?> (jusqu’au
                            <?php echo esc($validDomain['expires_at']); ?>)<?php } ?>
                        </small>
                        <?php } else { ?>
                        <small class="php-css-1vkpsqq">Protection de 7j expirée</small>
                        <?php } ?>
                    </td>
                    <td class="php-css-nglhh8">
                        <div class="action-links php-css-3ep11r">
                            <form action="<?php echo base_url('a/d/valid/' . $validDomain['id'] . '/dead'); ?>"
                                method="post" style="display: inline; margin: 0;">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="btn-action php-css-1o000gf"
                                   
                                    onclick="return confirm('Retirer ce domaine des liens valides et déclarer toutes ses cartes actives comme mortes ?');">
                                    Déclarer mort
                                </button>
                            </form>
                            <a href="<?php echo esc($validDomain['url'], 'attr'); ?>" target="_blank"
                                rel="noopener noreferrer" class="btn-action"
                                style="background: var(--text-muted); color: #fff;">Tester le lien</a>
                        </div>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    <?php } ?>
</div>
<?php echo $this->endSection(); ?>