<?php
echo $this->extend('layout');
echo $this->section('content');
?>
<style>
.chat-page{max-width:1050px;margin:0 auto 2rem;padding:1rem 0 2rem;color:var(--text-main)}
.chat-header{display:flex;align-items:center;gap:.8rem;padding:1rem 1.2rem;background:var(--bg-card);border:1px solid var(--border-color);border-radius:var(--radius-lg) var(--radius-lg) 0 0}
.chat-header a{color:var(--text-muted);text-decoration:none;font-size:.85rem}
.chat-header img,.chat-avatar{width:42px;height:42px;border-radius:50%;object-fit:cover;background:var(--bg-body)}
.chat-header strong{font-size:1rem}
.chat-subtitle{display:block;color:var(--text-muted);font-size:.75rem;margin-top:.15rem}
.chat-window{height:min(62vh,680px);min-height:360px;overflow-y:auto;padding:1.1rem;background:var(--bg-body);border:1px solid var(--border-color);border-top:0;border-bottom:0}
.chat-message{max-width:min(78%,650px);margin:.65rem 0;padding:.75rem .9rem;border:1px solid var(--border-color);border-radius:14px;background:var(--bg-card);overflow-wrap:anywhere}
.chat-message.mine{margin-left:auto;background:var(--primary-light);border-color:transparent}
.chat-message-author{font-size:.72rem;font-weight:800;color:var(--text-muted);margin-bottom:.25rem}
.chat-message-body{white-space:pre-wrap;line-height:1.5;font-size:.9rem}
.chat-time{display:block;text-align:right;font-size:.65rem;color:var(--text-muted);margin-top:.35rem}
.chat-share-card{display:flex;gap:.75rem;margin-top:.55rem;padding:.65rem;border:1px solid var(--border-color);border-radius:10px;background:var(--bg-card)}
.chat-share-card img{width:74px;height:100px;object-fit:cover;border-radius:7px;background:var(--bg-body);flex-shrink:0}
.chat-share-content{min-width:0}
.chat-share-content strong,.chat-share-title{display:block;font-size:.9rem;font-weight:800}
.chat-share-content small{display:block;color:var(--text-muted);margin:.2rem 0;font-size:.72rem}
.chat-share-content p{font-size:.78rem;margin:.35rem 0;white-space:pre-wrap}
.chat-share-content a{font-size:.78rem;color:var(--primary)}
.chat-compose{padding:1rem;background:var(--bg-card);border:1px solid var(--border-color);border-radius:0 0 var(--radius-lg) var(--radius-lg)}
.chat-compose textarea{display:block;width:100%;min-height:82px;resize:vertical;padding:.8rem;border:1px solid var(--border-color);border-radius:var(--radius-md);background:var(--bg-body);color:var(--text-main);font:inherit}
.chat-compose-bottom{display:flex;align-items:center;gap:.7rem;margin-top:.65rem}
.chat-compose select{min-width:0;flex:1;padding:.7rem;border:1px solid var(--border-color);border-radius:var(--radius-md);background:var(--bg-body);color:var(--text-main)}
.chat-card-search{display:grid;grid-template-columns:1fr;gap:.45rem;flex:1;min-width:0}
.chat-card-search input{width:100%;padding:.7rem;border:1px solid var(--border-color);border-radius:var(--radius-md);background:var(--bg-body);color:var(--text-main)}
.chat-card-preview{display:none;align-items:center;gap:.6rem;padding:.45rem;border:1px solid var(--border-color);border-radius:9px;font-size:.78rem;color:var(--text-muted)}
.chat-card-preview.visible{display:flex}
.chat-card-preview img{width:34px;height:46px;object-fit:cover;border-radius:5px}
.chat-copy-form{margin-top:.65rem}
.chat-copy-form button{padding:.45rem .7rem;font-size:.75rem;background:var(--bg-body);color:var(--primary);border:1px solid var(--primary)}
.chat-copy-form button:disabled{opacity:.55;cursor:not-allowed}
.chat-admin-limit{margin:.75rem 0;padding:.75rem .9rem;border:1px solid var(--border-color);border-left:3px solid #dc3545;border-radius:8px;font-size:.82rem}
.chat-admin-limit strong{color:#dc3545}
.chat-admin-limit-countdown{font-weight:800;font-variant-numeric:tabular-nums}
.chat-compose button{border:0;border-radius:var(--radius-md);padding:.75rem 1.2rem;background:var(--primary);color:var(--bg-body);font-weight:800;cursor:pointer}
.chat-security-note{font-size:.72rem;color:var(--text-muted);margin:.65rem 0 0}
.chat-flash{margin:.5rem 0}
@media(max-width:600px){.chat-page{padding:.5rem .1rem 1.5rem}.chat-window{padding:.75rem;min-height:300px;height:58vh}.chat-message{max-width:92%}.chat-compose-bottom{align-items:stretch;flex-direction:column}.chat-compose button{width:100%}}
</style>
<main class="chat-page">
    <header class="chat-header">
        <a href="<?= base_url('messages') ?>">← Messagerie</a>
        <?php if (!empty($otherAvatarUrl)) : ?><img src="<?= esc($otherAvatarUrl) ?>" alt=""><?php else : ?><span class="chat-avatar"></span><?php endif; ?>
        <div><strong><?= esc($other->username) ?></strong><span class="chat-subtitle">Conversation privée</span></div>
    </header>

    <?php if (session()->has('error')) : ?><div class="alert alert-danger chat-flash"><?= esc(session('error')) ?></div><?php endif; ?>
    <section class="chat-window" id="chat-window" aria-live="polite">
        <?php foreach ($messages as $message) :
            $mine = (int) $message->sender_id === $currentUserId;
            $shared = !empty($message->shared_item_snapshot) ? json_decode((string) $message->shared_item_snapshot, true) : null;
        ?>
        <article class="chat-message <?= $mine ? 'mine' : '' ?>" id="message-<?= (int) $message->id ?>" data-message-id="<?= (int) $message->id ?>">
            <div class="chat-message-author"><?= $mine ? 'Vous' : esc($message->sender_username) ?></div>
            <?php if (!empty($message->body)) : ?><div class="chat-message-body"><?= esc($message->body) ?></div><?php endif; ?>
            <?php if (is_array($shared)) :
                $sharedImage = trim((string) ($shared['image'] ?? ''));
                $safeSharedImage = preg_match('~^(https?://|/(?!/))~i', $sharedImage) === 1;
            ?>
            <div class="chat-share-card">
                <?php if ($safeSharedImage) : ?><img src="<?= esc($sharedImage) ?>" alt="" loading="lazy"><?php endif; ?>
                <div class="chat-share-content">
                    <strong><?= esc($shared['titre'] ?? 'Œuvre partagée') ?></strong>
                    <?php if (!empty($shared['titre_original'])) : ?><small><?= esc($shared['titre_original']) ?></small><?php endif; ?>
                    <small><?= esc($shared['division_nom'] ?? 'Collection') ?> · <?= esc($shared['status'] ?? '') ?></small>
                    <?php if (!empty($shared['sous_categorie'])) : ?><small><?= esc($shared['sous_categorie']) ?></small><?php endif; ?>
                    <?php if (!empty($shared['saison']) || !empty($shared['episode'])) : ?><small>Saison <?= esc($shared['saison'] ?? '—') ?> / <?= esc($shared['total_saisons'] ?? '—') ?> · Épisode <?= esc($shared['episode'] ?? '—') ?> / <?= esc($shared['total_episodes'] ?? '—') ?></small><?php endif; ?>
                    <?php if (!empty($shared['episode_global']) || !empty($shared['total_episodes_global'])) : ?><small>Progression globale : <?= esc($shared['episode_global'] ?? '—') ?> / <?= esc($shared['total_episodes_global'] ?? '—') ?></small><?php endif; ?>
                    <?php if (!empty($shared['description'])) : ?><p><?= esc($shared['description']) ?></p><?php endif; ?>
                    <?php if (!empty($shared['date_sortie'])) : ?><small>Sortie : <?= esc($shared['date_sortie']) ?></small><?php endif; ?>
                    <?php if (!empty($shared['lien']) && preg_match('~^https?://~i', (string) $shared['lien'])) : ?><a href="<?= esc($shared['lien']) ?>" target="_blank" rel="noopener noreferrer">Ouvrir le lien</a><?php endif; ?>
                </div>
            </div>
            <?php if (is_array($shared) && !$mine) : ?>
            <form class="chat-copy-form" method="post" action="<?= base_url('messages/cards/' . (int) $message->id . '/duplicate') ?>">
                <?= csrf_field() ?>
                <button type="submit">Ajouter à ma collection</button>
            </form>
            <?php endif; ?>
            <?php endif; ?>
            <time class="chat-time"><?= esc(date('d/m/Y H:i', strtotime((string) $message->created_at))) ?></time>
        </article>
        <?php endforeach; ?>
        <div id="messages-end"></div>
    </section>

    <?php if ($adminLimit !== null) : ?>
    <div class="chat-admin-limit" id="chat-admin-limit"
        <?php if (!empty($adminLimit['unlockAt'])) : ?>data-unlock-at="<?= (int) $adminLimit['unlockAt'] ?>"<?php endif; ?>>
        <?php if (!empty($adminLimit['unlockAt'])) : ?>
            <strong>Limite atteinte :</strong> 3 messages sur 24 h. Nouvel envoi possible dans
            <span class="chat-admin-limit-countdown" id="chat-admin-countdown">calcul...</span>.
        <?php else : ?>
            <strong>Contact administration :</strong> <?= (int) $adminLimit['sent'] ?>/3 messages envoyés sur les dernières 24 h.
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <form class="chat-compose" method="post" action="<?= base_url('messages/' . (int) $conversation->id . '/send') ?>">
        <?= csrf_field() ?>
        <textarea name="body" maxlength="4000" placeholder="Écris ton message..." aria-label="Message" <?= !empty($adminLimit['unlockAt']) ? 'disabled' : '' ?>></textarea>
        <div class="chat-compose-bottom">
            <div class="chat-card-search">
                <input type="search" id="chat-card-search" placeholder="Rechercher une carte par titre..." autocomplete="off" aria-label="Rechercher une carte à partager" <?= !empty($adminLimit['unlockAt']) ? 'disabled' : '' ?>>
                <select name="item_id" id="chat-card-select" aria-label="Partager une carte" <?= !empty($adminLimit['unlockAt']) ? 'disabled' : '' ?>>
                    <option value="0">Ne pas joindre de carte</option>
                    <?php foreach ($shareableItems as $item) : ?>
                        <option value="<?= (int) $item->id ?>"
                            data-image="<?= esc((string) ($item->image ?? ''), 'attr') ?>"
                            data-description="<?= esc(mb_substr((string) ($item->description ?? ''), 0, 180), 'attr') ?>">
                            <?= esc($item->titre) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="chat-card-preview" id="chat-card-preview"></div>
            </div>
            <button type="submit" <?= !empty($adminLimit['unlockAt']) ? 'disabled' : '' ?>>Envoyer</button>
        </div>
        <p class="chat-security-note">Les messages et cartes partagées sont chiffrés en AES-256-GCM dans la base de données. Seuls les deux membres peuvent consulter la conversation depuis l’application. Les cartes sont envoyées sous forme d’instantané et ne modifient pas votre collection.</p>
    </form>
</main>
<script>
(function () {
    var box = document.getElementById('chat-window');
    if (!box) return;
    box.scrollTop = box.scrollHeight;

    var latestId = 0;
    box.querySelectorAll('[data-message-id]').forEach(function (node) {
        latestId = Math.max(latestId, Number(node.getAttribute('data-message-id')) || 0);
    });

    var updatesUrl = <?= json_encode(base_url('messages/' . (int) $conversation->id . '/updates')) ?>;
    var currentUserId = <?= (int) $currentUserId ?>;
    var csrfName = <?= json_encode(csrf_token()) ?>;
    var csrfHash = <?= json_encode(csrf_hash()) ?>;

    function appendText(parent, className, value) {
        var node = document.createElement('div');
        node.className = className;
        node.textContent = value || '';
        parent.appendChild(node);
        return node;
    }

    function appendMessage(message) {
        var article = document.createElement('article');
        article.className = 'chat-message' + (Number(message.sender_id) === <?= $currentUserId ?> ? ' mine' : '');
        article.setAttribute('data-message-id', message.id);
        appendText(article, 'chat-message-author', Number(message.sender_id) === <?= $currentUserId ?> ? 'Vous' : message.sender_username);

        if (message.body) appendText(article, 'chat-message-body', message.body);

        if (message.shared_item_snapshot) {
            try {
                var card = JSON.parse(message.shared_item_snapshot);
                var wrapper = document.createElement('div');
                wrapper.className = 'chat-share-card';
                if (card.image && /^(https?:\/\/|\/)/i.test(card.image) && !/^\/\//.test(card.image)) {
                    var image = document.createElement('img');
                    image.src = card.image;
                    image.alt = '';
                    image.loading = 'lazy';
                    wrapper.appendChild(image);
                }
                var content = document.createElement('div');
                content.className = 'chat-share-content';
                appendText(content, 'chat-share-title', card.titre || 'Œuvre partagée');
                if (card.titre_original) appendText(content, 'chat-share-content small', card.titre_original);
                appendText(content, 'chat-share-content small', (card.division_nom || 'Collection') + ' · ' + (card.status || ''));
                if (card.sous_categorie) appendText(content, 'chat-share-content small', card.sous_categorie);
                if (card.saison || card.episode) {
                    appendText(content, 'chat-share-content small', 'Saison ' + (card.saison || '—') + ' / ' + (card.total_saisons || '—') + ' · Épisode ' + (card.episode || '—') + ' / ' + (card.total_episodes || '—'));
                }
                if (card.episode_global || card.total_episodes_global) {
                    appendText(content, 'chat-share-content small', 'Progression globale : ' + (card.episode_global || '—') + ' / ' + (card.total_episodes_global || '—'));
                }
                if (card.description) appendText(content, 'chat-share-content p', card.description);
                if (card.date_sortie) appendText(content, 'chat-share-content small', 'Sortie : ' + card.date_sortie);
                if (card.lien && /^https?:\/\//i.test(card.lien)) {
                    var link = document.createElement('a');
                    link.href = card.lien;
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                    link.textContent = 'Ouvrir le lien';
                    content.appendChild(link);
                }
                wrapper.appendChild(content);
                article.appendChild(wrapper);

                if (Number(message.sender_id) !== currentUserId) {
                    var copyForm = document.createElement('form');
                    copyForm.className = 'chat-copy-form';
                    copyForm.method = 'post';
                    copyForm.action = <?= json_encode(base_url('messages/cards/')) ?> + encodeURIComponent(message.id) + '/duplicate';
                    var csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = csrfName;
                    csrfInput.value = csrfHash;
                    copyForm.appendChild(csrfInput);
                    var copyButton = document.createElement('button');
                    copyButton.type = 'submit';
                    copyButton.textContent = 'Ajouter à ma collection';
                    copyForm.appendChild(copyButton);
                    article.appendChild(copyForm);
                }
            } catch (_) {}
        }

        var time = document.createElement('time');
        time.className = 'chat-time';
        var createdAt = String(message.created_at || '').replace(' ', 'T');
        var parsedDate = new Date(createdAt);
        time.textContent = Number.isNaN(parsedDate.getTime())
            ? (message.created_at || '')
            : parsedDate.toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' });
        article.appendChild(time);
        box.appendChild(article);
        latestId = Math.max(latestId, Number(message.id) || 0);
    }

    var refreshInProgress = false;

    async function refreshMessages() {
        if (refreshInProgress) return;
        refreshInProgress = true;

        try {
            var response = await fetch(updatesUrl + '?after=' + latestId, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            if (!response.ok) return;
            var data = await response.json();
            if (Array.isArray(data.messages) && data.messages.length) {
                var nearBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 120;
                data.messages.forEach(appendMessage);
                if (nearBottom) box.scrollTop = box.scrollHeight;
            }
        } catch (_) {
            // Une erreur réseau ponctuelle ne doit pas interrompre les prochains rafraîchissements.
        } finally {
            refreshInProgress = false;
        }
    }

    window.setInterval(refreshMessages, 5000);

    var searchInput = document.getElementById('chat-card-search');
    var cardSelect = document.getElementById('chat-card-select');
    var preview = document.getElementById('chat-card-preview');
    if (searchInput && cardSelect && preview) {
        var allOptions = Array.from(cardSelect.options).slice(1).map(function (option) {
            return option.cloneNode(true);
        });
        function refreshCardOptions() {
            var query = searchInput.value.trim().toLocaleLowerCase('fr');
            var selected = cardSelect.value;
            cardSelect.innerHTML = '';
            var emptyOption = document.createElement('option');
            emptyOption.value = '0';
            emptyOption.textContent = 'Ne pas joindre de carte';
            cardSelect.appendChild(emptyOption);
            allOptions.forEach(function (option) {
                if (!query || option.textContent.toLocaleLowerCase('fr').includes(query)) {
                    cardSelect.appendChild(option.cloneNode(true));
                }
            });
            if (Array.from(cardSelect.options).some(function (option) { return option.value === selected; })) {
                cardSelect.value = selected;
            }
            updatePreview();
        }
        function updatePreview() {
            var option = cardSelect.options[cardSelect.selectedIndex];
            preview.innerHTML = '';
            if (!option || option.value === '0') {
                preview.classList.remove('visible');
                return;
            }
            var imageUrl = option.getAttribute('data-image') || '';
            if (/^(https?:\/\/|\/(?!\/))/i.test(imageUrl)) {
                var image = document.createElement('img');
                image.src = imageUrl;
                image.alt = '';
                preview.appendChild(image);
            }
            var details = document.createElement('span');
            details.textContent = option.textContent + (option.getAttribute('data-description') ? ' — ' + option.getAttribute('data-description') : '');
            preview.appendChild(details);
            preview.classList.add('visible');
        }
        searchInput.addEventListener('input', refreshCardOptions);
        cardSelect.addEventListener('change', updatePreview);
    }

    var adminLimit = document.getElementById('chat-admin-limit');
    var countdown = document.getElementById('chat-admin-countdown');
    if (adminLimit && countdown && adminLimit.dataset.unlockAt) {
        var unlockAt = Number(adminLimit.dataset.unlockAt);
        function updateCountdown() {
            var remaining = Math.max(0, unlockAt - Math.floor(Date.now() / 1000));
            var hours = Math.floor(remaining / 3600);
            var minutes = Math.floor((remaining % 3600) / 60);
            var seconds = remaining % 60;
            countdown.textContent = String(hours).padStart(2, '0') + 'h ' + String(minutes).padStart(2, '0') + 'm ' + String(seconds).padStart(2, '0') + 's';
            if (remaining === 0) window.location.reload();
        }
        updateCountdown();
        window.setInterval(updateCountdown, 1000);
    }
})();
</script>
<?php echo $this->endSection(); ?>
