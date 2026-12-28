// ==========================================
// 1. SYSTEME DE NOTIFICATIONS (TOASTS)
// ==========================================


// Informer l'utilisateur lorsqu'il clique sur une carte dont le lien est mort.
document.addEventListener('click', (event) => {
    const deadCard = event.target.closest('.card-link-block--dead');
    if (!deadCard) return;

    event.preventDefault();
    window.showToast('Le site à été signalé comme mort', 'danger');
});

window.showToast = function (message, type = 'success', options = {}) {
    const container = document.getElementById('toast-container');
    if (!container) return null;

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}${options.action ? ' toast-with-action' : ''}`;
    const text = document.createElement('span');
    text.textContent = message;
    toast.appendChild(text);

    let timeoutId;
    if (options.action) {
        const action = document.createElement('button');
        action.type = 'button';
        action.className = 'toast-action';
        action.textContent = options.action.label || 'Annuler';
        action.addEventListener('click', async () => {
            action.disabled = true;
            clearTimeout(timeoutId);
            try {
                await options.action.onClick();
            } catch (error) {
                window.showToast(error.message || 'Impossible d’annuler cette action.', 'danger');
            } finally {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 400);
            }
        });
        toast.appendChild(action);
    }

    container.appendChild(toast);
    setTimeout(() => toast.classList.add('show'), 50);

    timeoutId = setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 400);
    }, options.duration || 4000);
    return toast;
};

// ==========================================
// 2. FONCTIONS GLOBALES
// ==========================================
window.toggleNewSubCategory = function () {
    const select = document.getElementById('sous_categorie_select');
    const input = document.getElementById('sous_categorie_new');
    if (!select || !input) return;

    if (select.value === '__NEW__') {
        input.style.display = 'block';
        input.setAttribute('required', 'required');
        input.focus();
    } else {
        input.style.display = 'none';
        input.removeAttribute('required');
        input.value = '';
    }
};

window.copierLien = function (lien) {
    const notifierSucces = () => {
        if (typeof showToast === 'function') showToast('Lien copié dans le presse-papiers !', 'success');
        else alert('Lien copié !');
    };
    const notifierErreur = () => {
        if (typeof showToast === 'function') showToast('Erreur lors de la copie du lien.', 'danger');
        else alert('Erreur lors de la copie.');
    };

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(lien).then(notifierSucces).catch(notifierErreur);
    } else {
        const textArea = document.createElement('textarea');
        textArea.value = lien;
        textArea.style.cssText = 'position:fixed;top:0;left:0;opacity:0;';
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        try {
            if (document.execCommand('copy')) notifierSucces();
            else notifierErreur();
        } catch (_) {
            notifierErreur();
        }
        document.body.removeChild(textArea);
    }
};

window.retourAuxCartes = function (event, fallbackUrl) {
    if (event) event.preventDefault();

    const isProfileTabNavigation = Boolean(window.history.state && window.history.state.profileTabUrl);

    if (!isProfileTabNavigation && document.referrer && document.referrer.includes(window.location.host)) {
        const refUrl = new URL(document.referrer);
        let path = refUrl.pathname;

        const base = new URL(window.siteConfig.baseUrl).pathname;
        if (path.startsWith(base)) {
            path = '/' + path.substring(base.length);
        }
        path = path.replace(/\/\/+/g, '/');

        if (path === '/' || /^\/[pc]\/\d+$/.test(path)) {
            window.history.back();
            return false;
        }
    }

    const lastCards = sessionStorage.getItem('last_cards_url');
    window.location.href = lastCards || fallbackUrl;
    return false;
};

// ==========================================
// 3. MODULE PARTAGÉ POUR LES CARTES (CardApp)
// ==========================================
window.CardApp = (function () {
    'use strict';

    const FILTER_KEY = 'cardFilters';
    let searchModalBound = false;
    let commandCardsPromise = null;
    let commandRenderToken = 0;
    const accordionState = Object.create(null);

    try {
        sessionStorage.removeItem('openAccordionIds_v1');
    } catch (_) {}

    function getBaseUrl() {
        const base = (window.siteConfig && window.siteConfig.baseUrl) ? window.siteConfig.baseUrl : '/';
        return base.endsWith('/') ? base : base + '/';
    }

    function syncCsrfToken(token) {
        if (!token) return;
        if (window.siteConfig) {
            window.siteConfig.csrfToken = token;
        }
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) {
            meta.setAttribute('content', token);
        }
    }

    async function refreshCsrfToken() {
        let response;
        try {
            response = await fetch(`${getBaseUrl()}csrf-token`, {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store',
            });
        } catch (_) {
            throw new Error('Connexion impossible. Vérifiez votre réseau puis réessayez.');
        }

        const contentType = response.headers.get('content-type') || '';
        if (!contentType.includes('application/json')) {
            throw new Error('Votre session a probablement expiré. Rechargez la page et reconnectez-vous.');
        }

        const data = await response.json();
        if (!response.ok || !data.success || !data.csrf_token) {
            throw new Error(data.error || 'Impossible de renouveler la protection de la session.');
        }

        syncCsrfToken(data.csrf_token);
        return data.csrf_token;
    }

    function invalidateNavigationCaches() {
        if (window.CardApp && typeof window.CardApp.clearAllNavCaches === 'function') {
            window.CardApp.clearAllNavCaches();
        } else if (window.CardApp && typeof window.CardApp.invalidateCurrentNavCache === 'function') {
            window.CardApp.invalidateCurrentNavCache();
        }
        commandCardsPromise = null;
    }

    function statusClass(status) {
        return ({
            'En cours': 'status-in-progress',
            'À voir': 'status-to-watch',
            'En pause': 'status-paused',
            'Terminé': 'status-finished',
        })[status] || 'status-neutral';
    }

    function updateCardStatus(card, status) {
        if (!card) return;
        card.dataset.status = status;
        card.querySelectorAll('.card-status-chip').forEach((chip) => {
            chip.className = `card-status-chip ${statusClass(status)}`;
            const label = chip.querySelector('.card-status-label');
            if (label) label.textContent = status;
            if (chip.tagName === 'BUTTON' && !['En cours', 'En pause', 'À voir'].includes(status)) {
                const staticChip = document.createElement('span');
                staticChip.className = chip.className;
                staticChip.innerHTML = chip.innerHTML;
                chip.replaceWith(staticChip);
            }
        });
        const statusText = document.getElementById(`status-text-${card.dataset.id}`);
        if (statusText) statusText.textContent = status;
    }

    function updateEpisodeProgress(card, episode, total, status = card?.dataset.status) {
        if (!card) return;
        card.dataset.episode = episode || '';
        card.dataset.totalEpisodes = total || '';
        let progress = card.querySelector('.card-progress');
        if (!episode || !total || Number(total) <= 0) {
            progress?.remove();
            return;
        }
        if (!progress) {
            progress = document.createElement('div');
            progress.className = 'card-progress';
            progress.setAttribute('role', 'progressbar');
            progress.setAttribute('aria-label', 'Progression des épisodes');
            progress.setAttribute('aria-valuemin', '0');
            progress.setAttribute('aria-valuemax', '100');
            progress.innerHTML = '<span class="card-progress-track"><span class="card-progress-fill"></span></span><span class="card-progress-label" aria-hidden="true"></span>';
            card.appendChild(progress);
        }
        const watched = status === 'Terminé' ? Number(total) : Math.max(0, Number(episode) - 1);
        const percent = Math.min(100, Math.max(0, (watched / Number(total)) * 100));
        progress.setAttribute('aria-valuenow', String(Math.round(percent)));
        progress.querySelector('.card-progress-fill').style.width = `${percent}%`;
        const label = progress.querySelector('.card-progress-label');
        label.textContent = `${Math.round(percent)}%`;
        label.style.left = `${percent}%`;
        label.classList.toggle('is-at-start', percent <= 4);
        label.classList.toggle('is-at-end', percent >= 96);
    }

    function applyEpisodeResponse(itemId, data) {
        document.querySelectorAll(`.card[data-id="${itemId}"]`).forEach((card) => {
            const epSpan = document.getElementById(`ep-count-${itemId}`);
            const totalSpan = document.getElementById(`ep-total-${itemId}`);
            const seasonSpan = document.getElementById(`s-count-${itemId}`);
            if (epSpan) epSpan.textContent = data.new_episode;
            if (seasonSpan && data.new_saison) {
                seasonSpan.textContent = data.new_saison;
                card.dataset.season = data.new_saison;
            }
            if (totalSpan && 'new_total_episodes' in data) {
                totalSpan.textContent = data.new_total_episodes ? ` / ${data.new_total_episodes}` : '';
            }
            const newTotal = 'new_total_episodes' in data ? data.new_total_episodes : card.dataset.totalEpisodes;
            const newStatus = data.status || card.dataset.status;
            updateEpisodeProgress(card, data.new_episode, newTotal, newStatus);
            if (data.status) {
                updateCardStatus(card, data.status);
                if (data.status === 'Terminé') {
                    card.classList.add('status-completed');
                    card.classList.remove('needs-dispo-check');
                    const liveStatus = document.getElementById(`live-status-${itemId}`);
                    if (liveStatus) liveStatus.style.display = 'none';
                }
            }
            if (data.new_link) {
                card.dataset.url = data.new_link;
                const link = card.querySelector('.card-link-block');
                if (link) link.href = data.new_link;
            }
        });
        document.querySelectorAll(`.command-result[data-id="${itemId}"]`).forEach((row) => {
            row.dataset.episode = data.new_episode;
            if ('new_total_episodes' in data) row.dataset.totalEpisodes = data.new_total_episodes || '';
            if (data.new_saison) row.dataset.season = data.new_saison;
            const episodeBadge = row.querySelector('.command-result-episode');
            if (episodeBadge) episodeBadge.textContent = `Ép. ${data.new_episode}${row.dataset.totalEpisodes ? ` / ${row.dataset.totalEpisodes}` : ''}`;
            const seasonBadge = row.querySelector('.command-result-season');
            if (seasonBadge && data.new_saison) {
                seasonBadge.textContent = `S. ${data.new_saison}${row.dataset.totalSeasons ? ` / ${row.dataset.totalSeasons}` : ''}`;
            }
        });
    }

    function initReleaseBadges(container) {
        let dismissed = [];
        try {
            dismissed = JSON.parse(localStorage.getItem('dismissedReleases') || '[]');
        } catch (_) {}

        container.querySelectorAll('.release-badge').forEach((badge) => {
            if (badge.dataset.bound === '1') return;
            badge.dataset.bound = '1';

            const key = badge.getAttribute('data-key');
            if (!dismissed.includes(key)) {
                badge.style.display = 'inline-block';
                badge.classList.add('fade-in');
                badge.addEventListener('click', function () {
                    this.style.display = 'none';
                    dismissed.push(key);
                    try {
                        localStorage.setItem('dismissedReleases', JSON.stringify(dismissed));
                    } catch (_) {}
                });
            }
        });
    }

    function normalizeSearchValue(value) {
        return String(value || '').toLocaleLowerCase('fr').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    async function loadCommandCards() {
        if (!commandCardsPromise) {
            commandCardsPromise = (async () => {
                if (typeof window.CardApp.fetchAllCards === 'function') {
                    return window.CardApp.fetchAllCards();
                }
                return Array.from(document.querySelectorAll('main.container .searchable-card'));
            })().catch((error) => {
                commandCardsPromise = null;
                throw error;
            });
        }
        return commandCardsPromise;
    }

    function replaceFilterOptions(select, values, firstLabel) {
        if (!select) return;
        const selected = select.value;
        select.replaceChildren(new Option(firstLabel, ''));
        values.forEach((value) => select.add(new Option(value, value)));
        select.value = values.includes(selected) ? selected : '';
    }

    function createCommandResult(card) {
        const id = card.dataset.id || '';
        const title = card.querySelector('.card-title')?.textContent.trim() || '';
        const description = card.querySelector('.card-desc')?.textContent.trim() || '';
        const target = card.querySelector('.card-link-block')?.href || card.dataset.url || '#';
        const imageSource = card.querySelector('.image-view')?.src || '';
        const row = document.createElement('div');
        row.className = 'command-result';
        row.dataset.id = id;
        row.dataset.title = title;
        row.dataset.description = description;
        row.dataset.status = card.dataset.status || '';
        row.dataset.category = card.dataset.category || '';
        row.dataset.season = card.dataset.season || '';
        row.dataset.totalSeasons = card.dataset.totalSeasons || '';
        row.dataset.episode = card.dataset.episode || '';
        row.dataset.totalEpisodes = card.dataset.totalEpisodes || '';

        if (imageSource) {
            const image = document.createElement('img');
            image.className = 'command-result-image';
            image.src = imageSource;
            image.alt = '';
            image.loading = 'lazy';
            row.appendChild(image);
        } else {
            const placeholder = document.createElement('span');
            placeholder.className = 'command-result-image-placeholder';
            placeholder.setAttribute('aria-hidden', 'true');
            row.appendChild(placeholder);
        }

        const copy = document.createElement('div');
        copy.className = 'command-result-copy';
        const titleLink = document.createElement('a');
        titleLink.className = 'command-result-title';
        titleLink.href = target;
        titleLink.target = '_blank';
        titleLink.rel = 'noopener noreferrer';
        titleLink.textContent = title;
        titleLink.title = description || title;
        copy.appendChild(titleLink);

        const meta = document.createElement('div');
        meta.className = 'command-result-meta';
        if (row.dataset.season) {
            const season = document.createElement('span');
            season.className = 'badge badge-season command-result-season';
            season.textContent = `S. ${row.dataset.season}${row.dataset.totalSeasons ? ` / ${row.dataset.totalSeasons}` : ''}`;
            meta.appendChild(season);
        }
        if (row.dataset.episode) {
            const episode = document.createElement('span');
            episode.className = 'badge badge-episode command-result-episode';
            episode.textContent = `Ép. ${row.dataset.episode}${row.dataset.totalEpisodes ? ` / ${row.dataset.totalEpisodes}` : ''}`;
            meta.appendChild(episode);
        }
        if (row.dataset.category) {
            const category = document.createElement('span');
            category.className = 'command-result-category';
            category.textContent = row.dataset.category;
            meta.appendChild(category);
        }
        copy.appendChild(meta);
        row.appendChild(copy);

        const actions = document.createElement('div');
        actions.className = 'command-result-actions';
        const openLink = document.createElement('a');
        openLink.className = 'command-result-link';
        openLink.href = target;
        openLink.target = '_blank';
        openLink.rel = 'noopener noreferrer';
        openLink.textContent = '↗';
        openLink.setAttribute('aria-label', `Ouvrir ${title}`);
        openLink.title = 'Ouvrir le lien';
        actions.appendChild(openLink);
        if (card.querySelector('.btn-increment-episode')) {
            const increment = document.createElement('button');
            increment.type = 'button';
            increment.className = 'command-result-increment';
            increment.dataset.id = id;
            increment.textContent = '+1';
            increment.title = 'Ajouter un épisode';
            increment.setAttribute('aria-label', `Ajouter un épisode à ${title}`);
            actions.appendChild(increment);
        }
        row.appendChild(actions);
        return row;
    }

    async function renderCommandResults() {
        const results = document.getElementById('command-results');
        const input = document.getElementById('liveSearch');
        const statusFilter = document.getElementById('statusFilter');
        const categoryFilter = document.getElementById('categoryFilter');
        if (!results || !input) return;

        const query = normalizeSearchValue(input.value.trim());
        const token = ++commandRenderToken;
        if (!query) {
            results.hidden = true;
            results.replaceChildren();
            return;
        }

        results.hidden = false;
        results.replaceChildren();
        const hint = document.createElement('p');
        hint.className = 'command-results-hint';
        hint.textContent = 'Recherche dans toutes les catégories…';
        results.appendChild(hint);

        try {
            const cards = await loadCommandCards();
            if (token !== commandRenderToken) return;
            const statuses = [...new Set(cards.map((card) => card.dataset.status).filter(Boolean))].sort((a, b) => a.localeCompare(b, 'fr'));
            const categories = [...new Set(cards.map((card) => card.dataset.category).filter(Boolean))].sort((a, b) => a.localeCompare(b, 'fr'));
            replaceFilterOptions(statusFilter, statuses, 'Tous les statuts');
            replaceFilterOptions(categoryFilter, categories, 'Toutes les catégories');

            const status = statusFilter?.value || '';
            const category = categoryFilter?.value || '';
            const matched = cards.filter((card) => {
                const title = normalizeSearchValue(card.querySelector('.card-title')?.textContent || '');
                const description = normalizeSearchValue(card.querySelector('.card-desc')?.textContent || '');
                const quickMatch = typeof window.__summuryQuickFilterMatches !== 'function' ||
                    window.__summuryQuickFilterMatches(card);
                return quickMatch &&
                    (title.includes(query) || description.includes(query)) &&
                    (!status || card.dataset.status === status) &&
                    (!category || card.dataset.category === category);
            });

            results.replaceChildren();
            const resultCount = document.getElementById('cardResultCount');
            if (resultCount) resultCount.textContent = `${matched.length} résultat${matched.length > 1 ? 's' : ''} dans toutes les catégories`;
            if (!matched.length) {
                hint.textContent = 'Aucune carte correspondante.';
                results.appendChild(hint);
                return;
            }
            matched.slice(0, 10).forEach((card) => results.appendChild(createCommandResult(card)));
            if (matched.length > 10) {
                const more = document.createElement('p');
                more.className = 'command-results-hint';
                more.textContent = `${matched.length - 10} autre(s) résultat(s) — affinez votre recherche.`;
                results.appendChild(more);
            }
        } catch (_) {
            if (token !== commandRenderToken) return;
            hint.textContent = 'La recherche globale est momentanément indisponible.';
            results.replaceChildren(hint);
        }
    }

    async function incrementCommandCard(button) {
        const itemId = button.dataset.id;
        if (!itemId || button.disabled) return;
        button.disabled = true;
        try {
            const csrfToken = await refreshCsrfToken();
            const response = await fetch(`${getBaseUrl()}e/${itemId}`, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    [window.siteConfig.csrfHeader]: csrfToken,
                },
                credentials: 'same-origin',
            });
            const data = await response.json();
            syncCsrfToken(data.csrf_token);
            if (!response.ok || !data.success) throw new Error(data.error || 'Échec de la mise à jour');
            applyEpisodeResponse(itemId, data);
            invalidateNavigationCaches();
            if (typeof window.applyCardFilters === 'function') window.applyCardFilters();
            renderCommandResults();
            window.showToast(data.status === 'Terminé' ? 'Série marquée comme terminée !' : 'Épisode ajouté avec succès !', 'success');
        } catch (error) {
            window.showToast(error.message || 'Erreur réseau lors de la mise à jour.', 'danger');
        } finally {
            button.disabled = false;
        }
    }

    function bindSearchModalOnce() {
        if (searchModalBound) return;
        const modal = document.getElementById('search-modal');
        const trigger = document.getElementById('header-search-trigger');
        const searchInput = document.getElementById('liveSearch');
        const clearInputBtn = document.getElementById('search-clear-input');
        const statusFilter = document.getElementById('statusFilter');
        const categoryFilter = document.getElementById('categoryFilter');
        const resetModalBtn = document.getElementById('btn-reset-search-modal');

        if (!modal || !trigger || !searchInput) return;
        searchModalBound = true;

        const openModal = () => {
            modal.hidden = false;
            document.body.style.overflow = 'hidden';
            renderCommandResults();
            setTimeout(() => {
                searchInput.focus();
                searchInput.select();
            }, 30);
        };

        const closeModal = () => {
            modal.hidden = true;
            document.body.style.overflow = '';
        };

        const resetAllFilters = () => {
            searchInput.value = '';
            if (statusFilter) statusFilter.value = '';
            if (categoryFilter) categoryFilter.value = '';
            if (typeof window.__summuryResetQuickFilters === 'function') {
                window.__summuryResetQuickFilters(false);
            }
            if (typeof window.applyCardFilters === 'function') {
                window.applyCardFilters();
            }
            renderCommandResults();
        };

        trigger.addEventListener('click', openModal);

        modal.querySelectorAll('[data-close-search-modal]').forEach((btn) => {
            btn.addEventListener('click', closeModal);
        });

        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });

        clearInputBtn?.addEventListener('click', () => {
            searchInput.value = '';
            searchInput.focus();
            if (typeof window.applyCardFilters === 'function') window.applyCardFilters();
            renderCommandResults();
        });

        resetModalBtn?.addEventListener('click', resetAllFilters);

        searchInput.addEventListener('input', () => {
            if (typeof window.applyCardFilters === 'function') window.applyCardFilters();
            renderCommandResults();
        });

        statusFilter?.addEventListener('change', () => {
            if (typeof window.applyCardFilters === 'function') window.applyCardFilters();
            renderCommandResults();
        });

        categoryFilter?.addEventListener('change', () => {
            if (typeof window.applyCardFilters === 'function') window.applyCardFilters();
            renderCommandResults();
        });

        document.getElementById('command-results')?.addEventListener('click', (event) => {
            const increment = event.target.closest('.command-result-increment');
            if (increment) {
                event.preventDefault();
                incrementCommandCard(increment);
                return;
            }
            if (event.target.closest('a')) closeModal();
        });

        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                if (modal.hidden) openModal();
                else closeModal();
                return;
            }
            if (e.key === 'Escape' && !modal.hidden) {
                closeModal();
            }
        });

        window.resetCardFilters = resetAllFilters;
    }

    function initSearchAndFilters(container) {
        bindSearchModalOnce();

        const searchInput = document.getElementById('liveSearch');
        if (!searchInput) return;

        const scope = container && container.querySelectorAll ? container : document;
        const initialCards = Array.from(scope.querySelectorAll('.searchable-card'));
        const statusFilter = document.getElementById('statusFilter');
        const categoryFilter = document.getElementById('categoryFilter');
        const resultCount = document.getElementById('cardResultCount');
        const clearInputBtn = document.getElementById('search-clear-input');
        const resetModalBtn = document.getElementById('btn-reset-search-modal');
        const searchDot = document.getElementById('header-search-dot');
        const searchTrigger = document.getElementById('header-search-trigger');
        const activeBar = scope.querySelector('#active-filters-bar') || document.getElementById('active-filters-bar');
        const activeSummary = scope.querySelector('#active-filters-summary') || document.getElementById('active-filters-summary');
        const clearActiveBtn = scope.querySelector('#btn-clear-active-filters') || document.getElementById('btn-clear-active-filters');

        if (clearActiveBtn && clearActiveBtn.dataset.bound !== '1') {
            clearActiveBtn.dataset.bound = '1';
            clearActiveBtn.addEventListener('click', () => {
                if (typeof window.resetCardFilters === 'function') window.resetCardFilters();
            });
        }

        // Reconstruction propre des options pour la catégorie courante
        if (categoryFilter) {
            categoryFilter.innerHTML = '<option value="">Toutes les catégories</option>';
            const categories = [...new Set(initialCards.map((c) => c.dataset.category).filter(Boolean))].sort((a, b) => a.localeCompare(b, 'fr'));
            categories.forEach((category) => {
                const option = document.createElement('option');
                option.value = category;
                option.textContent = category;
                categoryFilter.appendChild(option);
            });
        }

        if (statusFilter) {
            statusFilter.innerHTML = '<option value="">Tous les statuts</option>';
            const statuses = [...new Set(initialCards.map((c) => c.dataset.status).filter(Boolean))].sort((a, b) => a.localeCompare(b, 'fr'));
            statuses.forEach((value) => {
                const option = document.createElement('option');
                option.value = value;
                option.textContent = value;
                statusFilter.appendChild(option);
            });
        }

        try {
            const saved = JSON.parse(localStorage.getItem(FILTER_KEY) || '{}');
            searchInput.value = saved.query || '';
            if (statusFilter) statusFilter.value = saved.status || '';
            if (categoryFilter) categoryFilter.value = saved.category || '';

            if (categoryFilter && !Array.from(categoryFilter.options).some((o) => o.value === categoryFilter.value)) {
                categoryFilter.value = '';
            }
            if (statusFilter && !Array.from(statusFilter.options).some((o) => o.value === statusFilter.value)) {
                statusFilter.value = '';
            }
        } catch (_) {}

        const applyFilters = () => {
            const currentCards = Array.from(scope.querySelectorAll('.searchable-card'));
            const query = normalizeSearchValue(searchInput.value.trim());
            const status = statusFilter?.value || '';
            const category = categoryFilter?.value || '';
            let visible = 0;

            currentCards.forEach((card) => {
                const title = normalizeSearchValue(card.querySelector('.card-title, .search-target-title')?.textContent || '');
                const desc = normalizeSearchValue(card.querySelector('.card-desc, .search-target-desc')?.textContent || '');
                const quickMatch = typeof window.__summuryQuickFilterMatches !== 'function' ||
                    window.__summuryQuickFilterMatches(card);
                const match = quickMatch &&
                    (!query || title.includes(query) || desc.includes(query)) &&
                    (!status || card.dataset.status === status) &&
                    (!category || card.dataset.category === category);
                card.style.display = match ? '' : 'none';
                if (match) visible++;
            });

            // Les conteneurs suivent le résultat combiné de tous les filtres.
            scope.querySelectorAll('.subcategory-wrapper').forEach((wrapper) => {
                const hasVisible = Array.from(wrapper.querySelectorAll('.searchable-card'))
                    .some((card) => card.style.display !== 'none');
                wrapper.hidden = !hasVisible;
            });

            const quickState = window.__summuryQuickFilterState || {};
            const hasQuickSubcategory = Array.from(scope.querySelectorAll('.division-body'))
                .some((division) => {
                    const key = quickState.subcategories?.[String(division.dataset.divisionId || division.id || '')];
                    return Boolean(key && key !== 'all');
                });
            const hasQuickFilter = Boolean(quickState.favoritesOnly || hasQuickSubcategory);
            const hasFilter = Boolean(query || status || category || hasQuickFilter);

            scope.querySelectorAll('details.division-section, details.subcategory-details').forEach((detail) => {
                const hasVisible = Array.from(detail.querySelectorAll('.searchable-card')).some((c) => c.style.display !== 'none');
                detail.hidden = !hasVisible;
                if (hasFilter) {
                    detail.open = hasVisible;
                } else if (detail.id && Object.prototype.hasOwnProperty.call(accordionState, detail.id)) {
                    detail.open = Boolean(accordionState[detail.id]);
                }
            });
            updateAccordionButtons(scope);

            const countText = `${visible} carte${visible > 1 ? 's' : ''}`;
            if (resultCount) resultCount.textContent = countText;
            if (clearInputBtn) clearInputBtn.hidden = !searchInput.value;
            if (resetModalBtn) resetModalBtn.hidden = !hasFilter;
            if (searchDot) searchDot.hidden = !hasFilter;
            if (searchTrigger) searchTrigger.classList.toggle('has-active-filter', hasFilter);

            if (activeBar && activeSummary) {
                if (hasFilter) {
                    const parts = [];
                    if (searchInput.value.trim()) parts.push(`« ${searchInput.value.trim()} »`);
                    if (status) parts.push(`Statut : ${status}`);
                    if (category) parts.push(`Catégorie : ${category}`);
                    if (quickState.favoritesOnly) parts.push('Favoris uniquement');
                    if (hasQuickSubcategory) parts.push('Sous-catégorie filtrée');
                    parts.push(countText);
                    activeSummary.textContent = parts.join(' • ');
                    activeBar.hidden = false;
                } else {
                    activeBar.hidden = true;
                }
            }

            try {
                localStorage.setItem(FILTER_KEY, JSON.stringify({ query: searchInput.value, status, category }));
            } catch (_) {}
        };

        window.applyCardFilters = applyFilters;
        applyFilters();
        renderCommandResults();
    }

    function applyDispoResult(disponible, statusDiv, dateContainer, showBadge = false) {
        if (showBadge && statusDiv) {
            statusDiv.style.display = 'block';
            if (disponible) {
                statusDiv.style.color = 'var(--success)';
                statusDiv.textContent = '✔ Disponible';
            } else {
                statusDiv.style.color = 'var(--danger)';
                statusDiv.textContent = '✖ Indisponible';
            }
            return;
        }

        if (statusDiv) statusDiv.style.display = 'none';
        if (!disponible && dateContainer) {
            dateContainer.style.display = 'block';
            if (dateContainer.innerHTML.trim() === '') {
                dateContainer.innerHTML = '<p class="card-date" style="color: var(--danger);">Épisode non disponible.</p>';
            }
        }
    }

    async function checkCardDispo(itemId, targetUrl, showBadge = false) {
        const statusDiv = document.getElementById(`live-status-${itemId}`);
        const dateContainer = document.getElementById(`date-container-${itemId}`);
        const domains = Array.isArray(window.siteSupportedDomains) ? window.siteSupportedDomains : [];

        if (!targetUrl || !domains.some((domain) => targetUrl.includes(domain))) {
            if (statusDiv) statusDiv.style.display = 'none';
            return;
        }

        const cacheKey = `dispo_check_${itemId}_${targetUrl}`;
        if (!showBadge) {
            try {
                const cachedResult = sessionStorage.getItem(cacheKey);
                if (cachedResult) {
                    const cacheData = JSON.parse(cachedResult);
                    if ((Date.now() - cacheData.timestamp) / 60000 < 60) {
                        applyDispoResult(Boolean(cacheData.disponible), statusDiv, dateContainer, false);
                        return;
                    }
                }
            } catch (_) {}
        }

        if (statusDiv) {
            statusDiv.style.display = 'block';
            statusDiv.style.color = 'var(--info)';
            statusDiv.textContent = 'Vérification...';
        }

        try {
            const response = await fetch(`${getBaseUrl()}q?urlCible=${encodeURIComponent(targetUrl)}`, {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                if (statusDiv) statusDiv.style.display = 'none';
                return;
            }

            const data = await response.json();
            if (!data || !data.success) {
                if (statusDiv) statusDiv.style.display = 'none';
                return;
            }

            try {
                sessionStorage.setItem(cacheKey, JSON.stringify({
                    timestamp: Date.now(),
                    disponible: Boolean(data.disponible),
                }));
            } catch (_) {}

            applyDispoResult(Boolean(data.disponible), statusDiv, dateContainer, showBadge);
        } catch (_) {
            if (statusDiv) statusDiv.style.display = 'none';
        }
    }

    async function initLiveDispoChecks(container) {
        const cards = Array.from(container.querySelectorAll('.card.needs-dispo-check'));
        const batchSize = 5;

        for (let i = 0; i < cards.length; i += batchSize) {
            const batch = cards.slice(i, i + batchSize);
            await Promise.all(
                batch.map((card) => {
                    const itemId = card.dataset.id;
                    const url = card.dataset.url;
                    if (!itemId || !url) return Promise.resolve();
                    return checkCardDispo(itemId, url, false);
                })
            );
            if (i + batchSize < cards.length) {
                await new Promise((resolve) => setTimeout(resolve, 150));
            }
        }
    }

    function initIncrementButtons(container) {
        container.querySelectorAll('.btn-increment-episode').forEach((button) => {
            if (button.dataset.bound === '1') return;
            button.dataset.bound = '1';

            button.addEventListener('click', async (e) => {
                e.preventDefault();
                e.stopPropagation();

                if (button.disabled) return;
                button.disabled = true;

                const itemId = button.getAttribute('data-id');
                const card = document.getElementById(`card-${itemId}`);
                const previousEpisode = card?.dataset.episode || '';
                const previousTotal = card?.dataset.totalEpisodes || '';
                const previousStatus = card?.dataset.status || '';
                if (card && previousEpisode && previousTotal) {
                    const nextEpisode = Number(previousEpisode) + 1;
                    const isCompleting = nextEpisode > Number(previousTotal);
                    updateEpisodeProgress(
                        card,
                        Math.min(nextEpisode, Number(previousTotal)),
                        previousTotal,
                        isCompleting ? 'Terminé' : previousStatus
                    );
                }
                const epSpan = document.getElementById(`ep-count-${itemId}`);

                try {
                    const csrfToken = await refreshCsrfToken();
                    const response = await fetch(`${getBaseUrl()}e/${itemId}`, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            [window.siteConfig.csrfHeader]: csrfToken,
                        },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) throw new Error(`HTTP ${response.status}`);
                    const data = await response.json();
                    syncCsrfToken(data.csrf_token);

                    if (data.success) {
                        applyEpisodeResponse(itemId, data);
                        if (epSpan) {
                            epSpan.style.color = 'var(--success)';
                            epSpan.style.transform = 'scale(1.2)';
                            setTimeout(() => {
                                epSpan.style.color = '';
                                epSpan.style.transform = 'scale(1)';
                            }, 400);
                        }
                        if (card && data.new_link && data.status !== 'Terminé') {
                            checkCardDispo(itemId, data.new_link, true);
                        }

                        invalidateNavigationCaches();
                        renderCommandResults();
                        if (typeof window.applyCardFilters === 'function') window.applyCardFilters();

                        window.showToast(
                            data.status === 'Terminé' ? 'Série marquée comme terminée !' : 'Épisode ajouté avec succès !',
                            'success'
                        );
                    } else {
                        if (card && previousEpisode && previousTotal) updateEpisodeProgress(card, previousEpisode, previousTotal);
                        window.showToast(data.error || 'Erreur lors de la mise à jour.', 'danger');
                    }
                } catch (_) {
                    if (card && previousEpisode && previousTotal) updateEpisodeProgress(card, previousEpisode, previousTotal);
                    window.showToast('Erreur réseau lors de la mise à jour.', 'danger');
                } finally {
                    button.disabled = false;
                }
            });
        });
    }

    function initStatusToggles(container) {
        container.querySelectorAll('[data-status-toggle]').forEach((button) => {
            if (button.dataset.bound === '1') return;
            button.dataset.bound = '1';
            button.addEventListener('click', async (event) => {
                event.preventDefault();
                event.stopPropagation();
                if (button.disabled) return;
                const itemId = button.dataset.id;
                button.disabled = true;
                try {
                    const response = await fetch(`${getBaseUrl()}st/${itemId}`, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            [window.siteConfig.csrfHeader]: window.siteConfig.csrfToken,
                        },
                    });
                    const data = await response.json();
                    syncCsrfToken(data.csrf_token);
                    if (!response.ok || !data.success) throw new Error(data.error || 'Impossible de changer le statut.');

                    document.querySelectorAll(`.card[data-id="${itemId}"]`).forEach((card) => updateCardStatus(card, data.status));
                    if (commandCardsPromise) {
                        commandCardsPromise.then((cards) => cards.filter((card) => card.dataset.id === itemId)
                            .forEach((card) => { card.dataset.status = data.status; }));
                    }
                    invalidateNavigationCaches();
                    if (typeof window.applyCardFilters === 'function') window.applyCardFilters();
                    renderCommandResults();
                    window.showToast(`Statut : ${data.status}`, 'success');
                } catch (error) {
                    window.showToast(error.message || 'Erreur réseau lors du changement de statut.', 'danger');
                } finally {
                    button.disabled = false;
                }
            });
        });
    }

    function initAjaxCardDeletes(container) {
        container.querySelectorAll('form[data-ajax-delete-card]').forEach((form) => {
            if (form.dataset.bound === '1') return;
            form.dataset.bound = '1';
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                event.stopPropagation();
                const button = form.querySelector('button[type="submit"]');
                const card = form.closest('.card');
                const itemId = card?.dataset.id;
                if (!card || !itemId || button?.disabled) return;
                const parent = card.parentNode;
                const nextSibling = card.nextSibling;
                let removeTimer = null;
                if (button) button.disabled = true;

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            [window.siteConfig.csrfHeader]: window.siteConfig.csrfToken,
                        },
                    });
                    const data = await response.json();
                    syncCsrfToken(data.csrf_token);
                    if (!response.ok || !data.success) throw new Error(data.error || 'La carte n’a pas pu être envoyée à la corbeille.');

                    card.style.maxHeight = `${card.offsetHeight}px`;
                    void card.offsetHeight;
                    card.classList.add('is-removing');
                    card.style.maxHeight = '0';
                    removeTimer = setTimeout(() => {
                        card.remove();
                        if (typeof window.applyCardFilters === 'function') window.applyCardFilters();
                    }, 220);
                    form.closest('.card-menu')?.removeAttribute('open');
                    invalidateNavigationCaches();
                    renderCommandResults();
                    window.showToast('Carte envoyée à la corbeille —', 'success', {
                        duration: 5000,
                        action: {
                            label: 'Annuler',
                            onClick: async () => {
                                const restoreResponse = await fetch(`${getBaseUrl()}rr/${itemId}`, {
                                    method: 'POST',
                                    headers: {
                                        'X-Requested-With': 'XMLHttpRequest',
                                        [window.siteConfig.csrfHeader]: window.siteConfig.csrfToken,
                                    },
                                });
                                const restoreData = await restoreResponse.json();
                                syncCsrfToken(restoreData.csrf_token);
                                if (!restoreResponse.ok || !restoreData.success) throw new Error(restoreData.error || 'La restauration a échoué.');

                                clearTimeout(removeTimer);
                                if (parent.isConnected) {
                                    parent.insertBefore(card, nextSibling?.parentNode === parent ? nextSibling : null);
                                    card.classList.remove('is-removing');
                                    card.style.maxHeight = '';
                                    card.classList.add('fade-in');
                                }
                                invalidateNavigationCaches();
                                renderCommandResults();
                                if (typeof window.applyCardFilters === 'function') window.applyCardFilters();
                                window.showToast('Carte restaurée.', 'success');
                            },
                        },
                    });
                } catch (error) {
                    if (button) button.disabled = false;
                    window.showToast(error.message || 'Erreur réseau lors de la suppression.', 'danger');
                }
            });
        });
    }

    function saveAccordionState(scope) {
        scope.querySelectorAll('details[id].division-section, details[id].subcategory-details').forEach((detail) => {
            accordionState[detail.id] = detail.open;
        });
    }

    function updateAccordionButtons(scope) {
        scope.querySelectorAll('[data-accordion-toggle]').forEach((button) => {
            const section = button.closest('.header-section');
            const details = Array.from(section?.querySelectorAll('details.division-section, details.subcategory-details') || []);
            const allOpen = details.length > 0 && details.every((detail) => detail.open);
            button.textContent = allOpen ? 'Tout replier' : 'Tout déplier';
            button.setAttribute('aria-expanded', allOpen ? 'true' : 'false');
        });
    }

    function initAccordions(container) {
        if (container.nodeType === 9) container = container.querySelector('main.container') || container.documentElement;
        const details = Array.from(container.querySelectorAll('details[id].division-section, details[id].subcategory-details'));

        let openByDefault = false;
        try {
            openByDefault = localStorage.getItem('defaultOpenDivisions') === 'true';
        } catch (_) {}

        details.forEach((detail) => {
            if (Object.prototype.hasOwnProperty.call(accordionState, detail.id)) {
                detail.open = Boolean(accordionState[detail.id]);
            } else {
                if (openByDefault) {
                    detail.open = true;
                }
                accordionState[detail.id] = detail.open;
            }
        });

        const url = new URL(window.location.href);
        const openDivision = url.searchParams.get('open');
        if (openDivision) {
            const division = container.querySelector(`#div-${CSS.escape(openDivision)}`);
            if (division) {
                division.open = true;
                accordionState[division.id] = true;
                const subOpen = url.searchParams.get('subopen');
                if (subOpen) {
                    division.querySelectorAll('details.subcategory-details').forEach((sub) => {
                        const label = sub.querySelector('.subcategory-title')?.textContent.trim() || '';
                        if (label === subOpen) {
                            sub.open = true;
                            accordionState[sub.id] = true;
                        }
                    });
                }
            }
        }

        if (container.dataset.accordionsBound !== '1') {
            container.dataset.accordionsBound = '1';
            container.addEventListener('click', (event) => {
                const summary = event.target.closest('details.division-section > summary, details.subcategory-details > summary');
                if (summary) setTimeout(() => {
                    saveAccordionState(container);
                    updateAccordionButtons(container);
                }, 0);

                const button = event.target.closest('[data-accordion-toggle]');
                if (button) {
                    event.preventDefault();
                    const section = button.closest('.header-section');
                    const sectionDetails = Array.from(section.querySelectorAll('details.division-section, details.subcategory-details'));
                    const shouldOpen = !sectionDetails.every((detail) => detail.open);
                    sectionDetails.forEach((detail) => { detail.open = shouldOpen; });
                    saveAccordionState(container);
                    updateAccordionButtons(container);
                }
            });
        }
        updateAccordionButtons(container);
    }

    function initCardMenus(container) {
        container.querySelectorAll('.card-menu').forEach((menu) => {
            if (menu.dataset.bound === '1') return;
            menu.dataset.bound = '1';
            menu.addEventListener('click', (event) => event.stopPropagation());
        });
        if (document.body.dataset.cardMenusBound === '1') return;
        document.body.dataset.cardMenusBound = '1';
        document.addEventListener('click', (event) => {
            document.querySelectorAll('.card-menu[open]').forEach((menu) => {
                if (!menu.contains(event.target)) menu.removeAttribute('open');
            });
        }, true);
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') document.querySelectorAll('.card-menu[open]').forEach((menu) => menu.removeAttribute('open'));
        });
    }

    function initReportButtons(container) {
        container.querySelectorAll('.btn-report-link-inline').forEach((btn) => {
            if (btn.dataset.bound === '1') return;
            btn.dataset.bound = '1';

            btn.addEventListener('click', async (e) => {
                e.preventDefault();
                e.stopPropagation();

                if (!window.confirm('Voulez-vous signaler un problème sur ce domaine ? Le signalement sera vérifié par l’administration avant d’affecter les cartes.\n\nNe signalez pas si seul l’épisode demandé n’est pas encore disponible.')) {
                    return;
                }
                if (btn.disabled) return;
                btn.disabled = true;
                btn.style.opacity = '0.3';
                btn.style.pointerEvents = 'none';

                const itemId = btn.getAttribute('data-id');
                try {
                    const response = await fetch(`${getBaseUrl()}report-link`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            [window.siteConfig.csrfHeader]: window.siteConfig.csrfToken,
                        },
                        body: JSON.stringify({ id: itemId }),
                    });

                    const data = await response.json();
                    syncCsrfToken(data.csrf_token);

                    if (data.success) {
                        window.showToast(data.message || 'Signalement enregistré.', 'success');

                        const reportHost = btn.closest('.card')?.dataset.reportHost;
                        document.querySelectorAll('.card[data-report-host]').forEach((card) => {
                            if (card.dataset.reportHost !== reportHost) return;
                            card.querySelectorAll('.btn-report-link-inline').forEach((reportButton) => {
                                const badge = document.createElement('span');
                                badge.className = 'dead-link-badge-inline fade-in';
                                badge.title = 'En attente de vérification par l’administration.';
                                badge.textContent = '⚠️ Signalé';
                                if (reportButton.style.marginLeft) badge.style.marginLeft = reportButton.style.marginLeft;
                                if (reportButton.style.marginRight) badge.style.marginRight = reportButton.style.marginRight;
                                reportButton.replaceWith(badge);
                            });
                        });

                        if (typeof window.CardApp.clearAllNavCaches === 'function') {
                            window.CardApp.clearAllNavCaches();
                        }
                    } else {
                        window.showToast(data.message || 'Impossible de signaler ce lien.', 'warning');
                        btn.disabled = false;
                        btn.style.opacity = '';
                        btn.style.pointerEvents = '';
                    }
                } catch (_) {
                    window.showToast('Erreur réseau lors du signalement.', 'danger');
                    btn.disabled = false;
                    btn.style.opacity = '';
                    btn.style.pointerEvents = '';
                }
            });
        });
    }

    function initSortable(container) {
        if (typeof Sortable === 'undefined') return;

        async function updateOrderBackend(newOrder) {
            try {
                const response = await fetch(window.siteConfig.updateOrderUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        [window.siteConfig.csrfHeader]: window.siteConfig.csrfToken,
                    },
                    body: JSON.stringify({ order: newOrder }),
                });

                const data = await response.json();
                if (!response.ok || !data.success) throw new Error(data.error || 'Sauvegarde impossible');

                syncCsrfToken(data.csrf_token);
                if (typeof window.CardApp.invalidateCurrentNavCache === 'function') {
                    window.CardApp.invalidateCurrentNavCache();
                }

                window.showToast('Ordre mis à jour !', 'success');
            } catch (_) {
                window.showToast("Erreur lors de la sauvegarde de l'ordre", 'danger');
            }
        }

        container.querySelectorAll('.sortable-grid').forEach((el) => {
            if (el.dataset.sortableBound === '1') return;
            el.dataset.sortableBound = '1';

            Sortable.create(el, {
                animation: 150,
                ghostClass: 'sortable-ghost',
                handle: '.drag-handle',
                delay: 200,
                delayOnTouchOnly: true,
                onEnd: (evt) => {
                    if (evt.oldIndex === evt.newIndex) return;
                    const divisionBody = el.closest('.sortable-division');
                    if (!divisionBody) return;
                    const newOrder = Array.from(divisionBody.querySelectorAll('.card'))
                        .map((item) => item.getAttribute('data-id'))
                        .filter(Boolean);
                    updateOrderBackend(newOrder);
                },
            });
        });

        container.querySelectorAll('.sortable-division').forEach((el) => {
            if (el.dataset.sortableBound === '1') return;
            el.dataset.sortableBound = '1';

            Sortable.create(el, {
                animation: 150,
                ghostClass: 'sortable-ghost',
                handle: '.drag-handle-sub',
                delay: 150,
                delayOnTouchOnly: true,
                onEnd: (evt) => {
                    if (evt.oldIndex === evt.newIndex) return;
                    const newOrder = Array.from(el.querySelectorAll('.card'))
                        .map((item) => item.getAttribute('data-id'))
                        .filter(Boolean);
                    updateOrderBackend(newOrder);
                },
            });
        });
    }

    function bindCategoryEvents(container) {
        initReleaseBadges(container);
        initAccordions(container);
        initSearchAndFilters(container);
        initIncrementButtons(container);
        initStatusToggles(container);
        initAjaxCardDeletes(container);
        initReportButtons(container);
        initCardMenus(container);
        initSortable(container);
        initLiveDispoChecks(container);
    }

    return {
        getBaseUrl,
        syncCsrfToken,
        bindCategoryEvents,
        invalidateCurrentNavCache: null,
        clearAllNavCaches: null,
        fetchAllCards: null,
        renderCommandResults,
    };
})();

