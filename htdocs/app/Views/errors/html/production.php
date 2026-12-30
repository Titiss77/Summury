<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#111318">
    <title>Une erreur est survenue | <?= esc((string) env('SITENAME', 'Summury')) ?></title>
    <?php
    $rootCssVersion = is_file(FCPATH.'assets/css/global/root.css') ? (string) filemtime(FCPATH.'assets/css/global/root.css') : '1';
    $errorCssVersion = is_file(FCPATH.'assets/css/global/error-pages.css') ? (string) filemtime(FCPATH.'assets/css/global/error-pages.css') : '1';
    ?>
    <link rel="icon" type="image/svg+xml" href="<?= esc(base_url('favicon.svg?v=1'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/global/root.css?v='.$rootCssVersion), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/global/error-pages.css?v='.$errorCssVersion), 'attr') ?>">
    <script>
    (function () {
        var palettes = ['gold', 'obsidian', 'midnight', 'emerald', 'ruby', 'rose', 'lime'];
        var modes = ['light', 'dark'];
        var palette = 'gold';
        var mode = 'dark';
        try {
            var storedPalette = localStorage.getItem('theme_palette');
            var storedMode = localStorage.getItem('theme_mode');
            if (palettes.indexOf(storedPalette) !== -1) palette = storedPalette;
            if (modes.indexOf(storedMode) !== -1) mode = storedMode;
            else if (localStorage.getItem('theme') === 'light') mode = 'light';
            else if (palettes.indexOf(localStorage.getItem('theme')) !== -1) palette = localStorage.getItem('theme');
        } catch (_) {}
        document.documentElement.setAttribute('data-theme', palette + '-' + mode);
        document.documentElement.setAttribute('data-mode', mode);
        document.documentElement.setAttribute('data-bs-theme', mode);
    })();
    </script>
</head>
<body class="error-page">
    <main class="error-shell">
        <a class="error-brand" href="<?= esc(base_url(), 'attr') ?>" aria-label="Summury — retour à l’accueil">
            <img src="<?= esc(base_url('favicon.svg?v=1'), 'attr') ?>" alt="" width="34" height="34">
            <span><?= esc((string) env('SITENAME', 'Summury')) ?></span>
        </a>
        <section class="error-card" aria-labelledby="error-title">
            <div class="error-symbol" aria-hidden="true">
                <svg viewBox="0 0 48 48" fill="none">
                    <path d="M24 5.5 43 39H5L24 5.5Z" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/>
                    <path d="M24 17v10" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/>
                    <circle cx="24" cy="33" r="1.6" fill="currentColor"/>
                </svg>
            </div>
            <p class="error-eyebrow">Une petite interruption</p>
            <p class="error-code"><?= esc((string) http_response_code()) ?></p>
            <h1 id="error-title">Un imprévu est survenu.</h1>
            <p class="error-message">Summury rencontre actuellement une difficulté. Vos données ne sont pas nécessairement affectées. Réessayez dans quelques instants.</p>
            <?php if (ENVIRONMENT !== 'production') { ?>
                <details class="error-details">
                    <summary>Détails techniques</summary>
                    <pre><?= nl2br(esc($message)) ?></pre>
                </details>
            <?php } ?>
            <div class="error-actions">
                <a class="error-button error-button-primary" href="<?= esc(base_url(), 'attr') ?>">Retour à l’accueil</a>
                <button class="error-button error-button-secondary" type="button" onclick="if (history.length > 1) history.back(); else location.href = <?= json_encode(base_url()) ?>;">Page précédente</button>
            </div>
            <p class="error-footnote">Si le problème persiste, réessayez dans quelques instants.</p>
        </section>
        <footer class="error-footer">© <?= esc(date('Y')) ?> <?= esc((string) env('SITENAME', 'Summury')) ?></footer>
    </main>
</body>
</html>
