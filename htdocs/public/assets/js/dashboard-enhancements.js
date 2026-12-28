(function () {
    'use strict';

    const isLoggedIn = Boolean(window.siteConfig?.isLoggedIn);
    const RECENT_KEY = 'summury_recent_cards_v1';
    const MAX_RECENT = 8;
    const quickFilterState = window.__summuryQuickFilterState || {
        favoritesOnly: false,
        subcategories: Object.create(null),
    };
    window.__summuryQuickFilterState = quickFilterState;
    let favoritesCache = new Set();
    let favoritesLoaded = !isLoggedIn;
    const pendingFavoriteIds = new Set();

    function readStorage(key, fallback) {
        try {
            const value = JSON.parse(localStorage.getItem(key) || 'null');
            return value === null ? fallback : value;
        } catch (_) {
            return fallback;
        }
    }

    function writeStorage(key, value) {
        try { localStorage.setItem(key, JSON.stringify(value)); } catch (_) {}
    }

    function refreshCsrfToken(payload) {
        if (!payload?.csrf_token) return;
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) meta.setAttribute('content', payload.csrf_token);
        if (window.siteConfig) window.siteConfig.csrfToken = payload.csrf_token;
    }

    function getCsrfHeaders() {
        const header = window.siteConfig?.csrfHeader || document.querySelector('meta[name="csrf-header"]')?.content;
        const token = document.querySelector('meta[name="csrf-token"]')?.content || window.siteConfig?.csrfToken;
        return header && token ? { [header]: token } : {};
    }

    function updateAllFavoriteButtons() {
        document.querySelectorAll('[data-favorite-toggle]').forEach(button => {
            const id = String(button.dataset.cardId || '');
            updateFavoriteButton(button, favoritesCache.has(id));
            button.disabled = !favoritesLoaded || pendingFavoriteIds.has(id);
        });
        document.querySelectorAll('[data-favorites-filter]').forEach(button => {
            button.disabled = !favoritesLoaded;
        });
    }

    async function loadFavorites() {
        if (!isLoggedIn || !window.siteConfig?.favoritesUrl) return;

        try {
            const response = await fetch(window.siteConfig.favoritesUrl, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            const payload = await response.json();
            refreshCsrfToken(payload);
            if (!response.ok || payload.success !== true || !Array.isArray(payload.favorites)) {
                throw new Error(payload.message || 'Impossible de charger les favoris.');
            }

            favoritesCache = new Set(payload.favorites.map(String));
            favoritesLoaded = true;
            updateAllFavoriteButtons();
            if (typeof window.applyCardFilters === 'function') window.applyCardFilters();
            if (typeof window.CardApp?.renderCommandResults === 'function') window.CardApp.renderCommandResults();
        } catch (error) {
            favoritesLoaded = false;
            updateAllFavoriteButtons();
            console.error('[Summury] Chargement des favoris impossible.', error);
        }
    }

    async function persistFavorite(button, itemId) {
        if (!favoritesLoaded || pendingFavoriteIds.has(itemId)) return;
        const next = !favoritesCache.has(itemId);
        pendingFavoriteIds.add(itemId);
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(window.siteConfig.favoriteToggleUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    ...getCsrfHeaders(),
                },
                body: JSON.stringify({ item_id: Number(itemId), favorite: next }),
            });
            const payload = await response.json();
            refreshCsrfToken(payload);
            if (!response.ok || payload.success !== true || String(payload.item_id) !== itemId) {
                throw new Error(payload.message || 'Impossible d’enregistrer ce favori.');
            }

            if (payload.favorite) favoritesCache.add(itemId);
            else favoritesCache.delete(itemId);
            document.querySelectorAll('[data-favorite-toggle]').forEach(toggle => {
                if (String(toggle.dataset.cardId || '') === itemId) {
                    updateFavoriteButton(toggle, favoritesCache.has(itemId));
                }
            });
            updateCounts();
            if (typeof window.applyCardFilters === 'function') window.applyCardFilters();
            if (typeof window.CardApp?.renderCommandResults === 'function') window.CardApp.renderCommandResults();
        } catch (error) {
            console.error('[Summury] Enregistrement du favori impossible.', error);
            button.title = 'Enregistrement impossible. Réessayez.';
        } finally {
            pendingFavoriteIds.delete(itemId);
            document.querySelectorAll('[data-favorite-toggle]').forEach(toggle => {
                if (String(toggle.dataset.cardId || '') === itemId) {
                    toggle.disabled = !favoritesLoaded;
                    toggle.removeAttribute('aria-busy');
                }
            });
        }
    }

    function getRecent() {
        const value = readStorage(RECENT_KEY, []);
        return Array.isArray(value) ? value : [];
    }

    function getCardTitle(card) {
        return card.querySelector('.card-title')?.textContent?.trim() || 'Carte sans titre';
    }

    function getCardUrl(card) {
        const link = card.querySelector('.card-link-block[href]');
        return link ? link.href : '';
    }

    function getSubcategoryFilterKey(wrapper) {
        const title = wrapper?.querySelector('.subcategory-title');
        if (!title) return 'autres-cartes';
        const cleanTitle = title.cloneNode(true);
        cleanTitle.querySelectorAll('.category-count').forEach(badge => badge.remove());
        return cleanTitle.textContent.trim()
            .toLocaleLowerCase('fr')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    function renderRecent(container) {
        const recent = getRecent().filter(item => item && item.url && item.title);
        container.replaceChildren();
        if (!recent.length) {
            const empty = document.createElement('span');
            empty.className = 'card-tools-empty';
            empty.textContent = 'Aucune consultation récente';
            container.appendChild(empty);
            return;
        }
        recent.forEach(item => {
            const link = document.createElement('a');
            link.href = item.url;
            link.textContent = item.title;
            link.title = 'Ouvrir ' + item.title;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            container.appendChild(link);
        });
    }

    function updateFavoriteButton(button, active) {
        button.classList.toggle('is-favorite', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
        button.setAttribute('aria-label', active ? 'Retirer des favoris' : 'Ajouter aux favoris');
        button.title = active ? 'Retirer des favoris' : 'Ajouter aux favoris';
        button.textContent = active ? '★' : '☆';
    }

    function enhanceCard(card) {
        if (!card || card.dataset.summuryEnhanced === '1') return;
        const row = card.querySelector('.card-status-row');
        if (!row) return;
        card.dataset.summuryEnhanced = '1';

        if (!isLoggedIn) return;

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'card-favorite-toggle';
        button.dataset.favoriteToggle = '';
        button.dataset.cardId = String(card.dataset.id || '');
        button.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();
            const id = String(card.dataset.id || '');
            if (!id || !/^\\d+$/.test(id)) return;
            persistFavorite(button, id);
        });
        row.appendChild(button);
        updateFavoriteButton(button, favoritesCache.has(String(card.dataset.id || '')));
        button.disabled = !favoritesLoaded;
    }

    function updateCounts(root = document) {
        root.querySelectorAll('.header-section').forEach(section => {
            const count = section.querySelectorAll('.searchable-card').length;
            const title = section.querySelector('.header-title');
            if (!title) return;
            let badge = title.querySelector('.category-count');
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'category-count';
                title.appendChild(badge);
            }
            if (badge.textContent !== String(count)) badge.textContent = String(count);
        });

        root.querySelectorAll('.division-section').forEach(section => {
            const summary = section.querySelector(':scope > summary');
            if (!summary) return;
            const count = section.querySelectorAll('.searchable-card').length;
            let badge = summary.querySelector('.category-count');
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'category-count';
                summary.appendChild(badge);
            }
            if (badge.textContent !== String(count)) badge.textContent = String(count);
        });

        root.querySelectorAll('.subcategory-wrapper').forEach(wrapper => {
            const title = wrapper.querySelector('.subcategory-title');
            if (!title) return;
            const count = wrapper.querySelectorAll('.searchable-card').length;
            let badge = title.querySelector('.category-count');
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'category-count';
                title.appendChild(badge);
            }
            if (badge.textContent !== String(count)) badge.textContent = String(count);
        });
    }

    function enhanceDivision(division) {
        if (!division) return;
        const wrappers = Array.from(division.querySelectorAll(':scope > .subcategory-wrapper'));
        const divisionId = String(division.dataset.divisionId || division.id || '');
        const usedKeys = new Set();

        wrappers.forEach(wrapper => {
            const baseKey = getSubcategoryFilterKey(wrapper) || 'autres-cartes';
            let key = baseKey;
            let suffix = 1;
            while (usedKeys.has(key)) key = baseKey + '::' + suffix++;
            usedKeys.add(key);
            wrapper.dataset.quickFilterKey = key;
        });

        const keys = wrappers.map(wrapper => wrapper.dataset.quickFilterKey);
        const signature = JSON.stringify(keys);
        const existingNav = division.querySelector(':scope > .subcategory-filter-nav');

        if (wrappers.length < 2) {
            existingNav?.remove();
            delete quickFilterState.subcategories[divisionId];
            delete division.dataset.subcategoryFilterSignature;
            return;
        }

        let active = quickFilterState.subcategories[divisionId] || 'all';
        if (active !== 'all' && !keys.includes(active)) {
            active = 'all';
            delete quickFilterState.subcategories[divisionId];
        }

        if (existingNav && division.dataset.subcategoryFilterSignature === signature) {
            existingNav.querySelectorAll('button').forEach(button => {
                button.setAttribute('aria-pressed', button.dataset.filterKey === active ? 'true' : 'false');
            });
            return;
        }

        const nav = document.createElement('div');
        nav.className = 'subcategory-filter-nav';
        nav.setAttribute('aria-label', 'Filtrer les sous-catégories');

        function addFilter(label, key, count) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'subcategory-filter-chip';
            button.dataset.filterKey = key;
            button.append(document.createTextNode(label));
            const badge = document.createElement('span');
            badge.className = 'subcategory-filter-count';
            badge.textContent = String(count);
            button.appendChild(badge);
            button.setAttribute('aria-pressed', key === active ? 'true' : 'false');
            button.addEventListener('click', () => {
                active = key;
                if (active === 'all') delete quickFilterState.subcategories[divisionId];
                else quickFilterState.subcategories[divisionId] = active;
                nav.querySelectorAll('button').forEach(item => {
                    item.setAttribute('aria-pressed', item.dataset.filterKey === active ? 'true' : 'false');
                });
                if (typeof window.applyCardFilters === 'function') window.applyCardFilters();
                if (typeof window.CardApp?.renderCommandResults === 'function') window.CardApp.renderCommandResults();
            });
            nav.appendChild(button);
        }

        addFilter('Toutes', 'all', wrappers.reduce((sum, wrapper) => sum + wrapper.querySelectorAll('.searchable-card').length, 0));
        wrappers.forEach(wrapper => {
            const title = wrapper.querySelector('.subcategory-title');
            const cleanTitle = title?.cloneNode(true);
            cleanTitle?.querySelectorAll('.category-count').forEach(badge => badge.remove());
            addFilter(cleanTitle?.textContent?.trim() || 'Autres cartes', wrapper.dataset.quickFilterKey, wrapper.querySelectorAll('.searchable-card').length);
        });

        if (existingNav) existingNav.replaceWith(nav);
        else division.insertBefore(nav, division.firstChild);
        division.dataset.subcategoryFilterSignature = signature;
        if (typeof window.applyCardFilters === 'function') window.applyCardFilters();
    }

    function enhanceToolbar(main) {
        if (main.querySelector('.summury-card-tools')) return;
        const headers = main.querySelector('.header-section');
        if (!headers) return;

        const toolbar = document.createElement('section');
        toolbar.className = 'summury-card-tools';
        toolbar.setAttribute('aria-label', 'Outils de navigation des cartes');

        const actions = document.createElement('div');
        actions.className = 'summury-card-tools-actions';

        let favoritesButton = null;
        if (isLoggedIn) {
            favoritesButton = document.createElement('button');
            favoritesButton.type = 'button';
            favoritesButton.className = 'card-tools-button';
            favoritesButton.dataset.favoritesFilter = '1';
            favoritesButton.setAttribute('aria-pressed', quickFilterState.favoritesOnly ? 'true' : 'false');
            favoritesButton.textContent = quickFilterState.favoritesOnly ? '★ Tous les favoris' : '☆ Favoris';
            favoritesButton.disabled = !favoritesLoaded;
            favoritesButton.addEventListener('click', () => {
                if (!favoritesLoaded) return;
                quickFilterState.favoritesOnly = !quickFilterState.favoritesOnly;
                favoritesButton.setAttribute('aria-pressed', quickFilterState.favoritesOnly ? 'true' : 'false');
                favoritesButton.textContent = quickFilterState.favoritesOnly ? '★ Tous les favoris' : '☆ Favoris';
                if (typeof window.applyCardFilters === 'function') window.applyCardFilters();
                if (typeof window.CardApp?.renderCommandResults === 'function') window.CardApp.renderCommandResults();
            });
        }

        const recentToggle = document.createElement('button');
        recentToggle.type = 'button';
        recentToggle.className = 'card-tools-button';
        recentToggle.textContent = 'Récemment consultés';
        recentToggle.setAttribute('aria-expanded', 'false');

        const recentPanel = document.createElement('div');
        recentPanel.className = 'recent-cards-panel';
        recentPanel.hidden = true;
        recentToggle.addEventListener('click', () => {
            const open = recentPanel.hidden;
            recentPanel.hidden = !open;
            recentToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) renderRecent(recentPanel);
        });

        if (favoritesButton) actions.appendChild(favoritesButton);
        actions.appendChild(recentToggle);
        toolbar.append(actions, recentPanel);
        headers.parentNode.insertBefore(toolbar, headers);
    }

    window.__summuryQuickFilterMatches = function (card) {
        if (quickFilterState.favoritesOnly &&
            !favoritesCache.has(String(card.dataset.id || ''))) {
            return false;
        }

        const division = card.closest('.division-body');
        const divisionId = String(division?.dataset.divisionId || division?.id || '');
        const activeSubcategory = quickFilterState.subcategories[divisionId];
        if (activeSubcategory && activeSubcategory !== 'all') {
            const wrapper = card.closest('.subcategory-wrapper');
            const key = wrapper?.dataset.quickFilterKey || getSubcategoryFilterKey(wrapper);
            if (key !== activeSubcategory) {
                return false;
            }
        }
        return true;
    };

    window.__summuryResetQuickFilters = function (apply = true) {
        quickFilterState.favoritesOnly = false;
        quickFilterState.subcategories = Object.create(null);

        document.querySelectorAll('[data-favorites-filter]').forEach(button => {
            button.setAttribute('aria-pressed', 'false');
            button.textContent = '☆ Favoris';
        });
        document.querySelectorAll('.subcategory-filter-nav').forEach(nav => {
            nav.querySelectorAll('button').forEach(button => {
                const active = button.dataset.filterKey === 'all';
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        });

        if (apply && typeof window.applyCardFilters === 'function') {
            window.applyCardFilters();
        }
    };

    function enhance(root = document) {
        const main = root.matches?.('main.container') ? root : root.querySelector?.('main.container') || document.querySelector('main.container');
        if (!main) return;

        main.querySelectorAll('.searchable-card').forEach(enhanceCard);
        main.querySelectorAll('.division-body').forEach(enhanceDivision);
        updateCounts(main);
        enhanceToolbar(main);
    }

    document.addEventListener('click', event => {
        const link = event.target.closest('.card-link-block[href]');
        if (!link || link.classList.contains('card-link-block--dead')) return;
        const card = link.closest('.searchable-card');
        if (!card || !card.dataset.id) return;
        const entry = { id: String(card.dataset.id), title: getCardTitle(card), url: link.href, visitedAt: Date.now() };
        const recent = getRecent().filter(item => item && String(item.id) !== entry.id);
        recent.unshift(entry);
        writeStorage(RECENT_KEY, recent.slice(0, MAX_RECENT));
    });

    loadFavorites();

    function observe() {
        const main = document.querySelector('main.container');
        if (!main || !window.MutationObserver) return;
        const observer = new MutationObserver(() => enhance(main));
        observer.observe(main, { childList: true, subtree: true });
        enhance(main);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', observe, { once: true });
    } else {
        observe();
    }
})();