// ==========================================
// 4. INITIALISATION DES ELEMENTS DU DOM
// ==========================================
document.addEventListener('DOMContentLoaded', function () {
    // --- Paramètres d'URL (Scroll vers ancre & nettoyage) ---
    const currentUrl = new URL(window.location.href);
    if (currentUrl.searchParams.has('open') || currentUrl.hash) {
        if (currentUrl.hash) {
            const target = document.querySelector(currentUrl.hash);
            if (target) {
                let parentDetails = target.closest('details');
                while (parentDetails) {
                    parentDetails.open = true;
                    parentDetails = parentDetails.parentElement.closest('details');
                }

                setTimeout(() => {
                    const headerOffset = 90;
                    const offsetPosition = target.getBoundingClientRect().top + window.pageYOffset - headerOffset;
                    window.scrollTo({ top: offsetPosition, behavior: 'smooth' });

                    if (target.classList.contains('card')) {
                        target.style.transition = 'box-shadow 0.4s ease, transform 0.4s ease';
                        target.style.boxShadow = '0 0 0 3px var(--primary)';
                        target.style.transform = 'translateY(-4px)';
                        setTimeout(() => {
                            target.style.boxShadow = '';
                            target.style.transform = '';
                        }, 2000);
                    }
                }, 150);
            }
        }

        setTimeout(() => {
            window.history.replaceState({}, document.title, currentUrl.pathname);
        }, 600);
    }

    // --- Compteur de caractères (Description) ---
    const textarea = document.getElementById('description');
    const charCount = document.getElementById('char-count');
    if (textarea && charCount) {
        const maxLengthAttr = textarea.getAttribute('maxlength');
        const maxLength = maxLengthAttr ? parseInt(maxLengthAttr, 10) : null;

        const updateCounter = () => {
            const currentLength = textarea.value.length;
            if (maxLength !== null && !Number.isNaN(maxLength)) {
                charCount.textContent = `${currentLength} / ${maxLength}`;
                charCount.style.color = currentLength >= maxLength ? 'var(--danger)' : 'var(--text-muted)';
            } else {
                charCount.textContent = `${currentLength} caractères`;
                charCount.style.color = 'var(--text-muted)';
            }
        };

        updateCounter();
        textarea.addEventListener('input', updateCounter);
    }

    // --- État de chargement sur soumission de formulaire ---
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', function () {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn && this.checkValidity()) {
                submitBtn.classList.add('loading');
            }
        });
    });

    // --- Toggle visibilité mot de passe ---
    const svgEye = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/><path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/></svg>';
    const svgEyeSlash = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7.028 7.028 0 0 0-2.79.588l.77.771A5.944 5.944 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.134 13.134 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755-.165.165-.337.328-.517.486l.708.709z"/><path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829l.822.822zm-2.943 1.299.822.822a3.5 3.5 0 0 1-4.474-4.474l.823.823a2.5 2.5 0 0 0 2.829 2.829z"/><path d="M3.35 5.47c-.18.16-.353.322-.518.487A13.134 13.134 0 0 0 1.172 8l.195.288c.335.48.83 1.12 1.465 1.755C4.121 11.332 5.881 12.5 8 12.5c.716 0 1.39-.133 2.02-.36l.77.772A7.029 7.029 0 0 1 8 13.5C3 13.5 0 8 0 8s.939-1.721 2.641-3.238l.708.709zm10.296 8.884-12-12 .708-.708 12 12-.708.708z"/></svg>';

    document.querySelectorAll('.password-toggle').forEach((btn) => {
        if (btn.dataset.bound === '1') return;
        btn.dataset.bound = '1';
        btn.innerHTML = svgEye;
        btn.addEventListener('click', function () {
            const input = this.closest('.password-wrapper')?.querySelector('input');
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                this.innerHTML = svgEyeSlash;
            } else {
                input.type = 'password';
                this.innerHTML = svgEye;
            }
        });
    });

    // --- Formulaire : visibilité des champs selon la division ---
    const divisionSelect = document.getElementById('id_division');
    const progressFields = document.getElementById('progress-fields');
    const publicCheckbox = document.getElementById('is_public');
    const publicPreview = document.getElementById('public-preview');
    const publicOption = document.getElementById('public-option');

    const updateFormHints = () => {
        const type = (divisionSelect?.selectedOptions[0]?.textContent || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLocaleLowerCase('fr');
        const isPersonalDivision = type.trim() === 'personnelles';
        if (publicOption) {
            publicOption.hidden = isPersonalDivision;
            publicOption.style.display = isPersonalDivision ? 'none' : 'flex';
        }
        if (isPersonalDivision && publicCheckbox) publicCheckbox.checked = false;
        if (progressFields) progressFields.hidden = !/(serie|tv|anime|animation|manga)/i.test(type);
        if (publicPreview && publicCheckbox) publicPreview.hidden = !publicCheckbox.checked;
    };

    divisionSelect?.addEventListener('change', updateFormHints);
    publicCheckbox?.addEventListener('change', () => {
        if (publicCheckbox.checked && !window.confirm('La carte sera proposée à la publication. Le titre, l\'image, la description et le lien pourront être visibles publiquement. Continuer ?')) {
            publicCheckbox.checked = false;
        }
        updateFormHints();
    });
    updateFormHints();

    // --- Aperçu en direct de l'image ---
    const imgInput = document.getElementById('img');
    const imgPreview = document.getElementById('img-preview');
    const imgPlaceholder = document.getElementById('img-placeholder');

    if (imgInput && imgPreview && imgPlaceholder) {
        const showImagePreview = () => {
            imgPreview.classList.remove('is-hidden');
            imgPlaceholder.classList.add('is-hidden');
        };

        const showImagePlaceholder = (message = 'Aperçu', isError = false) => {
            imgPreview.classList.add('is-hidden');
            imgPlaceholder.classList.remove('is-hidden');
            imgPlaceholder.textContent = message;
            imgPlaceholder.style.color = isError ? 'var(--danger)' : 'var(--text-muted)';
        };

        imgInput.addEventListener('input', function () {
            const url = this.value.trim();
            if (url) {
                // Réinitialiser l'état avant le chargement : la classe .is-hidden
                // utilise !important et ne peut pas être annulée par style.display.
                imgPreview.classList.remove('is-hidden');
                imgPlaceholder.classList.add('is-hidden');
                imgPreview.src = url;
            } else {
                imgPreview.removeAttribute('src');
                showImagePlaceholder();
            }
        });

        imgPreview.addEventListener('error', function () {
            showImagePlaceholder('Erreur', true);
        });

        imgPreview.addEventListener('load', function () {
            showImagePreview();
        });

        // Gérer également l'URL déjà présente à l'ouverture du formulaire.
        if (imgInput.value.trim()) {
            imgPreview.src = imgInput.value.trim();
        } else {
            showImagePlaceholder();
        }
    }

    window.toggleNewSubCategory();

    // --- Initialisation des cartes sur la page courante ---
    window.CardApp.bindCategoryEvents(document);
});
