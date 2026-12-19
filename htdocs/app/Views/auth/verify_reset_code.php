<?php echo $this->extend(config('Auth')->views['layout']); ?>
<?php echo $this->section('title'); ?>Vérification du code<?php echo $this->endSection(); ?>

<?php echo $this->section('content'); ?>
<div class="php-css-gypwkt">
    <div class="form-container fade-in php-css-zb1pht">
        <h2 class="header-title php-css-1urtum7">Vérification du code</h2>
        
        <?php if (session()->has('message')): ?>
            <div class="alert alert-success"><?php echo esc(session('message')); ?></div>
        <?php endif; ?>
        <?php if (session()->has('error')): ?>
            <div class="alert alert-danger"><?php echo esc(session('error')); ?></div>
        <?php endif; ?>

        <p class="php-css-1uysjbc">Veuillez saisir le code à 6 chiffres que vous venez de recevoir par e-mail.</p>

        <form action="<?php echo base_url('forgot-password/verify'); ?>" method="post">
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="code" class="form-label php-css-r3etn2">Code à 6 chiffres</label>
                <input type="text" class="form-control php-css-aorz3y" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="123456" required>
            </div>
            
            <div class="php-css-135r5v6">
                <button type="submit" class="btn btn-primary php-css-mr8nop">Vérifier le code</button>
            </div>
            
            <p class="php-css-9buk6p">
                <a href="<?php echo url_to('login'); ?>" style="font-weight: 700; color: var(--primary); text-decoration: underline transparent; transition: text-decoration-color 0.2s;">Annuler et retourner à la connexion</a>
            </p>
        </form>
    </div>
</div>
<?php echo $this->endSection(); ?>
