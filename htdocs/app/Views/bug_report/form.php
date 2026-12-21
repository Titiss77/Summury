<?php echo $this->extend('layout'); ?>
<?php echo $this->section('content'); ?>

<div class="container php-css-1syhumo">
    <div class="actions-container">
        <a href="<?php echo base_url('/'); ?>" class="btn btn-cancel">Retour au site</a>
    </div>

    <h2>Signaler un bug</h2>
    <p>Décris ce qui ne fonctionne pas. Les informations techniques de base (page, navigateur et compte connecté) seront jointes automatiquement.</p>

    <?php if (session()->has('errors')) { ?>
        <div class="alert alert-danger">
            <?php foreach (session('errors') as $error) { ?><p><?php echo esc($error); ?></p><?php } ?>
        </div>
    <?php } ?>

    <form method="post" action="<?php echo base_url('bug-report'); ?>">
        <?php echo csrf_field(); ?>
        <div class="form-group">
            <label for="bug-message">Que s'est-il passé ?</label>
            <textarea id="bug-message" name="message" rows="5" maxlength="3000" required
                placeholder="Ex. : Lorsque je clique sur +1, un message d'erreur apparaît..."><?php echo esc(old('message')); ?></textarea>
        </div>
        <div class="form-group">
            <label for="bug-steps">Étapes pour reproduire (facultatif)</label>
            <textarea id="bug-steps" name="steps" rows="3" maxlength="3000"
                placeholder="1. Ouvrir une carte..."><?php echo esc(old('steps')); ?></textarea>
        </div>
        <div class="form-group">
            <label for="bug-expected">Résultat attendu (facultatif)</label>
            <textarea id="bug-expected" name="expected" rows="2" maxlength="1000"><?php echo esc(old('expected')); ?></textarea>
        </div>
        <input type="hidden" name="page" value="<?php echo esc('/' . trim((string) uri_string(), '/')); ?>">
        <button type="submit" class="btn btn-primary">Envoyer le signalement</button>
    </form>
</div>

<?php echo $this->endSection(); ?>
