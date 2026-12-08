// ==========================================
// 1. SYSTEME DE NOTIFICATIONS (TOASTS)
// ==========================================
window.showToast = function (message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerText = message;

    container.appendChild(toast);
    setTimeout(() => toast.classList.add('show'), 50);

    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 400);
    }, 4000);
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
    const commandCardDocuments = new Map();
    let commandSearchToken = 0;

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

    function bindSearchModalOnce() {
        if (searchModalBound) return;
        const modal = document.getElementById('search-modal');
        const trigger = document.getElementById('header-search-trigger');
        const searchInput = document.getElementById('liveSearch');
        const clearInputBtn = document.getElementById('search-clear-input');
        const statusFilter = document.getElementById('statusFilter');
        const categoryFilter = document.getElementById('categoryFilter');
        const resetModalBtn = document.getElementById('btn-reset-search-modal');
        const commandResults = document.getElementById('command-search-results');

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
        });

        categoryFilter?.addEventListener('change', () => {
            if (typeof window.applyCardFilters === 'function') window.applyCardFilters();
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

        async function renderCommandResults() {
            if (!commandResults) return;
            const query = searchInput.value.trim().toLocaleLowerCase('fr');
            commandResults.replaceChildren();
            if (!query) return;
            const token = ++commandSearchToken;
            const sources = new Map(Array.from(document.querySelectorAll('.searchable-card')).map((card) => [card.dataset.id, card]));
            const tabs = Array.from(document.querySelectorAll('nav.category-nav .nav-tab')).map((tab) => tab.href);
            await Promise.all(tabs.map(async (url) => {
                if (!commandCardDocuments.has(url)) {
                    commandCardDocuments.set(url, fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                        .then((response) => response.text())
                        .then((html) => new DOMParser().parseFromString(html, 'text/html'))
                        .catch(() => null));
                }
                const doc = await commandCardDocuments.get(url);
                doc?.querySelectorAll('.searchable-card').forEach((card) => { if (!sources.has(card.dataset.id)) sources.set(card.dataset.id, card); });
            }));
            if (token !== commandSearchToken || !searchInput.value.trim()) return;
            const matches = Array.from(sources.values()).filter((card) => {
                const title = card.querySelector('.card-title')?.textContent.toLocaleLowerCase('fr') || '';
                const desc = card.querySelector('.card-desc')?.textContent.toLocaleLowerCase('fr') || '';
                return title.includes(query) || desc.includes(query);
            }).slice(0, 8);
            matches.forEach((card) => {
                const link = card.querySelector('.card-link-block');
                const row = document.createElement('div'); row.className = 'command-result';
                const img = card.querySelector('.card-image img');
                if (img) { const thumb = document.createElement('img'); thumb.src = img.src; thumb.alt = ''; row.append(thumb); }
                const title = document.createElement('a'); title.href = link?.href || '#'; title.target = '_blank'; title.className = 'command-result-title'; title.textContent = card.querySelector('.card-title')?.textContent.trim() || '';
                const meta = document.createElement('span'); meta.textContent = `${card.dataset.status || ''} · ${card.querySelector('.badge-season')?.textContent.trim() || ''} ${card.querySelector('.badge-episode')?.textContent.trim() || ''}`;
                const content = document.createElement('div'); content.className = 'command-result-content'; content.append(title, meta); row.append(content);
                const increment = card.querySelector('.btn-increment-episode');
                if (increment) { initIncrementButtons(card); const add = document.createElement('button'); add.type = 'button'; add.className = 'command-result-add'; add.textContent = '+1'; add.addEventListener('click', () => { increment.click(); setTimeout(() => { const badge = card.querySelector('.badge-episode'); if (badge) meta.textContent = `${card.dataset.status || ''} · ${card.querySelector('.badge-season')?.textContent.trim() || ''} ${badge.textContent.trim()}`; }, 250); }); row.append(add); }
                commandResults.append(row);
            });
        }
    }

    function initSearchAndFilters(container) {
        bindSearchModalOnce();

        const searchInput = document.getElementById('liveSearch');
        if (!searchInput) return;

        const scope = container && container.querySelectorAll ? container : document;
        const cards = Array.from(scope.querySelectorAll('.searchable-card'));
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
            const categories = [...new Set(cards.map((c) => c.dataset.category).filter(Boolean))].sort((a, b) => a.localeCompare(b, 'fr'));
            categories.forEach((category) => {
                const option = document.createElement('option');
                option.value = category;
                option.textContent = category;
                categoryFilter.appendChild(option);
            });
        }

        if (statusFilter) {
            statusFilter.innerHTML = '<option value="">Tous les statuts</option>';
            const statuses = [...new Set(cards.map((c) => c.dataset.status).filter(Boolean))].sort((a, b) => a.localeCompare(b, 'fr'));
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
            const query = searchInput.value.trim().toLocaleLowerCase('fr');
            const status = statusFilter?.value || '';
            const category = categoryFilter?.value || '';
            let visible = 0;

            cards.forEach((card) => {
                const title = card.querySelector('.card-title, .search-target-title')?.innerText.toLocaleLowerCase('fr') || '';
                const desc = card.querySelector('.card-desc, .search-target-desc')?.innerText.toLocaleLowerCase('fr') || '';
                const match =
                    (!query || title.includes(query) || desc.includes(query)) &&
                    (!status || card.dataset.status === status) &&
                    (!category || card.dataset.category === category);
                card.style.display = match ? '' : 'none';
                if (match) visible++;
            });

            let openByDefault = false;
            try {
                openByDefault = localStorage.getItem('defaultOpenDivisions') === 'true';
            } catch (_) {}

            const hasFilter = Boolean(query || status || category);

            scope.querySelectorAll('details.division-section, details.subcategory-details').forEach((detail) => {
                const hasVisible = Array.from(detail.querySelectorAll('.searchable-card')).some((c) => c.style.display !== 'none');
                detail.hidden = !hasVisible;
                if (hasFilter) {
                    detail.open = hasVisible;
                } else if (openByDefault && detail.classList.contains('division-section')) {
                    detail.open = hasVisible;
                }
            });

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
                const epSpan = document.getElementById(`ep-count-${itemId}`);
                const epTotalSpan = document.getElementById(`ep-total-${itemId}`);
                const seasonSpan = document.getElementById(`s-count-${itemId}`);
                const statusSpan = document.getElementById(`status-text-${itemId}`);

                try {
                    const response = await fetch(`${getBaseUrl()}e/${itemId}`, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            [window.siteConfig.csrfHeader]: window.siteConfig.csrfToken,
                        },
                    });

                    if (!response.ok) throw new Error(`HTTP ${response.status}`);
                    const data = await response.json();
                    syncCsrfToken(data.csrf_token);

                    if (data.success) {
                        if (epSpan) {
                            epSpan.innerText = data.new_episode;
                            epSpan.style.color = 'var(--success)';
                            epSpan.style.transform = 'scale(1.2)';
                            setTimeout(() => {
                                epSpan.style.color = '';
                                epSpan.style.transform = 'scale(1)';
                            }, 400);
                        }
                        if (seasonSpan && data.new_saison) seasonSpan.innerText = data.new_saison;
                        if (epTotalSpan && 'new_total_episodes' in data) {
                            epTotalSpan.innerText = data.new_total_episodes ? ` / ${data.new_total_episodes}` : '';
                        }
                        if (card) {
                            const total = parseInt(data.new_total_episodes || epTotalSpan?.textContent.replace(/\D/g, '') || '0', 10);
                            const current = parseInt(data.new_episode, 10) || 0;
                            const bar = card.querySelector('.card-progress span');
                            if (bar && total > 0) bar.style.width = `${Math.min(100, current / total * 100)}%`;
                        }
                        if (data.status) {
                            if (statusSpan) statusSpan.innerText = data.status;
                            if (card) {
                                card.dataset.status = data.status;
                                if (data.status === 'Terminé') {
                                    card.classList.add('status-completed');
                                    card.classList.remove('needs-dispo-check');
                                    const liveStatus = document.getElementById(`live-status-${itemId}`);
                                    if (liveStatus) liveStatus.style.display = 'none';
                                }
                            }
                        }
                        if (card && data.new_link) {
                            card.dataset.url = data.new_link;
                            const linkEl = card.querySelector('.card-link-block');
                            if (linkEl) linkEl.href = data.new_link;
                            if (data.status !== 'Terminé') {
                                checkCardDispo(itemId, data.new_link, true);
                            }
                        }

                        if (typeof window.CardApp.invalidateCurrentNavCache === 'function') {
                            window.CardApp.invalidateCurrentNavCache();
                        }
                        commandCardDocuments.clear();

                        window.showToast(
                            data.status === 'Terminé' ? 'Série marquée comme terminée !' : 'Épisode ajouté avec succès !',
                            'success'
                        );
                    } else {
                        window.showToast(data.error || 'Erreur lors de la mise à jour.', 'danger');
                    }
                } catch (_) {
                    window.showToast('Erreur réseau lors de la mise à jour.', 'danger');
                } finally {
                    button.disabled = false;
                }
            });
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
        initSearchAndFilters(container);
        initIncrementButtons(container);
        initReportButtons(container);
        initSortable(container);
        initLiveDispoChecks(container);
        initCardQuickActions(container);
        initDetailsMemory(container);
    }

    function initCardQuickActions(container) {
        if (document.documentElement.dataset.quickActionsBound === '1') return;
        document.documentElement.dataset.quickActionsBound = '1';
        document.addEventListener('click', async (e) => {
            const statusButton = e.target.closest('[data-status-toggle]');
            if (statusButton) {
                e.preventDefault(); e.stopPropagation(); statusButton.disabled = true;
                try {
                    const response = await fetch(`${getBaseUrl()}status/${statusButton.dataset.id}`, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', [window.siteConfig.csrfHeader]: window.siteConfig.csrfToken } });
                    const data = await response.json(); syncCsrfToken(data.csrf_token);
                    if (!response.ok || !data.success) throw new Error(data.error);
                    const card = statusButton.closest('.card'); card.dataset.status = data.status;
                    statusButton.querySelector('[id^="status-text-"]').textContent = data.status;
                    if (typeof window.CardApp.invalidateCurrentNavCache === 'function') window.CardApp.invalidateCurrentNavCache();
                    commandCardDocuments.clear();
                } catch (_) { window.showToast('Impossible de changer le statut.', 'danger'); }
                finally { statusButton.disabled = false; }
                return;
            }
            const form = e.target.closest('.card-delete-form');
            if (!form) return;
            e.preventDefault();
            const card = form.closest('.card'); const id = card?.dataset.id;
            try {
                const response = await fetch(form.action, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', [window.siteConfig.csrfHeader]: window.siteConfig.csrfToken }, body: new FormData(form) });
                const data = await response.json(); syncCsrfToken(data.csrf_token);
                if (!response.ok || !data.success) throw new Error();
                const marker = document.createComment('deleted-card'); card.before(marker);
                card.classList.add('card-leaving'); setTimeout(() => card.remove(), 220);
                if (typeof window.CardApp.invalidateCurrentNavCache === 'function') window.CardApp.invalidateCurrentNavCache();
                commandCardDocuments.clear();
                showUndoToast(id, card, form, marker);
            } catch (_) { window.showToast('Impossible de déplacer la carte dans la corbeille.', 'danger'); }
        });
    }

    function showUndoToast(id, card, sourceForm, marker) {
        const container = document.getElementById('toast-container'); if (!container) return;
        const toast = document.createElement('div'); toast.className = 'toast toast-success';
        const label = document.createElement('span'); label.textContent = 'Carte envoyée à la corbeille — ';
        const undo = document.createElement('button'); undo.type = 'button'; undo.textContent = 'Annuler';
        let expirationTimer;
        undo.addEventListener('click', async () => {
            if (undo.disabled) return;
            undo.disabled = true;
            try {
                const response = await fetch(`${getBaseUrl()}rr/${id}`, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', [window.siteConfig.csrfHeader]: window.siteConfig.csrfToken }, body: new FormData(sourceForm) });
                const data = await response.json(); syncCsrfToken(data.csrf_token); if (!data.success) throw new Error();
                clearTimeout(expirationTimer);
                card.classList.remove('card-leaving'); if (marker.parentNode) marker.replaceWith(card);
                if (typeof window.CardApp.invalidateCurrentNavCache === 'function') window.CardApp.invalidateCurrentNavCache();
                commandCardDocuments.clear();
                toast.remove(); window.showToast('Carte restaurée.', 'success');
            } catch (_) { undo.disabled = false; window.showToast('Impossible de restaurer la carte.', 'danger'); }
        });
        toast.append(label, undo); container.append(toast); requestAnimationFrame(() => toast.classList.add('show'));
        expirationTimer = setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 400); marker.remove(); }, 5000);
    }

    function initDetailsMemory(container) {
        const details = container.querySelectorAll('details.division-section, details.subcategory-details');
        const key = 'openCardDetails';
        let opened = new Set(); try { opened = new Set(JSON.parse(sessionStorage.getItem(key) || '[]')); } catch (_) {}
        details.forEach((detail) => {
            if (detail.id && opened.has(detail.id)) detail.open = true;
            if (detail.dataset.memoryBound === '1') return;
            detail.dataset.memoryBound = '1';
            detail.addEventListener('toggle', () => {
                const ids = new Set(); document.querySelectorAll('details[open][id]').forEach((el) => ids.add(el.id));
                try { sessionStorage.setItem(key, JSON.stringify([...ids])); } catch (_) {}
            });
        });
        container.querySelectorAll('details.division-section').forEach((section) => {
            const summary = section.querySelector(':scope > summary'); if (!summary || summary.querySelector('.details-toggle-all')) return;
            const button = document.createElement('button'); button.type = 'button'; button.className = 'details-toggle-all'; button.textContent = 'Tout déplier';
            button.addEventListener('click', (e) => { e.preventDefault(); e.stopPropagation(); const opening = !Array.from(section.querySelectorAll('details.subcategory-details')).every((d) => d.open); section.querySelectorAll('details.subcategory-details').forEach((d) => { d.open = opening; }); button.textContent = opening ? 'Tout replier' : 'Tout déplier'; });
            summary.append(button);
        });
        container.querySelectorAll('.section-toggle-all').forEach((button) => {
            if (button.dataset.bound === '1') return;
            button.dataset.bound = '1';
            button.addEventListener('click', () => {
                const section = button.closest('.header-section');
                const details = Array.from(section.querySelectorAll('details.division-section, details.subcategory-details'));
                const opening = !details.every((detail) => detail.open);
                details.forEach((detail) => { detail.open = opening; });
                button.textContent = opening ? 'Tout replier' : 'Tout déplier';
            });
        });
    }

    return {
        getBaseUrl,
        syncCsrfToken,
        bindCategoryEvents,
        bindIncrementButtons: initIncrementButtons,
        invalidateCurrentNavCache: null,
        clearAllNavCaches: null,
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
        imgInput.addEventListener('input', function () {
            const url = this.value.trim();
            if (url) {
                imgPreview.src = url;
                imgPreview.style.display = 'block';
                imgPlaceholder.style.display = 'none';
            } else {
                imgPreview.style.display = 'none';
                imgPlaceholder.style.display = 'block';
                imgPlaceholder.innerText = 'Aperçu';
                imgPlaceholder.style.color = 'var(--text-muted)';
                imgPreview.src = '';
            }
        });

        imgPreview.addEventListener('error', function () {
            this.style.display = 'none';
            imgPlaceholder.style.display = 'block';
            imgPlaceholder.textContent = 'Erreur';
            imgPlaceholder.style.color = 'var(--danger)';
        });

        imgPreview.addEventListener('load', function () {
            imgPlaceholder.style.color = 'var(--text-muted)';
            imgPlaceholder.innerText = 'Aperçu';
        });
    }

    window.toggleNewSubCategory();

    // --- Ajustement auto du total d'épisodes selon la saison ---
    const champSaison = document.getElementById('saison');
    const champTotalEp = document.getElementById('total_episodes');
    const champTotalSaisons = document.getElementById('total_saisons');
    let isFetchingSeasons = false;
    let fetchSeasonsTimeout = null;

    if (champSaison && champTotalEp) {
        champSaison.addEventListener('input', function () {
            const numSaison = this.value;
            if (!numSaison) return;

            if (window.currentSeasonsData && window.currentSeasonsData[numSaison] !== undefined) {
                champTotalEp.value = window.currentSeasonsData[numSaison];
                champTotalEp.style.transition = 'color 0.3s';
                champTotalEp.style.color = 'var(--success)';
                setTimeout(() => { champTotalEp.style.color = ''; }, 800);
                return;
            }

            const titreInput = document.getElementById('titre');
            if (titreInput && titreInput.value.trim() !== '') {
                clearTimeout(fetchSeasonsTimeout);
                fetchSeasonsTimeout = setTimeout(async () => {
                    if (isFetchingSeasons) return;
                    isFetchingSeasons = true;

                    const titre = titreInput.value.trim();
                    const url = `${window.CardApp.getBaseUrl()}f?q=${encodeURIComponent(titre)}&type=serie`;

                    try {
                        champTotalEp.style.transition = 'opacity 0.3s';
                        champTotalEp.style.opacity = '0.5';

                        const response = await fetch(url);
                        const data = await response.json();

                        if (data.unified && data.unified.length > 0) {
                            const bestMatch = data.unified.find((r) => r.seasons_data !== null);
                            if (bestMatch && bestMatch.seasons_data) {
                                window.currentSeasonsData = bestMatch.seasons_data;
                                if (window.currentSeasonsData[numSaison] !== undefined) {
                                    champTotalEp.value = window.currentSeasonsData[numSaison];
                                    champTotalEp.style.color = 'var(--success)';
                                    setTimeout(() => { champTotalEp.style.color = ''; }, 800);
                                }
                                if (bestMatch.total_saisons && champTotalSaisons && !champTotalSaisons.value) {
                                    champTotalSaisons.value = bestMatch.total_saisons;
                                }
                            }
                        }
                    } catch (_) {
                    } finally {
                        champTotalEp.style.opacity = '1';
                        isFetchingSeasons = false;
                    }
                }, 500);
            }
        });
    }

    // --- Initialisation des cartes sur la page courante ---
    window.CardApp.bindCategoryEvents(document);
});
