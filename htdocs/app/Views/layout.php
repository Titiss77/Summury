<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php
use App\Libraries\AvatarCatalog;
    use App\Models\CronLogModel;

    echo env('SITENAME'); ?></title>
    <meta name="description"
        content="Votre tableau de bord personnel pour centraliser et suivre votre progression sur vos œuvres préférées.">
    <meta property="og:title" content="<?php echo env('SITENAME'); ?>">
    <meta property="og:description" content="Centralisez et suivez votre progression sur vos œuvres préférées.">
    <meta property="og:url" content="<?php echo base_url(); ?>">
    <meta property="og:type" content="website">

    <?php
    // Les ressources et appels AJAX restent sur l'origine courante, même si app.baseURL
    // pointe vers un alias canonique différent (www / sans www).
    $appBasePath = rtrim((string) parse_url(base_url(), PHP_URL_PATH), '/');
    $appUrl = static fn (string $path): string => $appBasePath.'/'.ltrim($path, '/');
    ?>

    <link rel="icon" type="image/svg+xml" href="<?php echo $appUrl('favicon.svg').'?v=1'; ?>">

    <!-- Préconnexion aux API externes pour optimiser le chargement des images -->
    <link rel="preconnect" href="https://image.tmdb.org" crossorigin>
    <link rel="preconnect" href="https://cdn.myanimelist.net" crossorigin>
    <link rel="dns-prefetch" href="https://image.tmdb.org">
    <link rel="dns-prefetch" href="https://cdn.myanimelist.net">
    <meta id="meta-theme-color" name="theme-color" content="#111318">

    <?php
        $dbPalette = null;
    $dbMode = null;
    if (auth()->loggedIn()) {
        $themeUser = auth()->user();
        $allowedPalettes = ['gold', 'obsidian', 'midnight', 'emerald', 'ruby', 'rose', 'lime'];
        $allowedModes = ['light', 'dark'];
        if (isset($themeUser->theme_palette) && in_array((string) $themeUser->theme_palette, $allowedPalettes, true)) {
            $dbPalette = (string) $themeUser->theme_palette;
        }
        if (isset($themeUser->theme_mode) && in_array((string) $themeUser->theme_mode, $allowedModes, true)) {
            $dbMode = (string) $themeUser->theme_mode;
        }
    }
    ?>
    <!-- Restauration du thème avant le rendu (priorité BDD si connecté, sinon localStorage) -->
    <script>
    (function() {
        var palettes = ['gold', 'obsidian', 'midnight', 'emerald', 'ruby', 'rose', 'lime'];
        var modes = ['light', 'dark'];
        var dbPalette = <?php echo json_encode($dbPalette); ?>;
        var dbMode = <?php echo json_encode($dbMode); ?>;
        var palette = 'gold';
        var mode = 'dark';

        if (dbPalette && palettes.indexOf(dbPalette) !== -1 && dbMode && modes.indexOf(dbMode) !== -1) {
            palette = dbPalette;
            mode = dbMode;
            try {
                localStorage.setItem('theme_palette', palette);
                localStorage.setItem('theme_mode', mode);
                localStorage.setItem('theme', mode);
            } catch (_) {}
        } else {
            try {
                var storedPalette = localStorage.getItem('theme_palette');
                var storedMode = localStorage.getItem('theme_mode');
                if (palettes.indexOf(storedPalette) !== -1) {
                    palette = storedPalette;
                }
                if (modes.indexOf(storedMode) !== -1) {
                    mode = storedMode;
                } else {
                    var legacy = localStorage.getItem('theme');
                    if (legacy === 'light') {
                        palette = 'gold';
                        mode = 'light';
                    } else if (legacy === 'obsidian') {
                        palette = 'obsidian';
                        mode = 'dark';
                    } else if (legacy === 'midnight') {
                        palette = 'midnight';
                        mode = 'dark';
                    } else if (legacy === 'emerald') {
                        palette = 'emerald';
                        mode = 'dark';
                    }
                }
            } catch (_) {}
        }

        document.documentElement.setAttribute('data-theme', palette + '-' + mode);
        document.documentElement.setAttribute('data-mode', mode);
        document.documentElement.setAttribute('data-bs-theme', mode);
    })();
    </script>

    <!-- Gestion du cache des assets -->
    <?php
    // Feuilles de style chargées dans l'ordre de cascade attendu.
    // Chaque fichier possède sa propre version de cache : une modification
    // d'un module invalide uniquement ce fichier, sans bundle ni @import.
    $stylesheets = [
        'assets/css/global/root.css',
        'assets/css/layout/base.css',
        'assets/css/components/navigation.css',
        'assets/css/components/cards.css',
        'assets/css/components/ui.css',
        'assets/css/components/profile.css',
        'assets/css/components/avatars.css',
        'assets/css/components/navigation-progress.css',
        'assets/css/components/bug-report.css',
        'assets/css/responsive/tablet.css',
        'assets/css/responsive/mobile.css',
        'assets/css/responsive/small-mobile.css',
        'assets/css/responsive/compact.css',
        'assets/css/responsive/touch.css',
        'assets/css/responsive/polish.css',
        'assets/css/layout/site-shell.css',
        'assets/css/pages/dashboard.css',
        'assets/css/pages/messages.css',
        'assets/css/pages/community.css',
        'assets/css/pages/data-tables.css',
        'assets/css/components/status-badges.css',
        'assets/css/pages/home.css',
        'assets/css/pages/profile-page.css',
        'assets/css/pages/home-subcategories.css',
        'assets/css/pages/admin-avatars.css',
        'assets/css/pages/admin-items.css',
        'assets/css/pages/auth.css',
        'assets/css/pages/bug-center.css',
        'assets/css/pages/dashboard-enhancements.css',
    ];
    $scriptJsVersion = file_exists(FCPATH.'assets/js/script.js') ? filemtime(FCPATH.'assets/js/script.js') : '1';
    $profileJsVersion = file_exists(FCPATH.'assets/js/profile.js') ? filemtime(FCPATH.'assets/js/profile.js') : '1';
    $categoriesNavVersion = file_exists(FCPATH.'assets/js/categories-nav.js') ? filemtime(FCPATH.'assets/js/categories-nav.js') : '1';
    $currentPath = trim((string) uri_string(), '/');
    $isFormPage = ('m' === $currentPath || str_starts_with($currentPath, 'm/'));
    $hasCategoryTabs = isset($headersWithNoLogin) && !empty($headersWithNoLogin);
    ?>
    <?php foreach ($stylesheets as $stylesheet) {
        $stylesheetPath = FCPATH.$stylesheet;
        $stylesheetVersion = is_file($stylesheetPath) ? filemtime($stylesheetPath) : '1';
        ?>
    <link rel="stylesheet"
        href="<?php echo $appUrl($stylesheet).'?v='.$stylesheetVersion; ?>">
    <?php } ?>

    <!-- Sécurité CSRF pour les requêtes AJAX -->
    <meta name="csrf-token" content="<?php echo csrf_hash(); ?>">
    <meta name="csrf-header" content="<?php echo csrf_header(); ?>">

    <!-- Variables globales exposées pour les scripts JS -->
    <script>
    window.siteConfig = {
        "baseUrl": "<?php echo $appUrl(''); ?>",
        "updateOrderUrl": "<?php echo $appUrl('o'); ?>",
        "updateAvatarUrl": "<?php echo $appUrl('p/avatar'); ?>",
        "updateThemeUrl": "<?php echo $appUrl('p/theme'); ?>",
        "isLoggedIn": <?php echo auth()->loggedIn() ? 'true' : 'false'; ?>,
        "favoritesUrl": "<?php echo $appUrl('favorites'); ?>",
        "favoriteToggleUrl": "<?php echo $appUrl('favorites/toggle'); ?>",
        "csrfHeader": "<?php echo csrf_header(); ?>",
        "csrfToken": "<?php echo csrf_hash(); ?>"
    };
    </script>

    <?php if (auth()->loggedIn()) { ?>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js" defer></script>
    <?php } ?>
    <script src="<?php echo $appUrl('assets/js/script.js').'?v='.$scriptJsVersion; ?>" defer></script>
    <script src="<?php echo $appUrl('assets/js/profile.js').'?v='.$profileJsVersion; ?>" defer></script>
    <script src="<?php echo $appUrl('assets/js/categories-nav.js').'?v='.$categoriesNavVersion; ?>" defer></script>
    <?php $dashboardEnhancementsVersion = file_exists(FCPATH.'assets/js/dashboard-enhancements.js') ? filemtime(FCPATH.'assets/js/dashboard-enhancements.js') : '1'; ?>
    <script src="<?php echo $appUrl('assets/js/dashboard-enhancements.js').'?v='.$dashboardEnhancementsVersion; ?>" defer></script>
    <?php
        if ($isFormPage) {
            $mediaAutofillVersion = file_exists(FCPATH.'assets/js/media-autofill.js') ? filemtime(FCPATH.'assets/js/media-autofill.js') : '1';
            ?>
    <script src="<?php echo $appUrl('assets/js/media-autofill.js').'?v='.$mediaAutofillVersion; ?>" defer></script>
    <?php } ?>

    <?php
    $basePath = rtrim((string) parse_url(base_url(), PHP_URL_PATH), '/');
    $currentUri = trim((string) uri_string(), '/');
    $isOnCategoryPage = ('' === $currentUri || str_starts_with($currentUri, 'c/'));
    ?>
    <script type="speculationrules">
        {
      "prerender": [
        {
          "where": {
            "and": [
              { "href_matches": "<?php echo $basePath; ?>/*" },
              <?php if ($isOnCategoryPage) { ?>
              { "not": { "href_matches": "<?php echo $basePath; ?>/c/*" } },
              <?php } ?>
              { "not": { "href_matches": "<?php echo $basePath; ?>/x" } },
              { "not": { "href_matches": "<?php echo $basePath; ?>/d/*" } },
              { "not": { "href_matches": "<?php echo $basePath; ?>/u/*" } },
              { "not": { "href_matches": "<?php echo $basePath; ?>/rr/*" } },
              { "not": { "href_matches": "<?php echo $basePath; ?>/rd/*" } },
              { "not": { "href_matches": "<?php echo $basePath; ?>/ra" } },
              { "not": { "href_matches": "<?php echo $basePath; ?>/re" } },
              { "not": { "href_matches": "<?php echo $basePath; ?>/p/export/*" } },
              { "not": { "href_matches": "<?php echo $basePath; ?>/a/i/*" } },
              { "not": { "href_matches": "<?php echo $basePath; ?>/a/v/*" } },
              { "not": { "href_matches": "<?php echo $basePath; ?>/a/u/*/x" } },
              { "not": { "href_matches": "<?php echo $basePath; ?>/a/u/*/b" } },
              { "not": { "href_matches": "<?php echo $basePath; ?>/a/sc/delete/*" } },
              { "not": { "href_matches": "<?php echo $basePath; ?>/a/fnd*" } }
            ]
          },
          "eagerness": "moderate"
        }
      ]
    }
    </script>
