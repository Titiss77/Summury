<?php echo $this->extend('layout'); ?>
<?php echo $this->section('content'); ?>
<div class="actions-container">
<a href="<?php echo base_url('/'); ?>" onclick="return retourAuxCartes(event, this.href);" class="btn btn-cancel">Retour aux cartes</a>
</div>

<div class="container php-css-u2psx1">
    <div class="card fade-in">
        <div class="card-body">
            <h2 class="header-title php-css-1wc575i">Conditions Générales d'Utilisation (CGU)</h2>
            <p class="php-css-1vkpsqq">Dernière mise à jour : <?php echo date('d/m/Y'); ?></p>

            <h3 class="php-css-1awaaey">1. Présentation du service</h3>
            <p class="php-css-1vkpsqq">
                <strong><?php echo env('SITENAME'); ?></strong> est un tableau de bord personnel permettant à
                l'utilisateur de centraliser, organiser et suivre l'état d'avancement de ses œuvres (films, séries,
                animés, mangas).
            </p>

            <h3 class="php-css-1awaaey">2. Accès et Inscription</h3>
            <p class="php-css-1vkpsqq">
                L'utilisation de certaines fonctionnalités requiert la création d'un compte. Vous êtes responsable du
                maintien de la confidentialité de vos identifiants de connexion.
            </p>

            <h3 class="php-css-1awaaey">3. Responsabilité de l'utilisateur
            </h3>
            <p class="php-css-1vkpsqq">
                L'utilisateur s'engage à utiliser le site dans le respect des lois en vigueur. Les liens ajoutés sur la
                plateforme le sont sous la seule responsabilité de l'utilisateur. L'éditeur ne peut être tenu
                responsable du contenu des sites tiers référencés via ces liens.
            </p>

            <h3 class="php-css-1awaaey">4. Propriété et Modération</h3>
            <p class="php-css-1vkpsqq">
                L'éditeur se réserve le droit de modérer, refuser ou supprimer tout contenu public qui ne respecterait
                pas l'esprit du site ou la législation, sans préavis.
            </p>
        </div>
    </div>
</div>
<?php echo $this->endSection(); ?>
