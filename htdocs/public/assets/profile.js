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
            let inner = html;
            if (/<html[\s>]/i.test(html)) {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const content = doc.querySelector('.profile-content');
                if (!content) throw new Error('Contenu profil introuvable');
                inner = content.innerHTML;
            }
            setCachedTab(key, inner);
            return inner;
        })
        .finally(() => {
            pendingFetches.delete(key);
        });

    pendingFetches.set(key, promise);
    return promise;
}