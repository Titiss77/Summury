<?php echo $this->extend('layout'); ?>
<?php echo $this->section('content'); ?>
<div class="actions-container">
    <a href="<?php echo base_url('/'); ?>" onclick="return retourAuxCartes(event, this.href);"
        class="btn btn-cancel">Retour aux cartes</a>
</div>

<div class="container php-css-u2psx1">
    <div class="card fade-in">
        <div class="card-body">
            <h2 class="header-title php-css-1wc575i">Mentions Légales</h2>

            <h3 class="php-css-1awaaey">1. Éditeur du site</h3>
            <p class="php-css-1vkpsqq">
                Le site <strong><?php echo env('SITENAME'); ?></strong> est un projet personnel.<br>
                Directeur de la publication : <?php echo env('PSEUDO'); ?><br>
                Contact : <a href="mailto:<?php echo env('EMAILPRO'); ?>"
                    style="color: var(--primary);"><?php echo env('EMAILPRO'); ?></a>
            </p>

            <h3 class="php-css-1awaaey">2. Hébergement</h3>
            <p class="php-css-1vkpsqq">
                Ce site est hébergé par : <strong>Byethost (iFastNet LTD)</strong><br>
                Adresse : 20-22 Wenlock Road, London, N1 7GU, United Kingdom<br>
                Site web : <a href="https://byet.host/" target="_blank"
                    class="php-css-19irvnf">https://byet.host/</a>
            </p>

            <h3 class="php-css-1awaaey">3. Propriété intellectuelle</h3>
            <p class="php-css-1vkpsqq">
                Le code source, le design et l'architecture du site <strong><?php echo env('SITENAME'); ?></strong> sont
                la propriété exclusive de son créateur. <br>
                Les affiches, images, titres et descriptions d'œuvres (Films, Séries, Animés, Mangas) appartiennent à
                leurs ayants droit respectifs et sont utilisés ici à des fins d'illustration et d'organisation
                personnelle.
            </p>

            <h3 class="php-css-1awaaey">4. Responsabilité</h3>
            <p class="php-css-1vkpsqq">
                <strong><?php echo env('SITENAME'); ?></strong> est un outil de gestion de collection (tableau de bord)
                permettant d'indexer des liens de visionnage. Le site n'héberge aucun contenu vidéo ou fichier illégal
                sur ses serveurs. L'éditeur ne saurait être tenu responsable du contenu des sites tiers pointés par les
                liens ajoutés par les utilisateurs.
            </p>
        </div>
    </div>
</div>
<?php echo $this->endSection(); ?>
