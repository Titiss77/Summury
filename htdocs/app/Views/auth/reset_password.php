<?php echo $this->extend(config('Auth')->views['layout']); ?>
<?php echo $this->section('title'); ?>Nouveau mot de passe<?php echo $this->endSection(); ?>

<?php echo $this->section('content'); ?>
<div class="php-css-gypwkt">
    <div class="form-container fade-in php-css-zb1pht">
        <h2 class="header-title php-css-1urtum7">Nouveau mot de passe</h2>

        <?php if (session()->has('message')): ?>
        <div class="alert alert-success"><?php echo esc(session('message')); ?></div>
        <?php endif; ?>
        <?php if (session()->has('errors')): ?>
        <div class="alert alert-danger">
            <ul class="php-css-ag728u">
                <?php foreach (session('errors') as $error): ?>
                <li><?php echo esc($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <form action="<?php echo base_url('forgot-password/reset'); ?>" method="post">
            <?php echo csrf_field(); ?>

            <div class="form-group password-wrapper">
                <label for="password" class="form-label">Nouveau mot de passe</label>
                <input type="password" class="form-control" id="password" name="password" minlength="12"
                    placeholder="12 caractères minimum" required>
                <button type="button" class="password-toggle" aria-label="Afficher le mot de passe"></button>
            </div>

            <div class="form-group password-wrapper php-css-mj9jwi">
                <label for="password_confirm" class="form-label">Confirmer le nouveau mot de passe</label>
                <input type="password" class="form-control" id="password_confirm" name="password_confirm" minlength="12"
                    placeholder="Retapez votre mot de passe" required>
                <button type="button" class="password-toggle" aria-label="Afficher le mot de passe"></button>
            </div>

            <div class="php-css-135r5v6">
                <button type="submit" class="btn btn-success php-css-mr8nop"
                   >Enregistrer</button>
            </div>
        </form>
    </div>
</div>
<?php echo $this->endSection(); ?>
