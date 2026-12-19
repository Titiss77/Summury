<?php echo $this->extend('layout'); ?>

<?php echo $this->section('content'); ?>
<div class="actions-container">
    <a href="<?php echo base_url('a/u'); ?>" class="btn btn-cancel">Retour aux utilisateurs</a>
</div>

<div class="container mt-5 fade-in">
    <h2 class="header-title php-css-rrk8ug">
        <?php echo \App\Libraries\AvatarCatalog::render($user, 'admin-user-avatar-lg', 40); ?>
        <span>Profil &amp; Modification : <?php echo esc($user->username); ?></span>
    </h2>

    <?php if (session()->has('errors')) { ?>
    <div class="alert alert-danger">
        <ul class="php-css-ag728u">
            <?php foreach (session('errors') as $error) { ?>
            <li><?php echo esc($error); ?></li>
            <?php } ?>
        </ul>
    </div>
    <?php } ?>

    <div class="php-css-1tx75a0">
        <!-- Colonne 1 : Formulaire de modification -->
        <div class="card shadow-card php-css-1wdwg3h">
            <div class="card-body">
                <h3 class="php-css-1gmdgi4">Paramètres du compte</h3>
                <form action="<?php echo base_url('a/u/'.$user->id); ?>" method="POST">
                    <?php echo csrf_field(); ?>

                    <div class="form-group mb-3">
                        <label for="username" class="form-label">Nom d'utilisateur</label>
                        <input type="text" name="username" id="username" class="form-control"
                            value="<?php echo esc($user->username); ?>" required>
                    </div>

                    <div class="form-group mb-3">
                        <label for="group" class="form-label">Rôle (Groupe)</label>
                        <select name="group" id="group" class="form-control">
                            <?php foreach ($availableGroups as $group => $info) { ?>
                            <option value="<?php echo $group; ?>"
                                <?php echo $user->inGroup($group) ? 'selected' : ''; ?>>
                                <?php echo esc($info['title'] ?? $group); ?>
                            </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label">Adresse e-mail</label>
                        <input type="text" class="form-control" value="<?php echo esc($user->email); ?>" disabled
                            style="background: var(--bg-body); cursor: not-allowed; opacity: 0.7;">
                        <small class="php-css-83ae2r">L'adresse e-mail n'est
                            pas modifiable par l'administration.</small>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-success php-css-14as06g">Enregistrer les
                            modifications</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Colonne 2 : Statistiques et données de l'utilisateur -->
        <div class="card shadow-card php-css-1wdwg3h">
            <div class="card-body">
                <h3 class="php-css-166selq">Données de la collection</h3>

                <div class="php-css-1ruau69">
                    <div
                        class="php-css-9soc38">
                        <div class="php-css-1a29noa">
                            <?php echo esc($stats['total_items']); ?></div>
                        <div class="php-css-1faojyh">Cartes totales</div>
                    </div>
                    <div
                        class="php-css-9soc38">
                        <div class="php-css-1c50jrf">
                            <?php echo esc($stats['public_items']); ?></div>
                        <div class="php-css-1faojyh">Cartes publiques
                        </div>
                    </div>
                </div>

                <h4
                    class="php-css-4i3p4f">
                    Répartition par statut</h4>
                <ul class="php-css-1e0skk4">
                    <li
                        class="php-css-1f6achg">
                        <span>En cours</span> <strong><?php echo esc($stats['status_en_cours']); ?></strong>
                    </li>
                    <li
                        class="php-css-1f6achg">
                        <span>À voir</span> <strong><?php echo esc($stats['status_a_voir']); ?></strong>
                    </li>
                    <li
                        class="php-css-1f6achg">
                        <span>Terminé</span> <strong><?php echo esc($stats['status_termine']); ?></strong>
                    </li>
                    <li
                        class="php-css-1f6achg">
                        <span>En pause</span> <strong><?php echo esc($stats['status_en_pause']); ?></strong>
                    </li>
                </ul>

                <h4
                    class="php-css-f644wr">
                    Séries (En cours & En pause)</h4>
                <ul class="php-css-1e0skk4">
                    <li
                        class="php-css-ml0d8c">
                        <span>Épisodes restants à voir</span>
                        <span class="badge badge-episode php-css-f7xef1"
                           ><?php echo esc($stats['total_episodes_en_cours'] + $stats['total_episodes_en_pause']); ?></span>
                    </li>
                    <li class="php-css-1gtir3z">
                        <span>Saisons restantes</span>
                        <span class="badge badge-season php-css-f7xef1"
                           ><?php echo esc($stats['total_series_en_cours'] + $stats['total_series_en_pause']); ?></span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
<?php echo $this->endSection(); ?>