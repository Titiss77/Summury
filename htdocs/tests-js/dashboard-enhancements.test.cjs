'use strict';
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const test = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const source = readFileSync(join(__dirname, '../public/assets/js/dashboard-enhancements.js'), 'utf8');

function createDashboard(isLoggedIn = true) {
    const dom = new JSDOM(`<!doctype html><html><body><main class="container">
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
      </div></section></main></body></html>`, {url:'https://summury.test/',runScripts:'outside-only',pretendToBeVisual:true});
    const {window}=dom;
    const dbFavorites = new Set();
    window.siteConfig = { isLoggedIn, baseUrl: 'https://summury.test/', csrfHeader: 'X-CSRF-TOKEN', csrfToken: 'initial-token' };
    window.fetch = async (url, options = {}) => {
        const method = options.method || 'GET';
        const jsonResponse = data => ({ ok: true, status: 200, headers: { get: name => name.toLowerCase() === 'content-type' ? 'application/json' : null }, json: async () => data });
        if (url.endsWith('/csrf-token')) return jsonResponse({ success: true, csrf_token: 'fresh-token' });
        if (url.endsWith('/favorites') && method === 'GET') return jsonResponse({ success: true, favorites: [...dbFavorites].map(Number) });
        const favoriteMatch = url.match(/\/favorites\/([0-9]+)$/);
        if (favoriteMatch && method === 'POST') {
            const payload = JSON.parse(options.body);
            if (payload.favorite) dbFavorites.add(favoriteMatch[1]); else dbFavorites.delete(favoriteMatch[1]);
            return jsonResponse({ success: true, item_id: Number(favoriteMatch[1]), favorite: payload.favorite, csrf_token: 'rotated-token' });
        }
        return { ok: false, status: 404, headers: { get: () => 'application/json' }, json: async () => ({ success: false, error: 'Route not found' }) };
    };
    window.applyCardFilters=()=>window.document.querySelectorAll('.searchable-card').forEach(card=>{
        card.style.display=window.__summuryQuickFilterMatches(card)?'':'none';
    });
    window.eval(source);
    return {dom,window,document:window.document,dbFavorites};
}
const tick=()=>new Promise(resolve=>setTimeout(resolve,0));
const flush=async()=>{ await tick(); await tick(); await tick(); };

test('compteurs et observateur DOM se stabilisent',async()=>{
    const {window,document}=createDashboard(); await tick(); await tick();
    assert.equal(document.querySelector('.header-title .category-count')?.textContent,'2');
    assert.equal(document.querySelectorAll('.division-body .subcategory-filter-nav').length,1);
    let mutations=0; const observer=new window.MutationObserver(records=>mutations+=records.length);
    observer.observe(document.querySelector('main'),{childList:true,subtree:true}); await tick();
    assert.equal(mutations,0);
});

test('les favoris sont synchronisés avec le serveur et filtrent les cartes',async()=>{
    const {window,document,dbFavorites}=createDashboard(); await flush();
    const favorite=document.querySelector('[data-favorite-toggle]');
    assert.ok(favorite); assert.equal(favorite.disabled,false);
    favorite.click(); await flush();
    assert.equal(dbFavorites.has('101'),true);
    assert.equal(favorite.getAttribute('aria-pressed'),'true');
    assert.equal(window.localStorage.getItem('summury_favorite_cards_v1'),null);
    document.querySelector('[data-favorites-filter]').click();
    assert.equal(document.querySelector('[data-id="101"]').style.display,'');
    assert.equal(document.querySelector('[data-id="102"]').style.display,'none');
    favorite.click(); await flush();
    assert.equal(dbFavorites.has('101'),false);
    assert.equal(document.querySelector('[data-id="101"]').style.display,'none');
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

test('les visiteurs ne reçoivent aucun contrôle de favoris',async()=>{
    const {document}=createDashboard(false);
    await flush();
    assert.equal(document.querySelector('[data-favorite-toggle]'),null);
    assert.equal(document.querySelector('[data-favorites-filter]'),null);
});
