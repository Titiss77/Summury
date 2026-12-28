(function () {
    'use strict';

    const FAVORITES_KEY = 'summury_favorite_cards_v1';
    const RECENT_KEY = 'summury_recent_cards_v1';
    const MAX_RECENT = 8;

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

    function getFavorites() {
        const value = readStorage(FAVORITES_KEY, []);
        return Array.isArray(value) ? value.map(String) : [];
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
        card.dataset.summuryEnhanced = '1';
        const row = card.querySelector('.card-status-row');
        if (!row) return;

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'card-favorite-toggle';
        button.dataset.favoriteToggle = '';
        button.dataset.cardId = String(card.dataset.id || '');
        button.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();
            const id = String(card.dataset.id || '');
            if (!id) return;
            const favorites = new Set(getFavorites());
            const next = !favorites.has(id);
            if (next) favorites.add(id); else favorites.delete(id);
            writeStorage(FAVORITES_KEY, Array.from(favorites));
            updateFavoriteButton(button, next);
            card.classList.toggle('is-not-favorite', Boolean(window.__summuryFavoritesOnly && !next));
            updateCounts();
        });
        row.appendChild(button);
        updateFavoriteButton(button, getFavorites().includes(String(card.dataset.id || '')));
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
        if (!division || division.dataset.subcategoryFiltersReady === '1') return;
        const wrappers = Array.from(division.querySelectorAll(':scope > .subcategory-wrapper'));
        if (wrappers.length < 2) return;

        const nav = document.createElement('div');
        nav.className = 'subcategory-filter-nav';
        nav.setAttribute('aria-label', 'Filtrer les sous-catégories');
        let active = 'all';

        function addFilter(label, key, count) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'subcategory-filter-chip';
            button.textContent = label;
            const badge = document.createElement('span');
            badge.className = 'subcategory-filter-count';
            badge.textContent = String(count);
            button.appendChild(badge);
            button.setAttribute('aria-pressed', key === active ? 'true' : 'false');
            button.addEventListener('click', () => {
                active = key;
                wrappers.forEach((wrapper, index) => {
                    wrapper.hidden = key !== 'all' && String(index) !== key;
                });
                nav.querySelectorAll('button').forEach(item => {
                    item.setAttribute('aria-pressed', item.dataset.filterKey === active ? 'true' : 'false');
                });
            });
            button.dataset.filterKey = key;
            nav.appendChild(button);
        }

        addFilter('Toutes', 'all', wrappers.reduce((sum, wrapper) => sum + wrapper.querySelectorAll('.searchable-card').length, 0));
        wrappers.forEach((wrapper, index) => {
            const title = wrapper.querySelector('.subcategory-title');
            const label = title?.textContent?.trim() || 'Autres cartes';
            addFilter(label, String(index), wrapper.querySelectorAll('.searchable-card').length);
        });

        division.insertBefore(nav, division.firstChild);
        division.dataset.subcategoryFiltersReady = '1';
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

        const favoritesButton = document.createElement('button');
        favoritesButton.type = 'button';
        favoritesButton.className = 'card-tools-button';
        favoritesButton.textContent = '☆ Favoris';
        favoritesButton.setAttribute('aria-pressed', 'false');
        favoritesButton.addEventListener('click', () => {
            const active = window.__summuryFavoritesOnly = !window.__summuryFavoritesOnly;
            favoritesButton.setAttribute('aria-pressed', active ? 'true' : 'false');
            favoritesButton.textContent = active ? '★ Tous les favoris' : '☆ Favoris';
            document.querySelectorAll('.searchable-card').forEach(card => {
                card.classList.toggle('is-not-favorite', active && !getFavorites().includes(String(card.dataset.id || '')));
            });
        });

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

        actions.append(favoritesButton, recentToggle);
        toolbar.append(actions, recentPanel);
        headers.parentNode.insertBefore(toolbar, headers);
    }

    function enhance(root = document) {
        const main = root.matches?.('main.container') ? root : root.querySelector?.('main.container') || document.querySelector('main.container');
        if (!main) return;

        main.querySelectorAll('.searchable-card').forEach(enhanceCard);
        main.querySelectorAll('.division-body').forEach(enhanceDivision);
        updateCounts(main);
        enhanceToolbar(main);

        if (window.__summuryFavoritesOnly) {
            main.querySelectorAll('.searchable-card').forEach(card => {
                card.classList.toggle('is-not-favorite', !getFavorites().includes(String(card.dataset.id || '')));
            });
        }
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

    document.addEventListener('keydown', event => {
        if (!(event.ctrlKey || event.metaKey) || event.key.toLowerCase() !== 'k') return;
        const trigger = document.getElementById('header-search-trigger');
        if (trigger) {
            event.preventDefault();
            trigger.click();
        }
    });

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
