'use strict';
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const test = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const source = readFileSync(join(__dirname, '../public/assets/js/dashboard-enhancements.js'), 'utf8');

function createDashboard({ loggedIn = true, favorites = [], failToggle = false } = {}) {
    const dom = new JSDOM(`<!doctype html><html><head>
      <meta name="csrf-token" content="initial-token">
      <meta name="csrf-header" content="X-CSRF-TOKEN">
      </head><body><main class="container">
      <section class="header-section"><h2 class="header-title">Films</h2>
      <div class="division-body" id="division-1" data-division-id="1">
        <section class="subcategory-wrapper"><h3 class="subcategory-title">Action</h3>
          <article class="searchable-card" data-id="101"><h4 class="card-title">Film Action</h4>
            <div class="card-status-row"></div><a class="card-link-block" href="https://example.test/action">Ouvrir</a>
          </article></section>
        <section class="subcategory-wrapper"><h3 class="subcategory-title">Comédie</h3>
          <article class="searchable-card" data-id="102"><h4 class="card-title">Film Comédie</h4>
            <div class="card-status-row"></div><a class="card-link-block" href="https://example.test/comedy">Ouvrir</a>
          </article></section>
      </div></section></main></body></html>`, {
        url: 'https://summury.test/', runScripts: 'outside-only', pretendToBeVisual: true
    });
    const { window } = dom;
    const serverFavorites = new Set(favorites.map(String));
    const requests = [];
    window.siteConfig = {
        isLoggedIn: loggedIn,
        favoritesUrl: '/favorites',
        favoriteToggleUrl: '/favorites/toggle',
        csrfHeader: 'X-CSRF-TOKEN',
        csrfToken: 'initial-token'
    };
    window.fetch = async (url, options = {}) => {
        requests.push({ url, options });
        if (options.method === 'POST') {
            if (failToggle) return { ok: false, status: 500, json: async () => ({ success: false, message: 'Erreur serveur', csrf_token: 'rotated-token' }) };
            const payload = JSON.parse(options.body);
            if (payload.favorite) serverFavorites.add(String(payload.item_id));
            else serverFavorites.delete(String(payload.item_id));
            return { ok: true, status: 200, json: async () => ({
                success: true, item_id: payload.item_id, favorite: payload.favorite, csrf_token: 'rotated-token'
            }) };
        }
        return { ok: true, status: 200, json: async () => ({
            success: true, favorites: [...serverFavorites].map(Number), csrf_token: 'loaded-token'
        }) };
    };
    window.applyCardFilters = () => window.document.querySelectorAll('.searchable-card').forEach(card => {
        card.style.display = window.__summuryQuickFilterMatches(card) ? '' : 'none';
    });
    window.eval(source);
    return { dom, window, document: window.document, serverFavorites, requests };
}
const tick=()=>new Promise(resolve=>setTimeout(resolve,0));

test('compteurs et observateur DOM se stabilisent',async()=>{
    const {window,document}=createDashboard(); await tick(); await tick();
    assert.equal(document.querySelector('.header-title .category-count')?.textContent,'2');
    assert.equal(document.querySelectorAll('.division-body .subcategory-filter-nav').length,1);
    let mutations=0; const observer=new window.MutationObserver(records=>mutations+=records.length);
    observer.observe(document.querySelector('main'),{childList:true,subtree:true}); await tick();
    assert.equal(mutations,0);
});

test('les favoris sont chargés et enregistrés par le serveur, sans localStorage', async () => {
    const { window, document, serverFavorites, requests } = createDashboard();
    await tick(); await tick();

    const favorite = document.querySelector('[data-favorite-toggle]');
    assert.ok(favorite);
    assert.equal(favorite.getAttribute('aria-pressed'), 'false');
    assert.equal(favorite.disabled, false);

    favorite.click();
    await tick(); await tick();

    assert.equal(serverFavorites.has('101'), true);
    assert.equal(favorite.getAttribute('aria-pressed'), 'true');
    assert.equal(window.localStorage.getItem('summury_favorite_cards_v1'), null);

    const post = requests.find(request => request.options.method === 'POST');
    assert.equal(post.url, '/favorites/toggle');
    assert.equal(post.options.credentials, 'same-origin');
    assert.equal(post.options.headers['X-CSRF-TOKEN'], 'loaded-token');
    assert.deepEqual(JSON.parse(post.options.body), { item_id: 101, favorite: true });
    assert.equal(document.querySelector('meta[name="csrf-token"]').content, 'rotated-token');

    document.querySelector('[data-favorites-filter]').click();
    assert.equal(document.querySelector('[data-id="101"]').style.display, '');
    assert.equal(document.querySelector('[data-id="102"]').style.display, 'none');

    favorite.click();
    await tick(); await tick();
    assert.equal(serverFavorites.has('101'), false);
    assert.equal(favorite.getAttribute('aria-pressed'), 'false');
});

