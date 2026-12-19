<?php echo $this->extend('layout'); ?>

<?php echo $this->section('content'); ?>
<div class="actions-container">
    <a href="<?php echo base_url('/'); ?>" onclick="return retourAuxCartes(event, this.href);"
        class="btn btn-cancel">Retour aux cartes</a>
</div>
<div class="container php-css-u2psx1">

    <div class="card fade-in">
        <div class="card-body">
            <h2 class="header-title php-css-1wc575i">Politique de Confidentialité</h2>

            <p class="php-css-1vkpsqq">
                La protection de vos données personnelles est importante pour nous. Cette page vous explique comment
                <strong><?php echo env('SITENAME'); ?></strong> gère vos informations.
            </p>

            <h3 class="php-css-1awaaey">1. Données collectées</h3>
            <p class="php-css-1vkpsqq">
                Lors de votre inscription, nous collectons uniquement les données strictement nécessaires au
                fonctionnement de votre compte :
            </p>
            <ul class="php-css-1vkpsqq">
                <li>Votre nom d'utilisateur (Pseudo)</li>
                <li>Votre adresse e-mail</li>
                <li>Votre mot de passe (stocké de manière sécurisée et cryptée)</li>
            </ul>

            <h3 class="php-css-1awaaey">2. Utilisation des données</h3>
            <p class="php-css-1vkpsqq">
                Vos données sont utilisées dans l'unique but de sécuriser votre compte, de sauvegarder vos cartes
                personnalisées, et de vous permettre de récupérer votre compte en cas d'oubli de mot de passe.
                <strong>En aucun cas</strong> vos données ne seront revendues ou cédées à des tiers.
            </p>

            <h3 class="php-css-1awaaey">3. Cookies</h3>
            <p class="php-css-1vkpsqq">
                <strong><?php echo env('SITENAME'); ?></strong> n'utilise pas de cookies publicitaires ou de traçage
                intrusif. Nous utilisons uniquement des cookies techniques dits "strictement nécessaires" :
            </p>
            <ul class="php-css-1vkpsqq">
                <li><strong>Cookies de session :</strong> Pour vous maintenir connecté.</li>
                <li><strong>Préférences :</strong> Pour mémoriser votre choix de thème (Sombre/Clair).</li>
            </ul>

            <h3 class="php-css-1awaaey">4. Vos droits (RGPD)</h3>
            <p class="php-css-1vkpsqq">
                Conformément à la réglementation européenne (RGPD), vous disposez d'un droit d'accès, de rectification,
                et de suppression de vos données. Vous pouvez supprimer toutes vos cartes depuis votre espace, ou
                demander la suppression définitive de votre compte en contactant l'administrateur du site.
            </p>
        </div>
    </div>
</div>
<?php echo $this->endSection(); ?>
