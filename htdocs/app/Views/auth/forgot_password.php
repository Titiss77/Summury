<?php echo $this->extend(config('Auth')->views['layout']); ?>
<?php echo $this->section('title'); ?>Mot de passe oublié<?php echo $this->endSection(); ?>

<?php echo $this->section('content'); ?>
<div class="php-css-gypwkt">
    <div class="form-container fade-in php-css-zb1pht">
        <h2 class="header-title php-css-1urtum7">Mot de passe oublié</h2>
        
        <?php if (session()->has('error')): ?>
            <div class="alert alert-danger"><?php echo esc(session('error')); ?></div>
        <?php endif; ?>

        <p class="php-css-1uysjbc">Entrez l'adresse e-mail associée à votre compte. Nous vous y enverrons un code de réinitialisation.</p>

        <form action="<?php echo base_url('forgot-password'); ?>" method="post">
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="email" class="form-label">Adresse e-mail</label>
                <input type="email" class="form-control" id="email" name="email" inputmode="email" autocomplete="email" placeholder="nom@exemple.com" required>
            </div>
            
            <div class="php-css-135r5v6">
                <button type="submit" class="btn btn-primary php-css-mr8nop">Envoyer le code</button>
            </div>
            
            <p class="php-css-9buk6p">
                <a href="<?php echo url_to('login'); ?>" style="font-weight: 700; color: var(--primary); text-decoration: underline transparent; transition: text-decoration-color 0.2s;">Retour à la connexion</a>
            </p>
        </form>
    </div>
</div>
<?php echo $this->endSection(); ?>