test('les favoris initiaux sont restaurés depuis le compte connecté', async () => {
    const { document } = createDashboard({ favorites: [102] });
    await tick(); await tick();
    assert.equal(document.querySelector('[data-id="101"] [data-favorite-toggle]').getAttribute('aria-pressed'), 'false');
    assert.equal(document.querySelector('[data-id="102"] [data-favorite-toggle]').getAttribute('aria-pressed'), 'true');
});

test('un visiteur non connecté ne reçoit pas les commandes de favoris', async () => {
    const { document, requests } = createDashboard({ loggedIn: false, favorites: [101] });
    await tick(); await tick();
    assert.equal(document.querySelectorAll('[data-favorite-toggle]').length, 0);
    assert.equal(document.querySelector('[data-favorites-filter]'), null);
    assert.equal(requests.length, 0);
});

test('un échec serveur ne crée pas un favori local ou optimiste', async () => {
    const { window, document, serverFavorites } = createDashboard({ failToggle: true });
    await tick(); await tick();
    const favorite = document.querySelector('[data-favorite-toggle]');
    favorite.click();
    await tick(); await tick();
    assert.equal(serverFavorites.has('101'), false);
    assert.equal(favorite.getAttribute('aria-pressed'), 'false');
    assert.equal(window.localStorage.getItem('summury_favorite_cards_v1'), null);
});

test('un filtre périmé est réinitialisé après renommage',async()=>{
    const {window,document}=createDashboard(); await tick();
    [...document.querySelectorAll('.subcategory-filter-chip')].find(button=>button.textContent.includes('Action')).click();
    assert.equal(document.querySelector('[data-id="102"]').style.display,'none');
    document.querySelectorAll('.subcategory-title')[0].textContent='Aventure'; await tick(); await tick();
    assert.equal(window.__summuryQuickFilterState.subcategories['1'],undefined);
    assert.equal(document.querySelector('[data-id="101"]').style.display,'');
    assert.equal(document.querySelector('[data-id="102"]').style.display,'');
    assert.equal(document.querySelector('.subcategory-filter-nav button[aria-pressed="true"]').dataset.filterKey,'all');
});

test('les noms de sous-catégorie identiques reçoivent des clés distinctes',async()=>{
    const {document}=createDashboard();
    document.querySelectorAll('.subcategory-title')[1].textContent='Action'; await tick(); await tick();
    const keys=[...document.querySelectorAll('.subcategory-filter-chip')].map(button=>button.dataset.filterKey).filter(key=>key!=='all');
    assert.equal(new Set(keys).size,2);
});

test('ce module ne double pas le gestionnaire Ctrl+K du modal',async()=>{
    const {window,document}=createDashboard(); await tick();
    const trigger=document.createElement('button'); trigger.id='header-search-trigger';
    let clicks=0; trigger.addEventListener('click',()=>clicks++); document.body.appendChild(trigger);
    document.dispatchEvent(new window.KeyboardEvent('keydown',{key:'k',ctrlKey:true,bubbles:true,cancelable:true}));
    assert.equal(clicks,0);
});

test('l’historique ignore les cartes mortes et enregistre une consultation valide',async()=>{
    const {window,document}=createDashboard(); await tick();
    const link=document.querySelector('[data-id="101"] .card-link-block');
    link.classList.add('card-link-block--dead');
    link.dispatchEvent(new window.MouseEvent('click',{bubbles:true,cancelable:true}));
    assert.equal(window.localStorage.getItem('summury_recent_cards_v1'),null);
    link.classList.remove('card-link-block--dead');
    link.addEventListener('click', event => event.preventDefault(), {once:true});
    link.dispatchEvent(new window.MouseEvent('click',{bubbles:true,cancelable:true}));
    const recent=JSON.parse(window.localStorage.getItem('summury_recent_cards_v1'));
    assert.equal(recent.length,1); assert.equal(recent[0].id,'101');
});

test('une carte ajoutée avant sa ligne de statut est améliorée dès que celle-ci arrive',async()=>{
    const {document}=createDashboard(); await tick(); await tick();
    const card=document.querySelector('[data-id="101"]');
    card.querySelector('.card-status-row').remove();
    card.dataset.summuryEnhanced='';
    // Simule une carte AJAX dont la ligne d’actions arrive après la carte.
    const row=document.createElement('div');
    row.className='card-status-row';
    card.appendChild(row);
    await tick(); await tick();
    assert.equal(row.querySelectorAll('[data-favorite-toggle]').length,1);
});

test('les clés de filtre restent uniques même si un titre contient le suffixe technique',async()=>{
    const {document}=createDashboard();
    document.querySelectorAll('.subcategory-title')[0].textContent='Action';
    document.querySelectorAll('.subcategory-title')[1].textContent='Action::1';
    await tick(); await tick();
    const keys=[...document.querySelectorAll('.subcategory-filter-chip')].map(button=>button.dataset.filterKey).filter(key=>key!=='all');
    assert.equal(new Set(keys).size,2);
});