</head>

<body>
    <div id="toast-container" class="toast-container"></div>

    <header class="main-header">
        <h1>
            <a href="<?php echo base_url('/'); ?>" class="site-brand-link">
                <img class="logo-site" src="<?php echo $appUrl('favicon.svg').'?v=1'; ?>"
                    alt="<?php echo env('SITENAME'); ?> Logo" decoding="async"><?php echo env('SITENAME'); ?>
            </a>
        </h1>

        <div class="user-nav">
            <?php if ($hasCategoryTabs) { ?>
            <button type="button" id="header-search-trigger" class="header-search-btn"
                aria-label="Rechercher et filtrer les cartes (Ctrl+K)" title="Rechercher & filtrer (Ctrl+K)">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"
                    aria-hidden="true">
                    <path
                        d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0" />
                </svg>
                <kbd class="header-search-shortcut" aria-hidden="true">Ctrl K</kbd>
                <span class="header-search-dot" id="header-search-dot" hidden></span>
            </button>
            <?php } ?>

            <!-- Navigation conditionnelle selon l'état de connexion -->
            <?php
            if (auth()->loggedIn()) {
                $navUser = auth()->user();
                $navIsSuperAdmin = $navUser->inGroup('superadmin');
                $navIsAdmin = $navUser->inGroup('admin', 'superadmin');
                $navRoleLabel = $navIsSuperAdmin ? 'Super Admin' : ($navIsAdmin ? 'Administrateur' : 'Membre');

                $navPendingTotal = 0;
                $navToAdminCount = 0;
                $navDeadLinksCount = 0;
                $navBugCount = 0;
                $navUnreadMessagesCount = 0;

                $navDb = db_connect();
                if ($navDb->tableExists('private_conversations') && $navDb->tableExists('private_messages')) {
                    $navUnreadMessagesCount = $navDb->table('private_messages pm')
                        ->join('private_conversations pc', 'pc.id = pm.conversation_id')
                        ->where('pm.sender_id !=', (int) $navUser->id)
                        ->where('pm.read_at IS NULL', null, false)
                        ->groupStart()
                        ->where('pc.user_one_id', (int) $navUser->id)
                        ->orWhere('pc.user_two_id', (int) $navUser->id)
                        ->groupEnd()
                        ->countAllResults()
                    ;
                }

                if ($navIsAdmin) {
                    $navDb = db_connect();

                    if (isset($pendingTotal)) {
                        $navPendingTotal = (int) $pendingTotal;
                    } else {
                        $pendingItemsCount = $navDb
                            ->table('item')
                            ->where('is_public', 2)
                            ->where('deleted_at IS NULL', null, false)
                            ->countAllResults()
                        ;
                        $pendingRevsCount = $navDb
                            ->table('item_revisions')
                            ->where('revision_status', 'pending')
                            ->countAllResults()
                        ;
                        $navPendingTotal = $pendingItemsCount + $pendingRevsCount;
                    }

                    if (isset($toAdminCount)) {
                        $navToAdminCount = (int) $toAdminCount;
                    } else {
                        $navToAdminCount = $navDb
                            ->table('item')
                            ->where('id_division <=', 11)
                            ->where('is_public', 1)
                            ->where('id_user !=', 1)
                            ->where('transfer_ignored', 0)
                            ->where('deleted_at IS NULL', null, false)
                            ->countAllResults()
                        ;
                    }

                    $navDeadLinksCount = $navDb
                        ->table('cron_logs')
                        ->whereIn('task_name', [
                            CronLogModel::TASK_PENDING_USER_REPORT,
                            CronLogModel::TASK_CONFIRMED_DEAD,
                        ])
                        ->countAllResults()
                    ;
                }

                if ($navIsAdmin && $navDb->tableExists('bug_reports')) {
                    $navBugCount = $navDb->table('bug_reports')
                        ->whereIn('status', ['open', 'in_progress'])
                        ->countAllResults()
                    ;
                }

                $navAlertCount = $navPendingTotal + $navToAdminCount + $navDeadLinksCount;
                ?>
            <div class="profile-dropdown" id="header-profile-dropdown">
                <button type="button" class="welcome-text header-profile-btn" id="header-profile-trigger"
                    aria-haspopup="true" aria-expanded="false">
                    <span class="header-avatar-slot" data-avatar-slot="header">
                        <?php echo AvatarCatalog::render($navUser, 'header-profile-avatar', 26); ?>
                    </span>
                    <span class="header-profile-name"><?php echo esc($navUser->username); ?></span>
                    <?php if ($navIsAdmin && $navBugCount > 0) { ?>
                    <span class="header-alert-badge"
                        title="<?php echo $navBugCount; ?> signalement(s) non résolu(s) dans le centre de bugs"><?php echo $navBugCount; ?></span>
                    <?php } ?>
                    <?php if ($navUnreadMessagesCount > 0) { ?>
                    <span class="header-alert-badge header-alert-badge--messages"

                        title="<?php echo $navUnreadMessagesCount; ?> message(s) non lu(s)"><?php echo $navUnreadMessagesCount; ?></span>
                    <?php } ?>
                    <?php if ($navIsAdmin && $navAlertCount > 0) { ?>
                    <span class="header-alert-badge"
                        title="<?php echo $navAlertCount; ?> élément(s) en attente"><?php echo $navAlertCount; ?></span>
                    <?php } ?>
                    <svg class="header-profile-chevron" xmlns="http://www.w3.org/2000/svg" width="12" height="12"
                        fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                        <path fill-rule="evenodd"
                            d="M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708" />
                    </svg>
                </button>

                <div class="profile-dropdown-menu" id="header-profile-menu" role="menu" hidden>
                    <!-- En-tête du menu -->
                    <div class="profile-dropdown-header">
                        <span data-avatar-slot="header">
                            <?php echo AvatarCatalog::render($navUser, 'dropdown-user-avatar', 38); ?>
                        </span>
                        <div class="profile-dropdown-identity">
                            <strong><?php echo esc($navUser->username); ?></strong>
                            <span><?php echo esc($navRoleLabel); ?></span>
                        </div>
                        <a href="<?php echo base_url('p'); ?>" class="profile-dropdown-quicklink">Profil</a>
                    </div>

                    <div class="profile-dropdown-divider"></div>

                    <div class="profile-dropdown-group">
                        <a href="<?php echo base_url('messages'); ?>" class="profile-dropdown-item" role="menuitem">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor"
                                viewBox="0 0 16 16" aria-hidden="true">
                                <path
                                    d="M2 2a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h2v3l4-3h6a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H2zm1 4h10v1H3V6zm0 3h7v1H3V9z" />
                            </svg>
                            <span>Messagerie</span>
                            <?php if ($navUnreadMessagesCount > 0) { ?>
                            <span class="header-alert-badge profile-dropdown-badge--messages"
                               ><?php echo $navUnreadMessagesCount; ?></span>
                            <?php } ?>
                        </a>
                        <a href="<?php echo base_url('community'); ?>" class="profile-dropdown-item" role="menuitem">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor"
                                viewBox="0 0 16 16" aria-hidden="true">
                                <path d="M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6M2 14s-1 0-1-1 1-4 7-4 7 3 7 4-1 1-1 1z" />
                            </svg>
                            <span>Communauté</span>
                        </a>
                    </div>
                    <div class="profile-dropdown-divider"></div>

                    <!-- Section Compte & Paramètres -->
                    <div class="profile-dropdown-group">
                        <a href="<?php echo base_url('p'); ?>" class="profile-dropdown-item" role="menuitem">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor"
                                viewBox="0 0 16 16">                                <path d="M11 6a3 3 0 1 1-6 0 3 3 0 0 1 6 0" />
                                <path fill-rule="evenodd"
                                    d="M0 8a8 8 0 1 1 16 0A8 8 0 0 1 0 8m8-7a7 7 0 0 0-5.468 11.37C3.242 11.226 4.805 10 8 10s4.757 1.225 5.468 2.37A7 7 0 0 0 8 1" />
                            </svg>
                            <span>Mon profil</span>
                        </a>
                        <a href="<?php echo base_url('p?tab=display'); ?>" class="profile-dropdown-item"
                            role="menuitem">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor"
                                viewBox="0 0 16 16">
                                <path
                                    d="M8 4.754a3.246 3.246 0 1 0 0 6.492 3.246 3.246 0 0 0 0-6.492M5.754 8a2.246 2.246 0 1 1 4.492 0 2.246 2.246 0 0 1-4.492 0" />
                                <path
                                    d="M9.796 1.343c-.527-1.79-3.065-1.79-3.592 0l-.094.319a.873.873 0 0 1-1.255.52l-.292-.16c-1.64-.892-3.433.902-2.54 2.541l.159.292a.873.873 0 0 1-.52 1.255l-.319.094c-1.79.527-1.79 3.065 0 3.592l.319.094a.873.873 0 0 1 .52 1.255l-.16.292c-.892 1.64.901 3.434 2.541 2.54l.292-.159a.873.873 0 0 1 1.255.52l.094.319c.527 1.79 3.065 1.79 3.592 0l.094-.319a.873.873 0 0 1 1.255-.52l.292.16c1.64.893 3.434-.902 2.54-2.541l-.159-.292a.873.873 0 0 1 .52-1.255l.319-.094c1.79-.527 1.79-3.065 0-3.592l-.319-.094a.873.873 0 0 1-.52-1.255l.16-.292c.893-1.64-.902-3.433-2.541-2.54l-.292.159a.873.873 0 0 1-1.255-.52z" />
                            </svg>
                            <span>Paramètres</span>
                        </a>
                        <a href="<?php echo base_url('p?tab=security'); ?>" class="profile-dropdown-item"
                            role="menuitem">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor"
                                viewBox="0 0 16 16">
                                <path
                                    d="M8 1a2 2 0 0 1 2 2v4H6V3a2 2 0 0 1 2-2m3 6V3a3 3 0 0 0-6 0v4a2 2 0 0 0-2 2v5a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2" />
                            </svg>
                            <span>Sécurité</span>
                        </a>
                    </div>

                    <?php if ($navIsAdmin) { ?>
                    <div class="profile-dropdown-divider"></div>

                    <!-- Section Modération & Administration -->
                    <div class="profile-dropdown-group">
                        <span class="profile-dropdown-label">Administration</span>

                        <a href="<?php echo base_url('a/i'); ?>" class="profile-dropdown-item" role="menuitem">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor"
                                viewBox="0 0 16 16">
                                <path
                                    d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71z" />
                                <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16m7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0" />
                            </svg>
                            <span>Cartes en attente</span>
                            <?php if ($navPendingTotal > 0) { ?>
                            <span class="profile-dropdown-badge"><?php echo $navPendingTotal; ?></span>
                            <?php } ?>
                        </a>

                        <a href="<?php echo base_url('g'); ?>" class="profile-dropdown-item" role="menuitem">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor"
                                viewBox="0 0 16 16">
                                <path
                                    d="M0 8a8 8 0 1 1 16 0A8 8 0 0 1 0 8m7.5-6.923c-.67.204-1.335.82-1.887 1.855A8 8 0 0 0 5.145 4H7.5zM4.09 4a9.3 9.3 0 0 1 .64-1.539 7 7 0 0 1 .597-.933A7.03 7.03 0 0 0 2.255 4zm-.582 3.5c.03-.877.138-1.718.312-2.5H1.674a7 7 0 0 0-.656 2.5zM4.847 5a12.5 12.5 0 0 0-.338 2.5H7.5V5zM8.5 5v2.5h2.99a12.5 12.5 0 0 0-.337-2.5zM4.51 8.5a12.5 12.5 0 0 0 .337 2.5H7.5V8.5zm3.99 0V11h2.653c.187-.765.306-1.608.338-2.5zM5.145 12q.208.58.468 1.068c.552 1.035 1.218 1.65 1.887 1.855V12zm.182 2.472a7 7 0 0 1-.597-.933A9.3 9.3 0 0 1 4.09 12H2.255a7 7 0 0 0 3.072 2.472M3.82 11a13.7 13.7 0 0 1-.312-2.5h-2.49c.062.89.291 1.733.656 2.5zm6.853 3.472A7 7 0 0 0 13.745 12H11.91a9.3 9.3 0 0 1-.64 1.539 7 7 0 0 1-.597.933M8.5 12v2.923c.67-.204 1.335-.82 1.887-1.855q.26-.487.468-1.068zm3.68-1h2.146c.365-.767.594-1.61.656-2.5h-2.49a13.7 13.7 0 0 1-.312 2.5m2.802-3.5a7 7 0 0 0-.656-2.5H12.18c.174.782.282 1.623.312 2.5zM11.27 2.461c.247.464.462.98.64 1.539h1.835a7 7 0 0 0-3.072-2.472c.218.284.418.598.597.933M10.855 4a8 8 0 0 0-.468-1.068C9.835 1.897 9.17 1.282 8.5 1.077V4z" />
                            </svg>
                            <span>Autres publiques</span>
                            <?php if ($navToAdminCount > 0) { ?>
                            <span class="profile-dropdown-badge"><?php echo $navToAdminCount; ?></span>
                            <?php } ?>
                        </a>

                        <a href="<?php echo base_url('a/d'); ?>" class="profile-dropdown-item" role="menuitem">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor"
                                viewBox="0 0 16 16">
                                <path
                                    d="M6.354 5.5H4a3 3 0 0 0 0 6h3a3 3 0 0 0 2.83-4H9q-.13 0-.25.031A2 2 0 0 1 7 10.5H4a2 2 0 1 1 0-4h1.535c.218-.376.495-.714.82-1z" />
                                <path
                                    d="M9 5.5a3 3 0 0 0-2.83 4h1.098A2 2 0 0 1 9 6.5h3a2 2 0 1 1 0 4h-1.535a4 4 0 0 1-.82 1H12a3 3 0 1 0 0-6z" />
                            </svg>
                            <span>Liens morts</span>
                            <?php if ($navDeadLinksCount > 0) { ?>
                            <span class="profile-dropdown-badge"><?php echo $navDeadLinksCount; ?></span>
                            <?php } ?>
                        </a>

                        <a href="<?php echo base_url('a/bugs'); ?>" class="profile-dropdown-item" role="menuitem">
                            <span aria-hidden="true">⚠</span>
                            <span>Centre de bugs</span>
                            <?php if ($navBugCount > 0) { ?>
                                <span class="profile-dropdown-badge"><?php echo $navBugCount; ?></span>
                            <?php } ?>
                        </a>

                        <a href="<?php echo base_url('a/l'); ?>" class="profile-dropdown-item" role="menuitem">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor"
                                viewBox="0 0 16 16">
                                <path
                                    d="M5 10.5a.5.5 0 0 1 .5-.5h2a.5.5 0 0 1 0 1h-2a.5.5 0 0 1-.5-.5m0-2a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5m0-2a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5m0-2a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5" />
                                <path
                                    d="M3 0h10a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2v-1h1v1a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1V2a1 1 0 0 0-1-1H3a1 1 0 0 0-1 1v1H1V2a2 2 0 0 1 2-2" />
                            </svg>
                            <span>Logs &amp; Audit</span>
                        </a>

                        <?php if ($navIsSuperAdmin) { ?>
                        <a href="<?php echo base_url('a/u'); ?>" class="profile-dropdown-item" role="menuitem">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor"
                                viewBox="0 0 16 16">
                                <path
                                    d="M7 14s-1 0-1-1 1-4 5-4 5 3 5 4-1 1-1 1zm4-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6m-5.784 6A2.24 2.24 0 0 1 5 13c0-1.355.68-2.75 1.936-3.72A6.3 6.3 0 0 0 5 9c-4 0-5 3-5 4s1 1 1 1zM4.5 8a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5" />
                            </svg>
                            <span>Gérer les utilisateurs</span>
                        </a>

                        <a href="<?php echo base_url('a/sc'); ?>" class="profile-dropdown-item" role="menuitem">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor"
                                viewBox="0 0 16 16">
                                <path
                                    d="M10.478 1.647a.5.5 0 1 0-.956-.294l-4 13a.5.5 0 0 0 .956.294zM4.854 4.146a.5.5 0 0 1 0 .708L1.707 8l3.147 3.146a.5.5 0 0 1-.708.708l-3.5-3.5a.5.5 0 0 1 0-.708l3.5-3.5a.5.5 0 0 1 .708 0m6.292 0a.5.5 0 0 0 0 .708L14.293 8l-3.147 3.146a.5.5 0 0 0 .708.708l3.5-3.5a.5.5 0 0 0 0-.708l-3.5-3.5a.5.5 0 0 0-.708 0" />
                            </svg>
                            <span>Config Scraping</span>
                        </a>

                        <a href="<?php echo base_url('a/av'); ?>" class="profile-dropdown-item" role="menuitem">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor"
                                viewBox="0 0 16 16">
                                <path d="M6.002 5.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0" />
                                <path
                                    d="M2.002 1a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V3a2 2 0 0 0-2-2zm12 1a1 1 0 0 1 1 1v6.5l-3.777-1.947a.5.5 0 0 0-.577.093l-3.71 3.71-2.66-1.772a.5.5 0 0 0-.63.062L1.002 12V3a1 1 0 0 1 1-1z" />
                            </svg>
                            <span>Gérer les avatars</span>
                        </a>
                        <?php } ?>
                    </div>
                    <?php } ?>

                    <div class="profile-dropdown-divider"></div>

                    <!-- Déconnexion -->
                    <div class="profile-dropdown-group">
                        <a href="<?php echo base_url('x'); ?>"
                            class="profile-dropdown-item profile-dropdown-danger btn-logout" role="menuitem">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor"
                                viewBox="0 0 16 16">
                                <path fill-rule="evenodd"
                                    d="M10 12.5a.5.5 0 0 1-.5.5h-8a.5.5 0 0 1-.5-.5v-9a.5.5 0 0 1 .5-.5h8a.5.5 0 0 1 .5.5v2a.5.5 0 0 0 1 0v-2A1.5 1.5 0 0 0 9.5 2h-8A1.5 1.5 0 0 0 0 3.5v9A1.5 1.5 0 0 0 1.5 14h8a1.5 1.5 0 0 0 1.5-1.5v-2a.5.5 0 0 0-1 0z" />
                                <path fill-rule="evenodd"
                                    d="M15.854 8.354a.5.5 0 0 0 0-.708l-3-3a.5.5 0 0 0-.708.708L14.293 7.5H5.5a.5.5 0 0 0 0 1h8.793l-2.147 2.146a.5.5 0 0 0 .708.708z" />
                            </svg>
                            <span>Déconnexion</span>
                        </a>
                    </div>
                </div>
            </div>
            <?php } else { ?>
            <a href="<?php echo base_url('z'); ?>" class="btn-login">Connexion</a>
            <a href="<?php echo base_url('y'); ?>" class="btn-register">Créer un compte</a>
            <?php } ?>
        </div>
    </header>

    <!-- Barre unifiée : Onglets de catégories + Actions rapides -->
    <?php
    if ($hasCategoryTabs) {
        $navHeadersList = (auth()->loggedIn() && isset($headersWithLogin) && !empty($headersWithLogin))
            ? $headersWithLogin
            : $headersWithNoLogin;
        ?>
    <div class="sub-header-bar container">
        <nav class="category-nav" aria-label="Catégories">
            <?php foreach ($navHeadersList as $h) { ?>
            <a href="<?php echo base_url('c/'.$h['id']); ?>"
                class="nav-tab <?php echo (isset($currentHeaderId) && $currentHeaderId == $h['id']) ? 'active' : ''; ?>">
                <?php echo esc($h['nom']); ?>
            </a>
            <?php } ?>
        </nav>

        <?php if (auth()->loggedIn()) { ?>
        <div class="sub-header-actions">
            <a href="<?php echo base_url('r'); ?>" class="btn-trash-icon" title="Cartes supprimées (Corbeille)"
                aria-label="Cartes supprimées">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"
                    aria-hidden="true">
                    <path
                        d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0z" />
                    <path
                        d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4zM2.5 3h11V2h-11z" />
                </svg>
            </a>
            <a href="<?php echo base_url('m'); ?>" class="btn btn-success btn-add-card">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 16 16"
                    aria-hidden="true">
                    <path fill-rule="evenodd"
                        d="M8 2a.5.5 0 0 1 .5.5v5h5a.5.5 0 0 1 0 1h-5v5a.5.5 0 0 1-1 0v-5h-5a.5.5 0 0 1 0-1h5v-5A.5.5 0 0 1 8 2" />
                </svg>
                <span>Ajouter</span>
            </a>
        </div>
        <?php } ?>
    </div>
    <?php } else { ?>
    <nav class="category-nav container"></nav>
    <?php } ?>

    <!-- Popup de recherche & filtres -->
    <?php if ($hasCategoryTabs) { ?>
    <div id="search-modal" class="search-modal-backdrop" hidden role="dialog" aria-modal="true"
        aria-labelledby="search-modal-title">
        <div class="search-modal">
            <div class="search-modal-header">
                <div class="search-modal-input-wrap">
                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="currentColor"
                        viewBox="0 0 16 16" aria-hidden="true">
                        <path
                            d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0" />
                    </svg>
                    <label for="liveSearch" id="search-modal-title" class="sr-only">Rechercher une œuvre</label>
                    <input type="text" id="liveSearch" class="search-modal-input"
                        placeholder="Rechercher une œuvre... (titre, description)" autocomplete="off">
                    <button type="button" id="search-clear-input" class="search-modal-clear" aria-label="Effacer"
                        hidden>&times;</button>
                </div>
                <button type="button" class="search-modal-close" data-close-search-modal
                    aria-label="Fermer">&times;</button>
            </div>

            <div id="command-results" class="command-results" aria-live="polite" hidden></div>

            <div class="search-modal-body">
                <div class="search-modal-filters">
                    <div class="search-modal-field">
                        <label for="statusFilter" class="search-modal-label">Statut</label>
                        <select id="statusFilter" class="form-control card-filter-select"
                            aria-label="Filtrer par statut">
                            <option value="">Tous les statuts</option>
                        </select>
                    </div>
                    <div class="search-modal-field">
                        <label for="categoryFilter" class="search-modal-label">Catégorie</label>
                        <select id="categoryFilter" class="form-control card-filter-select"
                            aria-label="Filtrer par catégorie">
                            <option value="">Toutes les catégories</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="search-modal-footer">
                <span id="cardResultCount" class="card-result-count" aria-live="polite"></span>
                <div class="search-modal-footer-actions">
                    <button type="button" id="btn-reset-search-modal" class="btn btn-cancel btn-sm"
                        hidden>Réinitialiser</button>
                    <button type="button" class="btn btn-primary btn-sm" data-close-search-modal>Voir les
                        résultats</button>
                </div>
            </div>
        </div>
    </div>
    <?php } ?>

    <!-- Conteneur principal injectant le contenu des vues enfants -->
    <main class="container">
        <?php echo $this->renderSection('content'); ?>
    </main>

    <footer class="main-footer site-footer"
       >
        <div class="container site-footer-inner"
           >
            <div>
                <h3
                    class="site-footer-brand">
                    <img src="<?php echo $appUrl('favicon.svg').'?v=1'; ?>" alt="Logo" class="logo-footer">
                    <?php echo env('SITENAME'); ?>
                </h3>
                <p class="site-footer-description">
                    Votre tableau de bord personnel pour centraliser et suivre votre progression sur vos œuvres
                    préférées.
                </p>
            </div>
            <div>
                <h4 class="site-footer-heading">Navigation</h4>
                <ul class="footer-links site-footer-links">
                    <li><a href="<?php echo base_url('/'); ?>">Accueil</a></li>
                    <?php if (auth()->loggedIn()) { ?>
                    <li><a href="<?php echo base_url('p'); ?>">Mon Profil</a></li>
                    <li><a href="<?php echo base_url('m'); ?>">Ajouter une carte</a></li>
                    <li><a href="https://www.myutaku.com/" target="_blank">Agenda MyUtaku</a>
                    </li>
                    <?php } else { ?>
                    <li><a href="<?php echo base_url('z'); ?>">Connexion</a></li>
                    <li><a href="<?php echo base_url('y'); ?>">Créer un compte</a></li>
                    <?php } ?>
                </ul>
            </div>
            <div>
                <h4 class="site-footer-heading">Informations</h4>
                <ul class="footer-links site-footer-links">
                    <li><a href="<?php echo base_url('l'); ?>">Mentions légales</a></li>
                    <li><a href="<?php echo base_url('t'); ?>">CGU</a></li>
                    <li><a href="<?php echo base_url('v'); ?>">Politique de confidentialité</a></li>
                    <li><a href="<?php echo base_url('bug-report'); ?>">Signaler un bug</a></li>
                    <li><a href="mailto:<?php echo env('EMAILPRO'); ?>">Contactez-nous</a></li>
                </ul>
            </div>
        </div>
        <div class="site-footer-bottom">
            <p class="site-footer-copyright">
                &copy; <?php echo date('Y'); ?> <?php echo env('SITENAME'); ?>. Tous droits réservés.
            </p>
        </div>
    </footer>

    <!-- Bannière de consentement pour les cookies essentiels -->
    <div id="site-consent-box"
        class="site-consent-banner">
        <p class="site-consent-text">
            Nous utilisons des cookies techniques strictement nécessaires au fonctionnement du site. En continuant, vous
            acceptez leur utilisation. <a href="<?php echo base_url('v'); ?>" class="site-consent-link">En
                savoir plus</a>.
        </p>
        <button id="btn-understand-consent" class="btn btn-primary site-consent-button"
           >Compris</button>
    </div>

    <!-- Script du menu déroulant de profil -->
    <script>
    (function() {
        var dropdown = document.getElementById('header-profile-dropdown');
        var trigger = document.getElementById('header-profile-trigger');
        var menu = document.getElementById('header-profile-menu');
        if (!dropdown || !trigger || !menu) return;

        function setOpen(open) {
            menu.hidden = !open;
            dropdown.classList.toggle('is-open', open);
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        trigger.addEventListener('click', function(e) {
            e.stopPropagation();
            setOpen(menu.hidden);
        });

        document.addEventListener('click', function(e) {
            if (!menu.hidden && !dropdown.contains(e.target)) {
                setOpen(false);
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !menu.hidden) {
                setOpen(false);
            }
        });
    })();
    </script>

    <!-- Script de gestion du consentement (Local Storage) -->
    <script>
    (function() {
        var banner = document.getElementById('site-consent-box');
        var btn = document.getElementById('btn-understand-consent');
        var consentAccepted = false;
        try {
            consentAccepted = localStorage.getItem('site_consent_ok') === 'true';
        } catch (_) {}
        if (!consentAccepted) {
            banner.style.display = 'flex';
        }
        btn.addEventListener('click', function() {
            try {
                localStorage.setItem('site_consent_ok', 'true');
            } catch (_) {}
            banner.style.display = 'none';
        });
    })();
    </script>

    <!-- Détection automatique des incidents côté navigateur -->
    <script>
    (function () {
        'use strict';

        var endpoint = <?php echo json_encode(base_url('bug-report/automatic')); ?>;
        var csrfEndpoint = <?php echo json_encode(base_url('csrf-token')); ?>;
        var csrfHeader = <?php echo json_encode(csrf_header()); ?>;
        var csrfToken = <?php echo json_encode(csrf_hash()); ?>;
        var queue = [];
        var sending = false;
        var reported = Object.create(null);
        var pageReportCount = 0;
        var maxReportsPerPage = 12;

        function safePath(value) {
            try {
                var url = new URL(String(value || ''), window.location.href);
                return url.pathname.slice(0, 500);
            } catch (_) {
                return '';
            }
        }

        // Les annulations déclenchées par AbortController (ex. changement rapide
        // de catégorie) sont un mécanisme normal, pas un incident réseau.
        function isAbortError(error) {
            return !!error && (
                error.name === 'AbortError' ||
                error.code === 20
            );        }

        function report(type, message, extra) {
            message = String(message || '').trim().slice(0, 500);
            if (!message || pageReportCount >= maxReportsPerPage) return;

            var details = extra || {};
            var signature = [type, message, safePath(details.source || ''), details.line || 0].join('|');
            if (reported[signature]) return;

            reported[signature] = true;
            pageReportCount++;

            queue.push(Object.assign({
                type: type,
                message: message,
                page: window.location.pathname
            }, details));

            flushQueue();
        }

        function flushQueue() {
            if (sending || queue.length === 0) return;
            sending = true;

            var payload = queue.shift();
            fetch(csrfEndpoint, {
                credentials: 'same-origin',
                cache: 'no-store'
            }).then(function (response) {
                if (!response.ok) throw new Error('Impossible de renouveler le jeton CSRF');
                return response.json();
            }).then(function (tokenData) {
                if (tokenData && tokenData.csrf_token) csrfToken = tokenData.csrf_token;

                return fetch(endpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        [csrfHeader]: csrfToken
                    },
                    body: JSON.stringify(payload)
                });
            }).then(function (response) {
                if (!response.ok) throw new Error('Échec de transmission du signalement (' + response.status + ')');
                return response.json();
            }).then(function (data) {
                if (data && data.csrf_token) csrfToken = data.csrf_token;
            }).catch(function () {
                // Une panne du système de signalement ne doit jamais perturber le site.
            }).finally(function () {
                sending = false;
                if (queue.length) flushQueue();
            });
        }

        // Exceptions JavaScript non interceptées.
        window.addEventListener('error', function (event) {
            if (!event.message) return;
            report('javascript', event.message, {
                source: safePath(event.filename || ''),
                line: event.lineno || 0,
                column: event.colno || 0,
                stack: event.error && event.error.stack ? String(event.error.stack).slice(0, 6000) : ''
            });
        });

        // Ressources qui ne se chargent pas (scripts, feuilles CSS, images, iframes).
        window.addEventListener('error', function (event) {
            var target = event.target;
            if (!target || target === window || !target.tagName) return;

            var tag = String(target.tagName).toLowerCase();
            // Une source vide sur une image peut être résolue par le navigateur
            // vers l'URL de la page courante (ex. /m), ce qui crée un faux diagnostic.
            var rawResource = target.getAttribute('src') || target.getAttribute('href') || '';
            if (!rawResource.trim()) return;

            var resource = target.src || target.href || rawResource;
            var resourcePath = safePath(resource);
            if (!resourcePath) return;

            // L'événement "error" ne donne pas le statut HTTP. Resource Timing
            // fournit toutefois des indices lorsqu'une entrée a été créée.
            var timing = null;
            try {
                var entries = performance.getEntriesByName(resource, 'resource');
                if (entries.length) timing = entries[entries.length - 1];
            } catch (_) {}

            var resourceDetails = {
                source: resourcePath,
                resource_type: tag,
                resource_status: timing && typeof timing.responseStatus === 'number'
                    ? timing.responseStatus : null,
                duration_ms: timing ? Math.round(timing.duration) : null,
                transfer_size: timing && typeof timing.transferSize === 'number'
                    ? timing.transferSize : null,
                encoded_body_size: timing && typeof timing.encodedBodySize === 'number'
                    ? timing.encodedBodySize : null,
                initiator_type: timing && timing.initiatorType ? String(timing.initiatorType).slice(0, 40) : null,
                next_hop_protocol: timing && timing.nextHopProtocol ? String(timing.nextHopProtocol).slice(0, 30) : null,
                online: typeof navigator.onLine === 'boolean' ? navigator.onLine : null,
                effective_type: navigator.connection && navigator.connection.effectiveType
                    ? String(navigator.connection.effectiveType).slice(0, 20) : null,
                visibility_state: document.visibilityState || null
            };

            report('resource', 'Échec de chargement de la ressource ' + tag + ' : ' + resourcePath, resourceDetails);
        }, true);

        // Promesses rejetées sans gestionnaire.
        window.addEventListener('unhandledrejection', function (event) {
            var reason = event.reason;
            // Une annulation volontaire de requête ne doit pas polluer le centre de bugs.
            if (isAbortError(reason)) return;

            report('promise', reason && reason.message ? reason.message : String(reason), {
                stack: reason && reason.stack ? String(reason.stack).slice(0, 6000) : ''
            });
        });

        // Réponses HTTP serveur en erreur et échecs réseau via fetch().
        if (window.fetch) {
            var nativeFetch = window.fetch.bind(window);
            window.fetch = function () {
                var requestUrl = typeof arguments[0] === 'string'
                    ? arguments[0]
                    : (arguments[0] && arguments[0].url ? arguments[0].url : '');

                return nativeFetch.apply(window, arguments).then(function (response) {
                    var path = safePath(requestUrl);
                    if (response.status >= 500 && path !== safePath(endpoint) && path !== safePath(csrfEndpoint)) {
                        report('http', 'Réponse HTTP ' + response.status + ' sur ' + path, {
                            source: path,
                            status: response.status
                        });
                    }
                    return response;
                }, function (error) {
                    // fetch() rejette aussi sa promesse lorsqu'un AbortController
                    // interrompt normalement une requête devenue inutile.
                    if (!isAbortError(error)) {
                        var path = safePath(requestUrl);
                        if (path !== safePath(endpoint) && path !== safePath(csrfEndpoint)) {
                            report('network', 'Échec réseau sur ' + (path || 'une requête fetch') + ' : ' + (error && error.message ? error.message : 'connexion impossible'), {
                                source: path,
                                stack: error && error.stack ? String(error.stack).slice(0, 6000) : ''
                            });
                        }
                    }
                    // Ne pas avaler l'erreur : le code appelant garde la main sur son traitement.
                    throw error;
                });
            };
        }

        // Même surveillance pour les requêtes XMLHttpRequest utilisées par des bibliothèques.
        if (window.XMLHttpRequest) {
            var NativeXHR = window.XMLHttpRequest;
            var nativeOpen = NativeXHR.prototype.open;

            NativeXHR.prototype.open = function (method, url) {
                this.__bugReportUrl = String(url || '');
                return nativeOpen.apply(this, arguments);
            };

            var nativeSend = NativeXHR.prototype.send;
            NativeXHR.prototype.send = function () {
                var xhr = this;
                xhr.addEventListener('loadend', function () {
                    var path = safePath(xhr.__bugReportUrl || '');
                    if (path === safePath(endpoint) || path === safePath(csrfEndpoint)) return;

                    if (xhr.status >= 500) {
                        report('http', 'Réponse HTTP ' + xhr.status + ' sur ' + path, {
                            source: path,
                            status: xhr.status
                        });
                    } else if (xhr.status === 0) {
                        report('network', 'Échec réseau XMLHttpRequest sur ' + (path || 'une requête'), {
                            source: path
                        });
                    }
                }, { once: true });

                return nativeSend.apply(this, arguments);
            };
        }
    })();
    </script>

    <!-- Collecte complémentaire : console, CSP et ressources lentes/échouées -->
    <script>
    (function () {
        'use strict';
        if (window.__summuryDiagnosticsInstalled) return;
        window.__summuryDiagnosticsInstalled = true;

        var endpointPath = new URL(<?php echo json_encode(base_url('bug-report/automatic')); ?>, location.href).pathname;
        var csrfPath = new URL(<?php echo json_encode(base_url('csrf-token')); ?>, location.href).pathname;
        var originalError = console.error ? console.error.bind(console) : null;
        var originalWarn = console.warn ? console.warn.bind(console) : null;

        function pathOf(value) {
            try { return new URL(String(value || ''), location.href).pathname.slice(0, 500); }
            catch (_) { return ''; }
        }

        function sendDiagnostic(type, severity, message, source) {
            if (typeof window.fetch !== 'function') return;
            var path = pathOf(source);
            if (path === endpointPath || path === csrfPath) return;
            var token = document.querySelector('meta[name="csrf-token"]');
            var header = document.querySelector('meta[name="csrf-header"]');
            if (!token || !header) return;

            window.fetch(<?php echo json_encode(base_url('csrf-token')); ?>, {
                credentials: 'same-origin',
                cache: 'no-store'
            }).then(function (response) {
                if (!response.ok) throw new Error('CSRF refresh failed');
                return response.json();
            }).then(function (data) {
                if (data && data.csrf_token) token.content = data.csrf_token;
                return window.fetch(<?php echo json_encode(base_url('bug-report/automatic')); ?>, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        [header.content]: token.content
                    },
                    body: JSON.stringify({
                        type: type,
                        severity: severity,
                        message: String(message || 'Incident navigateur').slice(0, 500),
                        source: path,
                        page: location.pathname
                    })
                });
            }).catch(function () {});
        }

        if (originalError) {
            console.error = function () {
                try {
                    var message = Array.prototype.map.call(arguments, function (part) {
                        return part instanceof Error ? part.message : String(part);
                    }).join(' ').slice(0, 500);
                    if (message) sendDiagnostic('console', 'error', message, location.pathname);
                } catch (_) {}
                return originalError.apply(console, arguments);
            };
        }

        if (originalWarn) {
            console.warn = function () {
                try {
                    var message = Array.prototype.map.call(arguments, String).join(' ').slice(0, 500);
                    if (message) sendDiagnostic('console_warning', 'info', message, location.pathname);
                } catch (_) {}
                return originalWarn.apply(console, arguments);
            };
        }

        window.addEventListener('securitypolicyviolation', function (event) {
            sendDiagnostic('security', 'warning',
                'Content Security Policy : ' + String(event.violatedDirective || 'directive inconnue'),
                event.blockedURI || location.pathname);
        });

        // Les ressources terminées avec une durée anormalement élevée sont signalées.
        if (window.PerformanceObserver) {
            try {
                var observer = new PerformanceObserver(function (list) {
                    list.getEntries().forEach(function (entry) {
                        if (entry.duration > 15000 && entry.name) {
                            sendDiagnostic('slow_resource', 'info',
                                'Ressource lente (' + Math.round(entry.duration) + ' ms)',
                                entry.name);
                        }
                    });
                });
                observer.observe({ type: 'resource', buffered: true });
            } catch (_) {}
        }
    })();
    </script>

    <!-- Système de notifications (Toasts) via Flashdata de CodeIgniter -->
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        <?php if (session()->getFlashdata('success')) { ?>
        if (typeof showToast === 'function') showToast(
            <?php echo json_encode(session()->getFlashdata('success')); ?>, "success");
        <?php } ?>
        <?php if (session()->getFlashdata('error')) { ?>
        if (typeof showToast === 'function') showToast(
            <?php echo json_encode(session()->getFlashdata('error')); ?>, "danger");
        <?php } ?>
        <?php if (session()->getFlashdata('message')) { ?>
        if (typeof showToast === 'function') showToast(
            <?php echo json_encode(session()->getFlashdata('message')); ?>, "info");
        <?php } ?>
    });
    </script>
</body>

</html>