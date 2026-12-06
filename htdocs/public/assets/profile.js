(function () {
    'use strict';

    const ALLOWED_MODES = ['light', 'dark'];
    const ALLOWED_PALETTES = ['gold', 'obsidian', 'midnight', 'emerald', 'ruby', 'rose', 'lime'];
    const THEME_COLORS = {
        'gold-light': '#f3f5f8',
        'gold-dark': '#111318',
        'obsidian-light': '#f4f4f5',
        'obsidian-dark': '#09090b',
        'midnight-light': '#f1f5f9',
        'midnight-dark': '#0b1120',
        'emerald-light': '#f0f7f4',
        'emerald-dark': '#0b1411',
        'ruby-light': '#faf3f3',
        'ruby-dark': '#160c0e',
        'rose-light': '#fcf4f8',
        'rose-dark': '#160c12',
        'lime-light': '#f5f9f0',
        'lime-dark': '#0f150a',
    };

    const SVG_EYE = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/><path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/></svg>';
    const SVG_EYE_SLASH = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7.028 7.028 0 0 0-2.79.588l.77.771A5.944 5.944 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.134 13.134 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755-.165.165-.337.328-.517.486l.708.709z"/><path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829l.822.822zm-2.943 1.299.822.822a3.5 3.5 0 0 1-4.474-4.474l.823.823a2.5 2.5 0 0 0 2.829 2.829z"/><path d="M3.35 5.47c-.18.16-.353.322-.518.487A13.134 13.134 0 0 0 1.172 8l.195.288c.335.48.83 1.12 1.465 1.755C4.121 11.332 5.881 12.5 8 12.5c.716 0 1.39-.133 2.02-.36l.77.772A7.029 7.029 0 0 1 8 13.5C3 13.5 0 8 0 8s.939-1.721 2.641-3.238l.708.709zm10.296 8.884-12-12 .708-.708 12 12-.708.708z"/></svg>';

    const CACHE_PREFIX = 'prof_cache_v1_';
    const CACHE_TTL_MS = 2 * 60 * 1000; // 2 minutes
    const pendingFetches = new Map();

    function startTopProgressBar() {
        let bar = document.getElementById('nav-progress-bar');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'nav-progress-bar';
            document.body.appendChild(bar);
        }
        bar.classList.remove('active');
        void bar.offsetWidth;
        bar.classList.add('active');
    }

    function enhanceReturnToCardsLinks() {
        let lastCards = null;
        try {
            lastCards = sessionStorage.getItem('last_cards_url');
        } catch (_) {}

        document.querySelectorAll('a[onclick*="retourAuxCartes"]').forEach((link) => {
            if (lastCards) {
                link.href = lastCards;
            }
            link.removeAttribute('onclick');
            link.addEventListener('click', (e) => {
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                link.classList.add('is-navigating');
                startTopProgressBar();
            });
        });
    }

    function getCachedTab(key) {
        try {
            const raw = sessionStorage.getItem(CACHE_PREFIX + key);
            if (!raw) return null;
            const entry = JSON.parse(raw);
            if (Date.now() - entry.ts > CACHE_TTL_MS) {
                sessionStorage.removeItem(CACHE_PREFIX + key);
                return null;
            }
            return entry.html;
        } catch (_) {
            return null;
        }
    }

    function setCachedTab(key, html) {
        try {
            sessionStorage.setItem(CACHE_PREFIX + key, JSON.stringify({ html, ts: Date.now() }));
        } catch (_) {
            clearProfileCache();
        }
    }

    function clearProfileCache() {
        try {
            for (let i = sessionStorage.length - 1; i >= 0; i--) {
                const k = sessionStorage.key(i);
                if (k && k.startsWith(CACHE_PREFIX)) {
                    sessionStorage.removeItem(k);
                }
            }
        } catch (_) {}
    }

    function getSavedThemeConfig() {
        let palette = 'gold';
        let mode = 'dark';
        try {
            const storedPalette = localStorage.getItem('theme_palette');
            const storedMode = localStorage.getItem('theme_mode');
            if (ALLOWED_PALETTES.includes(storedPalette)) {
                palette = storedPalette;
            }
            if (ALLOWED_MODES.includes(storedMode)) {
                mode = storedMode;
            } else {
                const legacy = localStorage.getItem('theme');
                if (legacy === 'light') { palette = 'gold'; mode = 'light'; }
                else if (legacy === 'obsidian') { palette = 'obsidian'; mode = 'dark'; }
                else if (legacy === 'midnight') { palette = 'midnight'; mode = 'dark'; }
                else if (legacy === 'emerald') { palette = 'emerald'; mode = 'dark'; }
            }
        } catch (_) {}
        return { palette, mode };
    }

    async function persistThemeToDb(palette, mode) {
        if (!window.siteConfig || !window.siteConfig.isLoggedIn || !window.siteConfig.updateThemeUrl) {
            return;
        }

        try {
            const response = await fetch(window.siteConfig.updateThemeUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    [window.siteConfig.csrfHeader]: window.siteConfig.csrfToken,
                },
                body: JSON.stringify({ palette, mode }),
            });

            const data = await response.json();
            if (data && data.csrf_token) {
                window.siteConfig.csrfToken = data.csrf_token;
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) csrfMeta.setAttribute('content', data.csrf_token);
            }

            if (!response.ok || !data || !data.success) {
                notify((data && data.message) || 'Impossible de sauvegarder le thème.', 'danger');
            }
        } catch (_) {
            notify('Erreur réseau lors de la sauvegarde du thème.', 'danger');
        }
    }

    function applyTheme(palette, mode, shouldPersist = false) {
        const finalPalette = ALLOWED_PALETTES.includes(palette) ? palette : 'gold';
        const finalMode = ALLOWED_MODES.includes(mode) ? mode : 'dark';
        const themeKey = `${finalPalette}-${finalMode}`;

        document.documentElement.setAttribute('data-theme', themeKey);
        document.documentElement.setAttribute('data-mode', finalMode);
        document.documentElement.setAttribute('data-bs-theme', finalMode);

        try {
            localStorage.setItem('theme_palette', finalPalette);
            localStorage.setItem('theme_mode', finalMode);
            localStorage.setItem('theme', finalMode);
        } catch (_) {}

        const metaThemeColor = document.getElementById('meta-theme-color');
        if (metaThemeColor) {
            metaThemeColor.setAttribute('content', THEME_COLORS[themeKey] || '#111318');
        }

        document.querySelectorAll('.theme-mode-btn').forEach((btn) => {
            const active = btn.getAttribute('data-mode-choice') === finalMode;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-checked', active ? 'true' : 'false');
        });

        document.querySelectorAll('.theme-option-card').forEach((card) => {
            const active = card.getAttribute('data-palette-choice') === finalPalette;
            card.classList.toggle('is-active', active);
            card.setAttribute('aria-checked', active ? 'true' : 'false');
        });

        if (shouldPersist) {
            persistThemeToDb(finalPalette, finalMode);
        }
    }

    function notify(message, type = 'success') {
        if (typeof window.showToast === 'function') {
            window.showToast(message, type);
        }
    }

    function normalizeTabUrl(rawUrl) {
        const parsed = new URL(rawUrl, window.location.origin);
        const tab = parsed.searchParams.get('tab');
        parsed.search = tab && tab !== 'profile' ? `?tab=${encodeURIComponent(tab)}` : '';
        parsed.hash = '';
        return parsed.toString();
    }

    function updateAvatarSlots(avatarUrl, initial) {
        const slotConfigs = [
            { selector: '[data-avatar-slot="header"]', className: 'header-profile-avatar', size: 26 },
            { selector: '[data-avatar-slot="member"]', className: 'profile-avatar', size: 56 },
            { selector: '[data-avatar-slot="section"]', className: 'profile-avatar-lg', size: 68 },
        ];

        slotConfigs.forEach(({ selector, className, size }) => {
            document.querySelectorAll(selector).forEach((slot) => {
                if (avatarUrl) {
                    const img = document.createElement('img');
                    img.src = avatarUrl;
                    img.alt = 'Avatar';
                    img.className = `${className} user-avatar-img`;
                    img.width = size;
                    img.height = size;
                    img.loading = 'lazy';
                    img.decoding = 'async';
                    slot.replaceChildren(img);
                } else {
                    const span = document.createElement('span');
                    span.className = `${className} user-avatar-initial`;
                    span.style.width = `${size}px`;
                    span.style.height = `${size}px`;
                    span.setAttribute('aria-hidden', 'true');
                    span.textContent = initial || 'U';
                    slot.replaceChildren(span);
                }
            });
        });
    }

    function initAvatarPicker(container) {
        const modal = container.querySelector('#avatar-picker-modal');
        if (!modal || modal.dataset.bound === '1') return;
        modal.dataset.bound = '1';

        document.querySelectorAll('body > #avatar-picker-modal').forEach((oldModal) => {
            if (oldModal !== modal) oldModal.remove();
        });
        document.body.appendChild(modal);

        const searchInput = modal.querySelector('#avatar-search-input');
        const randomBtn = modal.querySelector('#btn-random-avatar');
        const saveBtn = modal.querySelector('#btn-save-avatar');
        const resetBtn = container.querySelector('#btn-reset-avatar');
        const countEl = modal.querySelector('#avatar-modal-count');
        const noResultsEl = modal.querySelector('#avatar-no-results');
        const tiles = Array.from(modal.querySelectorAll('.avatar-tile'));
        const groups = Array.from(modal.querySelectorAll('.avatar-category-group'));

        let selectedAvatarId = modal.dataset.currentAvatar || '';

        const setSelectedTile = (id, scrollIntoView = false) => {
            selectedAvatarId = id || '';
            tiles.forEach((tile) => {
                const isMatch = tile.dataset.avatarId === selectedAvatarId;
                tile.classList.toggle('is-selected', isMatch);
                if (isMatch && scrollIntoView) {
                    tile.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
                }
            });
        };

        const openModal = () => {
            selectedAvatarId = modal.dataset.currentAvatar || '';
            setSelectedTile(selectedAvatarId, false);
            if (searchInput) {
                searchInput.value = '';
                applySearch();
            }
            modal.hidden = false;
            document.body.style.overflow = 'hidden';
            setTimeout(() => searchInput && searchInput.focus(), 50);
        };

        const closeModal = () => {
            modal.hidden = true;
            document.body.style.overflow = '';
        };

        const applySearch = () => {
            const query = (searchInput ? searchInput.value : '').trim().toLocaleLowerCase('fr');
            let visibleTotal = 0;

            groups.forEach((group) => {
                let visibleInGroup = 0;
                group.querySelectorAll('.avatar-tile').forEach((tile) => {
                    const hay = tile.dataset.avatarSearch || '';
                    const match = !query || hay.includes(query);
                    tile.hidden = !match;
                    if (match) {
                        visibleInGroup++;
                        visibleTotal++;
                    }
                });
                group.hidden = visibleInGroup === 0;
                const countBadge = group.querySelector('.avatar-category-count');
                if (countBadge) countBadge.textContent = String(visibleInGroup);
            });

            if (countEl) {
                countEl.textContent = `${visibleTotal} icône${visibleTotal > 1 ? 's' : ''}`;
            }
            if (noResultsEl) {
                noResultsEl.hidden = visibleTotal > 0;
            }
        };

        const persistAvatar = async (avatarId) => {
            const url = (window.siteConfig && window.siteConfig.updateAvatarUrl)
                ? window.siteConfig.updateAvatarUrl
                : `${window.siteConfig.baseUrl}p/avatar`;

            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    [window.siteConfig.csrfHeader]: window.siteConfig.csrfToken,
                },
                body: JSON.stringify({ avatar: avatarId }),
            });

            let data = null;
            const rawText = await response.text();
            try {
                data = JSON.parse(rawText);
            } catch (_) {
                console.error('[Avatar] Réponse non-JSON:', response.status, rawText);
                throw new Error(`Erreur serveur (HTTP ${response.status}).`);
            }

            if (data && data.csrf_token) {
                window.siteConfig.csrfToken = data.csrf_token;
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) csrfMeta.setAttribute('content', data.csrf_token);
            }

            if (!response.ok || !data || !data.success) {
                console.error('[Avatar] Échec sauvegarde:', response.status, data);
                const errMsg = (data && (data.message || data.error || data.title))
                    || `Impossible de mettre à jour votre avatar (HTTP ${response.status}).`;
                throw new Error(errMsg);
            }

            modal.dataset.currentAvatar = data.avatar || '';
            updateAvatarSlots(data.avatar_url || null, data.initial || 'U');
            if (resetBtn) resetBtn.hidden = !data.avatar;
            clearProfileCache();
            notify(data.message || 'Avatar mis à jour !', 'success');
        };

        container.querySelectorAll('[data-open-avatar-modal]').forEach((btn) => {
            btn.addEventListener('click', openModal);
        });

        modal.querySelectorAll('[data-close-avatar-modal]').forEach((btn) => {
            btn.addEventListener('click', closeModal);
        });

        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });

        document.addEventListener('keydown', (e) => {
            if (!modal.isConnected) return;
            if (e.key === 'Escape' && !modal.hidden) closeModal();
        });

        tiles.forEach((tile) => {
            tile.addEventListener('click', () => {
                setSelectedTile(tile.dataset.avatarId || '', false);
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', applySearch);
        }

        if (randomBtn) {
            randomBtn.addEventListener('click', () => {
                const visibleTiles = tiles.filter((t) => !t.hidden);
                const pool = visibleTiles.length > 0 ? visibleTiles : tiles;
                if (!pool.length) return;
                const randomTile = pool[Math.floor(Math.random() * pool.length)];
                setSelectedTile(randomTile.dataset.avatarId || '', true);
            });
        }

        if (saveBtn) {
            saveBtn.addEventListener('click', async () => {
                if (!selectedAvatarId) {
                    notify('Sélectionnez un avatar avant de valider.', 'info');
                    return;
                }
                saveBtn.disabled = true;
                try {
                    await persistAvatar(selectedAvatarId);
                    closeModal();
                } catch (err) {
                    notify(err.message || 'Erreur lors de la sauvegarde.', 'danger');
                } finally {
                    saveBtn.disabled = false;
                }
            });
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', async () => {
                resetBtn.disabled = true;
                try {
                    await persistAvatar('');
                    setSelectedTile('', false);
                } catch (err) {
                    notify(err.message || 'Erreur lors de la réinitialisation.', 'danger');
                } finally {
                    resetBtn.disabled = false;
                }
            });
        }
    }

    function bindProfileContentEvents(container) {
        if (!container) return;

        // 0. Sélecteur d'avatar (onglet Profil)
        initAvatarPicker(container);

        // 1. Mode Clair / Sombre + Palettes (?tab=display)
        const { palette: currentPalette, mode: currentMode } = getSavedThemeConfig();

        container.querySelectorAll('.theme-mode-btn').forEach((btn) => {
            const active = btn.getAttribute('data-mode-choice') === currentMode;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-checked', active ? 'true' : 'false');

            btn.addEventListener('click', function () {
                const chosenMode = this.getAttribute('data-mode-choice');
                const { palette } = getSavedThemeConfig();
                applyTheme(palette, chosenMode, true);
            });
        });

        container.querySelectorAll('.theme-option-card').forEach((card) => {
            const active = card.getAttribute('data-palette-choice') === currentPalette;
            card.classList.toggle('is-active', active);
            card.setAttribute('aria-checked', active ? 'true' : 'false');

            card.addEventListener('click', function () {
                const chosenPalette = this.getAttribute('data-palette-choice');
                const { mode } = getSavedThemeConfig();
                applyTheme(chosenPalette, mode, true);
            });
        });

        // 2. Option : ouvrir les catégories par défaut
        const openDivisionsToggle = container.querySelector('#toggle-open-divisions');
        if (openDivisionsToggle) {
            let enabled = false;
            try {
                enabled = localStorage.getItem('defaultOpenDivisions') === 'true';
            } catch (_) {}
            openDivisionsToggle.checked = enabled;

            openDivisionsToggle.addEventListener('change', function () {
                try {
                    localStorage.setItem('defaultOpenDivisions', this.checked ? 'true' : 'false');
                } catch (_) {}
                notify(
                    this.checked
                        ? 'Les catégories seront ouvertes par défaut.'
                        : 'Les catégories resteront repliées par défaut.',
                    'info'
                );
            });
        }

        // 3. Nettoyage : réinitialiser les filtres mémorisés
        const resetFiltersBtn = container.querySelector('#btn-reset-filters');
        if (resetFiltersBtn) {
            resetFiltersBtn.addEventListener('click', function () {
                try {
                    localStorage.removeItem('cardFilters');
                } catch (_) {}
                notify('Filtres de recherche réinitialisés.', 'success');
            });
        }

        // 4. Nettoyage : réafficher les notifications de sorties masquées
        const resetReleasesBtn = container.querySelector('#btn-reset-releases');
        if (resetReleasesBtn) {
            resetReleasesBtn.addEventListener('click', function () {
                try {
                    localStorage.removeItem('dismissedReleases');
                } catch (_) {}
                notify('Les notifications de sorties seront de nouveau visibles.', 'success');
            });
        }

        // 5. Ré-attache les boutons "Afficher le mot de passe"
        container.querySelectorAll('.password-toggle').forEach((btn) => {
            if (btn.dataset.bound === '1') return;
            btn.dataset.bound = '1';
            btn.innerHTML = SVG_EYE;
            btn.addEventListener('click', function () {
                const wrapper = this.closest('.password-wrapper');
                const input = wrapper ? wrapper.querySelector('input') : null;
                if (!input) return;
                if (input.type === 'password') {
                    input.type = 'text';
                    this.innerHTML = SVG_EYE_SLASH;
                } else {
                    input.type = 'password';
                    this.innerHTML = SVG_EYE;
                }
            });
        });

        // 6. Vide le cache du profil lors de la soumission d'un formulaire
        container.querySelectorAll('form').forEach((form) => {
            form.addEventListener('submit', clearProfileCache);
        });

        // 7. Liens internes vers un autre onglet du profil
        container.querySelectorAll('a[href*="?tab="]').forEach((link) => {
            link.addEventListener('click', function (e) {
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                e.preventDefault();
                switchProfileTab(this.href, true);
            });
        });
    }

    async function fetchTabHtml(url) {
        const key = normalizeTabUrl(url);
        const cached = getCachedTab(key);
        if (cached !== null) {
            return cached;
        }
        if (pendingFetches.has(key)) {
            return pendingFetches.get(key);
        }

        const promise = fetch(key, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
            .then((res) => {
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                return res.text();
            })
            .then((html) => {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const content = doc.querySelector('.profile-content');
                if (!content) throw new Error('Contenu profil introuvable');
                const inner = content.innerHTML;
                setCachedTab(key, inner);
                return inner;
            })
            .finally(() => {
                pendingFetches.delete(key);
            });

        pendingFetches.set(key, promise);
        return promise;
    }

    function updateSidebarActive(targetUrl) {
        const targetKey = normalizeTabUrl(targetUrl);
        document.querySelectorAll('.profile-sidebar .profile-nav-item').forEach((item) => {
            const itemKey = normalizeTabUrl(item.href);
            item.classList.toggle('active', itemKey === targetKey);
        });
    }

    let activeNavToken = 0;

    async function switchProfileTab(url, pushHistory = true) {
        const contentEl = document.querySelector('.profile-content');
        if (!contentEl) {
            window.location.href = url;
            return;
        }

        const key = normalizeTabUrl(url);
        const token = ++activeNavToken;

        updateSidebarActive(key);
        if (pushHistory && normalizeTabUrl(window.location.href) !== key) {
            window.history.pushState({ profileTabUrl: key }, '', key);
        }

        try {
            const html = await fetchTabHtml(key);
            if (token !== activeNavToken) return;

            contentEl.innerHTML = html;
            bindProfileContentEvents(contentEl);
        } catch (_) {
            if (token === activeNavToken) {
                window.location.href = url;
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const { palette, mode } = getSavedThemeConfig();
        applyTheme(palette, mode, false);
        enhanceReturnToCardsLinks();

        document.addEventListener('click', (e) => {
            const link = e.target.closest('a[href]');
            if (!link) return;
            if (
                e.defaultPrevented ||
                e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0 ||
                link.target === '_blank' ||
                link.hasAttribute('download') ||
                link.classList.contains('nav-tab') ||
                link.classList.contains('profile-nav-item')
            ) {
                return;
            }
            const href = link.getAttribute('href') || '';
            if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('javascript:')) {
                return;
            }
            try {
                const url = new URL(link.href, window.location.origin);
                if (url.origin === window.location.origin) {
                    link.classList.add('is-navigating');
                    startTopProgressBar();
                }
            } catch (_) {}
        });

        let openByDefault = false;
        try {
            openByDefault = localStorage.getItem('defaultOpenDivisions') === 'true';
        } catch (_) {}

        if (openByDefault) {
            const searchInput = document.getElementById('liveSearch');
            const statusFilter = document.getElementById('statusFilter');
            const categoryFilter = document.getElementById('categoryFilter');
            const hasActiveFilter = Boolean(
                (searchInput && searchInput.value.trim()) ||
                (statusFilter && statusFilter.value) ||
                (categoryFilter && categoryFilter.value)
            );
            if (!hasActiveFilter) {
                document.querySelectorAll('details.division-section').forEach((detail) => {
                    if (!detail.hidden) {
                        detail.open = true;
                    }
                });
            }
        }

        const profileContent = document.querySelector('.profile-content');
        const navItems = document.querySelectorAll('.profile-sidebar .profile-nav-item');

        if (profileContent && navItems.length > 0) {
            const currentKey = normalizeTabUrl(window.location.href);
            setCachedTab(currentKey, profileContent.innerHTML);

            profileContent.querySelectorAll('.password-toggle').forEach((btn) => {
                btn.dataset.bound = '1';
            });

            bindProfileContentEvents(profileContent);

            navItems.forEach((link) => {
                link.addEventListener('mouseenter', () => {
                    fetchTabHtml(link.href).catch(() => {});
                });
                link.addEventListener('focus', () => {
                    fetchTabHtml(link.href).catch(() => {});
                });
                link.addEventListener('click', (e) => {
                    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                    e.preventDefault();
                    switchProfileTab(link.href, true);
                });
            });

            const prefetchQueue = Array.from(navItems)
                .map((link) => normalizeTabUrl(link.href))
                .filter((key) => getCachedTab(key) === null);

            const prefetchNext = async () => {
                while (prefetchQueue.length > 0) {
                    const nextKey = prefetchQueue.shift();
                    if (!nextKey || getCachedTab(nextKey) !== null) continue;
                    try {
                        await fetchTabHtml(nextKey);
                    } catch (_) {}
                    await new Promise((r) => setTimeout(r, 120));
                }
            };

            if ('requestIdleCallback' in window) {
                window.requestIdleCallback(() => prefetchNext(), { timeout: 1200 });
            } else {
                setTimeout(prefetchNext, 300);
            }

            window.addEventListener('popstate', () => {
                if (document.querySelector('.profile-content')) {
                    switchProfileTab(window.location.href, false);
                }
            });
        }
    });
})();