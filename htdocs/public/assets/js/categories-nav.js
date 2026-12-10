(function () {
    'use strict';

    const CACHE_BASE_PREFIX = 'cat_cache_v2_';
    const AUTH_STATE_KEY = 'nav_auth_state_v1';
    const CACHE_TTL_MS = 2 * 60 * 1000; // 2 minutes
    const pendingFetches = new Map();
    let cacheGeneration = 0;

    function getAuthState() {
        return document.querySelector('.btn-logout') ? 'auth' : 'guest';
    }

    function getCachePrefix() {
        return `${CACHE_BASE_PREFIX}${getAuthState()}_`;
    }

    function clearAllNavCaches() {
        cacheGeneration += 1;
        pendingFetches.clear();
        try {
            for (let i = sessionStorage.length - 1; i >= 0; i--) {
                const k = sessionStorage.key(i);
                if (k && (k.startsWith(CACHE_BASE_PREFIX) || k.startsWith('cat_cache_v1_') || k.startsWith('prof_cache_v1_'))) {
                    sessionStorage.removeItem(k);
                }
            }
        } catch (_) {}
    }

    function syncAuthCacheState() {
        const currentState = getAuthState();
        try {
            const previousState = sessionStorage.getItem(AUTH_STATE_KEY);
            if (previousState !== currentState) {
                clearAllNavCaches();
                sessionStorage.setItem(AUTH_STATE_KEY, currentState);
            }
        } catch (_) {}
    }

    function normalizeCategoryUrl(rawUrl) {
        const parsed = new URL(rawUrl, window.location.origin);
        parsed.search = '';
        parsed.hash = '';
        return parsed.toString();
    }

    function getCachedHtml(key) {
        try {
            const raw = sessionStorage.getItem(getCachePrefix() + key);
            if (!raw) return null;
            const entry = JSON.parse(raw);
            if (Date.now() - entry.ts > CACHE_TTL_MS) {
                sessionStorage.removeItem(getCachePrefix() + key);
                return null;
            }
            return entry.html;
        } catch (_) {
            return null;
        }
    }

    function setCachedHtml(key, html) {
        try {
            sessionStorage.setItem(getCachePrefix() + key, JSON.stringify({ html, ts: Date.now() }));
        } catch (_) {
            clearAllNavCaches();
        }
    }

    function removeCachedHtml(key) {
        try {
            sessionStorage.removeItem(getCachePrefix() + key);
        } catch (_) {}
    }

    function updateNavActive(targetUrl) {
        const targetKey = normalizeCategoryUrl(targetUrl);
        document.querySelectorAll('nav.category-nav .nav-tab').forEach((tab) => {
            tab.classList.toggle('active', normalizeCategoryUrl(tab.href) === targetKey);
        });
    }

    async function fetchCategoryHtml(url, signal = null) {
        const key = normalizeCategoryUrl(url);
        const cached = getCachedHtml(key);
        if (cached !== null) {
            return cached;
        }
        if (!signal && pendingFetches.has(key)) {
            return pendingFetches.get(key);
        }

        const requestGeneration = cacheGeneration;
        const promise = fetch(key, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            ...(signal ? { signal } : {}),
        })
            .then((res) => {
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                return res.text();
            })
            .then((html) => {
                let inner = html;
                // Compatible à la fois avec un rendu partiel (AJAX) et une page complète
                if (/<html[\s>]/i.test(html)) {
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const main = doc.querySelector('main.container');
                    if (!main) throw new Error('Contenu introuvable');
                    inner = main.innerHTML;
                }
                if (requestGeneration === cacheGeneration) setCachedHtml(key, inner);
                return inner;
            })
            .finally(() => {
                if (pendingFetches.get(key) === promise) pendingFetches.delete(key);
            });

        if (!signal) pendingFetches.set(key, promise);
        return promise;
    }

    let activeNavToken = 0;
    let activeNavController = null;

    async function switchCategory(url, pushHistory = true) {
        const mainEl = document.querySelector('main.container');
        if (!mainEl) {
            window.location.href = url;
            return;
        }

        const key = normalizeCategoryUrl(url);
        const token = ++activeNavToken;
        activeNavController?.abort();
        const controller = new AbortController();
        activeNavController = controller;

        updateNavActive(key);
        if (pushHistory && normalizeCategoryUrl(window.location.href) !== key) {
            window.history.pushState({ categoryUrl: key }, '', key);
        }

        mainEl.setAttribute('aria-busy', 'true');
        mainEl.innerHTML = '<div class="empty-state" role="status">Chargement de la catégorie…</div>';

        const timeout = setTimeout(() => controller.abort(), 12000);

        try {
            const html = await fetchCategoryHtml(key, controller.signal);
            if (token !== activeNavToken) return;
            if (controller.signal.aborted) {
                window.location.href = url;
                return;
            }

            mainEl.innerHTML = html;
            try {
                sessionStorage.setItem('last_cards_url', key);
            } catch (_) {}

            if (window.CardApp && typeof window.CardApp.bindCategoryEvents === 'function') {
                window.CardApp.bindCategoryEvents(mainEl);
            }
        } catch (_) {
            if (token === activeNavToken) {
                window.location.href = url;
            }
        } finally {
            clearTimeout(timeout);
            if (token === activeNavToken) {
                mainEl.removeAttribute('aria-busy');
                activeNavController = null;
            }
        }
    }

    if (window.CardApp) {
        window.CardApp.invalidateCurrentNavCache = () => removeCachedHtml(normalizeCategoryUrl(window.location.href));
        window.CardApp.clearAllNavCaches = clearAllNavCaches;
        window.CardApp.fetchAllCards = async () => {
            const tabs = Array.from(document.querySelectorAll('nav.category-nav .nav-tab'));
            const loadedPages = await Promise.all(tabs.map((tab) => fetchCategoryHtml(tab.href).catch(() => null)));
            const htmlPages = loadedPages.filter((html) => html !== null);
            if (tabs.length > 0 && htmlPages.length === 0) throw new Error('Aucune catégorie n’a pu être chargée.');
            const cardsById = new Map();
            htmlPages.forEach((html) => {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                doc.querySelectorAll('.searchable-card[data-id]').forEach((card) => cardsById.set(card.dataset.id, card));
            });
            return Array.from(cardsById.values());
        };
    }

    document.addEventListener('DOMContentLoaded', function () {
        syncAuthCacheState();

        const logoutBtn = document.querySelector('.btn-logout');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', clearAllNavCaches);
        }

        const navTabs = document.querySelectorAll('nav.category-nav .nav-tab');
        const mainEl = document.querySelector('main.container');
        if (!navTabs.length || !mainEl) return;

        if (new URL(window.location.href).searchParams.has('open')) {
            clearAllNavCaches();
        }

        const currentKey = normalizeCategoryUrl(window.location.href);
        setCachedHtml(currentKey, mainEl.innerHTML);

        navTabs.forEach((tab) => {
            tab.addEventListener('mouseenter', () => {
                fetchCategoryHtml(tab.href).catch(() => {});
            });
            tab.addEventListener('focus', () => {
                fetchCategoryHtml(tab.href).catch(() => {});
            });
            tab.addEventListener('click', (e) => {
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                e.preventDefault();
                switchCategory(tab.href, true);
            });
        });

        const prefetchQueue = Array.from(navTabs)
            .map((tab) => normalizeCategoryUrl(tab.href))
            .filter((key) => getCachedHtml(key) === null);

        const prefetchNext = async () => {
            while (prefetchQueue.length > 0) {
                const nextKey = prefetchQueue.shift();
                if (!nextKey || getCachedHtml(nextKey) !== null) continue;
                try {
                    await fetchCategoryHtml(nextKey);
                } catch (_) {}
                await new Promise((r) => setTimeout(r, 150));
            }
        };

        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(() => prefetchNext(), { timeout: 1500 });
        } else {
            setTimeout(prefetchNext, 500);
        }

        window.addEventListener('popstate', () => {
            if (document.querySelector('nav.category-nav .nav-tab')) {
                switchCategory(window.location.href, false);
            }
        });
    });
})();
