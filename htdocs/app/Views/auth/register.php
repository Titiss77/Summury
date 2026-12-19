<?php echo $this->extend(config('Auth')->views['layout']); ?>
<?php echo $this->section('title'); ?><?php echo lang('Auth.register'); ?><?php echo $this->endSection(); ?>
<?php echo $this->section('content'); ?>

<div class="php-css-gypwkt">
    <div class="form-container fade-in php-css-1skv11g">
        <h2 class="header-title php-css-1urtum7">Créer un compte</h2>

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

        <form action="<?php echo url_to('register'); ?>" method="post">
            <?php echo csrf_field(); ?>

            <div class="form-group">
                <label for="email" class="form-label">Adresse e-mail</label>
                <input type="email" class="form-control" id="email" name="email" inputmode="email" autocomplete="email"
                    placeholder="nom@exemple.com" value="<?php echo old('email'); ?>" required>
            </div>

            <div class="form-group">
                <label for="username" class="form-label">Nom d'utilisateur</label>
                <input type="text" class="form-control" id="username" name="username" inputmode="text"
                    autocomplete="username" placeholder="Choisissez un pseudo" value="<?php echo old('username'); ?>"
                    required>
            </div>

            <div class="form-group password-wrapper">
                <label for="password" class="form-label">Mot de passe</label>
                <input type="password" class="form-control" id="password" name="password" inputmode="text"
                    autocomplete="new-password" minlength="12" placeholder="12 caractères minimum" required>
                <button type="button" class="password-toggle" aria-label="Afficher le mot de passe"></button>
            </div>

            <div class="form-group password-wrapper php-css-mj9jwi">
                <label for="password_confirm" class="form-label">Confirmer le mot de passe</label>
                <input type="password" class="form-control" id="password_confirm" name="password_confirm"
                    inputmode="text" autocomplete="new-password" minlength="12" placeholder="Retapez votre mot de passe"
                    required>
                <button type="button" class="password-toggle" aria-label="Afficher le mot de passe"></button>
            </div>

            <div class="php-css-135r5v6">
                <button type="submit" class="btn btn-primary php-css-mr8nop"
                   >S'inscrire</button>
            </div>

            <p
                class="php-css-9buk6p">
                Vous avez déjà un compte ? <a href="<?php echo url_to('login'); ?>"
                    style="font-weight: 700; color: var(--primary); text-decoration: underline transparent; transition: text-decoration-color 0.2s;">Se
                    connecter</a>
            </p>
        </form>
    </div>
</div>

<?php echo $this->endSection(); ?>
