<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo lang('Errors.number404') . ' - ' . lang('Errors.pageNotFound'); ?></title>

    <?php
    $rootCssVersion = file_exists(FCPATH . 'assets/css/global/root.css') ? filemtime(FCPATH . 'assets/css/global/root.css') : '1';
    $styleCssVersion = file_exists(FCPATH . 'assets/css/laptop/style.css') ? filemtime(FCPATH . 'assets/css/laptop/style.css') : '1';
    $mobileCssVersion = file_exists(FCPATH . 'assets/css/mobile/style.css') ? filemtime(FCPATH . 'assets/css/mobile/style.css') : '1';
    $phpViewsCssVersion = file_exists(FCPATH . 'assets/css/global/php-views.css') ? filemtime(FCPATH . 'assets/css/global/php-views.css') : '1';
    ?>
    <link rel="stylesheet" href="<?php echo base_url('assets/css/global/root.css?v=' . $rootCssVersion); ?>">
    <link rel="stylesheet" href="<?php echo base_url('assets/css/laptop/style.css?v=' . $styleCssVersion); ?>">
    <link rel="stylesheet" href="<?php echo base_url('assets/css/mobile/style.css?v=' . $mobileCssVersion); ?>">
    <link rel="stylesheet" href="<?php echo base_url('assets/css/global/php-views.css?v=' . $phpViewsCssVersion); ?>">

    <script>
    // Reprend le même système de thème que le layout principal.
    (function () {
        var palettes = ['gold', 'obsidian', 'midnight', 'emerald', 'ruby', 'rose', 'lime'];
        var modes = ['light', 'dark'];
        var palette = 'gold';
        var mode = 'dark';

        try {
            var storedPalette = localStorage.getItem('theme_palette');
            var storedMode = localStorage.getItem('theme_mode');
            if (palettes.indexOf(storedPalette) !== -1) palette = storedPalette;
            if (modes.indexOf(storedMode) !== -1) {
                mode = storedMode;
            } else {
                var legacy = localStorage.getItem('theme');
                if (legacy === 'light') mode = 'light';
                else if (palettes.indexOf(legacy) !== -1) palette = legacy;
            }
        } catch (_) {}

        document.documentElement.setAttribute('data-theme', palette + '-' + mode);
        document.documentElement.setAttribute('data-mode', mode);
        document.documentElement.setAttribute('data-bs-theme', mode);
    })();
    </script>
</head>

<body class="php-css-1e9x38h">
    <main class="empty-state shadow-card fade-in php-css-nkhf87">
        <h1 class="php-css-1s3501r">
            <?php echo lang('Errors.number404'); ?>
        </h1>
        <h2 class="php-css-1f4w9hr"><?php echo lang('Errors.pageNotFound'); ?></h2>
        <p class="php-css-qjkf3v">
            <?php if (ENVIRONMENT !== 'production') { ?>
                <?php echo nl2br(esc($message)); ?>
            <?php } else { ?>
                <?php echo lang('Errors.sorryCannotFind'); ?>
            <?php } ?>
        </p>
        <a class="btn" href="<?php echo base_url(); ?>">Retour à l’accueil</a>
    </main>
</body>
</html>
