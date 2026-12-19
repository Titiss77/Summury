<?php echo $this->extend(config('Auth')->views['layout']); ?>
<?php echo $this->section('title'); ?><?php echo lang('Auth.login'); ?><?php echo $this->endSection(); ?>

<?php echo $this->section('content'); ?>
<div class="php-css-gypwkt">
    <div class="form-container fade-in php-css-zb1pht">
        <h2 class="header-title php-css-1urtum7">Connexion</h2>

        <!-- Affichage des erreurs CodeIgniter Shield -->
        <?php if (null !== session('error')) { ?>
        <div class="alert alert-danger" role="alert"><?php echo esc(session('error')); ?></div>
        <?php } elseif (null !== session('errors')) { ?>
        <div class="alert alert-danger" role="alert">
            <?php if (is_array(session('errors'))) { ?>
            <ul class="php-css-ag728u">
                <?php foreach (session('errors') as $error) { ?>
                <li><?php echo esc($error); ?></li>
                <?php } ?>
            </ul>
            <?php } else { ?>
            <?php echo esc(session('errors')); ?>
            <?php } ?>
        </div>
        <?php } ?>

        <form action="<?php echo url_to('login'); ?>" method="post">
            <?php echo csrf_field(); ?>

            <div class="form-group">
                <label for="email" class="form-label">Adresse e-mail</label>
                <input type="email" class="form-control" id="email" name="email" inputmode="email" autocomplete="email"
                    placeholder="nom@exemple.com" value="<?php echo old('email'); ?>" required>
            </div>

            <div class="form-group password-wrapper">
                <label for="password" class="form-label">Mot de passe</label>
                <input type="password" class="form-control" id="password" name="password" inputmode="text"
                    autocomplete="new-password" minlength="12" placeholder="Votre mot de passe" required>
                <!-- Bouton intégré pour afficher/masquer le mot de passe -->
                <button type="button" class="password-toggle" aria-label="Afficher le mot de passe"></button>
            </div>

            <div class="php-css-w7jnrj">
                <a href="<?php echo base_url('forgot-password'); ?>"
                    style="font-size: 0.85rem; font-weight: 600; color: var(--primary); text-decoration: none; transition: var(--transition);">Mot
                    de passe oublié ?</a>
            </div>

            <?php if (setting('Auth.sessionConfig')['allowRemembering']) { ?>
            <div class="form-check php-css-5ats6q">
                <label class="form-check-label php-css-4dpnr0">
                    <input type="checkbox" name="remember" class="form-check-input" <?php if (old('remember', true)) {
                                echo 'checked';
                            } ?>>
                    Se souvenir de moi
                </label>
            </div>
            <?php } ?>

            <div class="php-css-135r5v6">
                <button type="submit" class="btn btn-primary php-css-mr8nop"
                   >Se connecter</button>
            </div>

            <?php if (setting('Auth.allowRegistration')) { ?>
            <p
                class="php-css-9buk6p">
                Pas encore de compte ? <a href="<?php echo url_to('register'); ?>"
                    style="font-weight: 700; color: var(--primary); text-decoration: underline transparent; transition: text-decoration-color 0.2s;">S'inscrire</a>
            </p>
            <?php } ?>
        </form>
    </div>
</div>
<?php echo $this->endSection(); ?>
