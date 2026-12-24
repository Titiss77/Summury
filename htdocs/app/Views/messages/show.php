<?php
echo $this->extend('layout');
echo $this->section('content');
?>

<main class="chat-page">
    <header class="chat-header">
        <a href="<?php echo base_url('messages'); ?>">← Messagerie</a>
        <?php if (!empty($otherAvatarUrl)) { ?><img src="<?php echo esc($otherAvatarUrl); ?>" alt=""><?php } else { ?><span class="chat-avatar"></span><?php } ?>
        <div><strong><?php echo esc($other->username); ?></strong><span class="chat-subtitle">Conversation privée</span></div>
    </header>

    <?php if (session()->has('error')) { ?><div class="alert alert-danger chat-flash"><?php echo esc(session('error')); ?></div><?php } ?>
    <section class="chat-window" id="chat-window" aria-live="polite">
        <?php foreach ($messages as $message) {
            $mine = (int) $message->sender_id === $currentUserId;
            $shared = !empty($message->shared_item_snapshot) ? json_decode((string) $message->shared_item_snapshot, true) : null;
            ?>
        <article class="chat-message <?php echo $mine ? 'mine' : ''; ?>" id="message-<?php echo (int) $message->id; ?>" data-message-id="<?php echo (int) $message->id; ?>">
            <div class="chat-message-author"><?php echo $mine ? 'Vous' : esc($message->sender_username); ?></div>
            <?php if (!empty($message->body)) { ?><div class="chat-message-body"><?php echo esc($message->body); ?></div><?php } ?>
            <?php if (is_array($shared)) {
                $sharedImage = trim((string) ($shared['image'] ?? ''));
                $safeSharedImage = 1 === preg_match('~^(https?://|/(?!/))~i', $sharedImage);
                ?>
            <div class="chat-share-card">
                <?php if ($safeSharedImage) { ?><img src="<?php echo esc($sharedImage); ?>" alt="" loading="lazy"><?php } ?>
                <div class="chat-share-content">
                    <strong><?php echo esc($shared['titre'] ?? 'Œuvre partagée'); ?></strong>
                    <?php if (!empty($shared['titre_original'])) { ?><small><?php echo esc($shared['titre_original']); ?></small><?php } ?>
                    <small><?php echo esc($shared['division_nom'] ?? 'Collection'); ?> · <?php echo esc($shared['status'] ?? ''); ?></small>
                    <?php if (!empty($shared['sous_categorie'])) { ?><small><?php echo esc($shared['sous_categorie']); ?></small><?php } ?>
                    <?php if (!empty($shared['saison']) || !empty($shared['episode'])) { ?><small>Saison <?php echo esc($shared['saison'] ?? '—'); ?> / <?php echo esc($shared['total_saisons'] ?? '—'); ?> · Épisode <?php echo esc($shared['episode'] ?? '—'); ?> / <?php echo esc($shared['total_episodes'] ?? '—'); ?></small><?php } ?>
                    <?php if (!empty($shared['episode_global']) || !empty($shared['total_episodes_global'])) { ?><small>Progression globale : <?php echo esc($shared['episode_global'] ?? '—'); ?> / <?php echo esc($shared['total_episodes_global'] ?? '—'); ?></small><?php } ?>
                    <?php if (!empty($shared['description'])) { ?><p><?php echo esc($shared['description']); ?></p><?php } ?>
                    <?php if (!empty($shared['date_sortie'])) { ?><small>Sortie : <?php echo esc($shared['date_sortie']); ?></small><?php } ?>
                    <?php if (!empty($shared['lien']) && preg_match('~^https?://~i', (string) $shared['lien'])) { ?><a href="<?php echo esc($shared['lien']); ?>" target="_blank" rel="noopener noreferrer">Ouvrir le lien</a><?php } ?>
                </div>
            </div>
            <?php if (is_array($shared) && !$mine) { ?>
            <form class="chat-copy-form" method="post" action="<?php echo base_url('messages/cards/'.(int) $message->id.'/duplicate'); ?>">
                <?php echo csrf_field(); ?>
                <button type="submit">Ajouter à ma collection</button>
            </form>
            <?php } ?>
            <?php } ?>
            <time class="chat-time"><?php echo esc(date('d/m/Y H:i', strtotime((string) $message->created_at))); ?></time>
        </article>
        <?php } ?>
        <div id="messages-end"></div>
    </section>

    <?php if (null !== $adminLimit) { ?>
    <div class="chat-admin-limit" id="chat-admin-limit"
        <?php if (!empty($adminLimit['unlockAt'])) { ?>data-unlock-at="<?php echo (int) $adminLimit['unlockAt']; ?>"<?php } ?>>
        <?php if (!empty($adminLimit['unlockAt'])) { ?>
            <strong>Limite atteinte :</strong> 3 messages sur 24 h. Nouvel envoi possible dans
            <span class="chat-admin-limit-countdown" id="chat-admin-countdown">calcul...</span>.
        <?php } else { ?>
            <strong>Contact administration :</strong> <?php echo (int) $adminLimit['sent']; ?>/3 messages envoyés sur les dernières 24 h.
        <?php } ?>
    </div>
    <?php } ?>
    <form class="chat-compose" method="post" action="<?php echo base_url('messages/'.(int) $conversation->id.'/send'); ?>">
        <?php echo csrf_field(); ?>
        <textarea name="body" maxlength="4000" placeholder="Écris ton message..." aria-label="Message" <?php echo !empty($adminLimit['unlockAt']) ? 'disabled' : ''; ?>></textarea>
        <div class="chat-compose-bottom">
            <div class="chat-card-search">
                <input type="search" id="chat-card-search" placeholder="Rechercher une carte par titre..." autocomplete="off" aria-label="Rechercher une carte à partager" <?php echo !empty($adminLimit['unlockAt']) ? 'disabled' : ''; ?>>
                <select name="item_id" id="chat-card-select" aria-label="Partager une carte" <?php echo !empty($adminLimit['unlockAt']) ? 'disabled' : ''; ?>>
                    <option value="0">Ne pas joindre de carte</option>
                    <?php foreach ($shareableItems as $item) { ?>
                        <option value="<?php echo (int) $item->id; ?>"
                            data-image="<?php echo esc((string) ($item->image ?? ''), 'attr'); ?>"
                            data-description="<?php echo esc(mb_substr((string) ($item->description ?? ''), 0, 180), 'attr'); ?>">
                            <?php echo esc($item->titre); ?>
                        </option>
                    <?php } ?>
                </select>
                <div class="chat-card-preview" id="chat-card-preview"></div>
            </div>
            <button type="submit" <?php echo !empty($adminLimit['unlockAt']) ? 'disabled' : ''; ?>>Envoyer</button>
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

    var updatesUrl = <?php echo json_encode(base_url('messages/'.(int) $conversation->id.'/updates')); ?>;
    var currentUserId = <?php echo (int) $currentUserId; ?>;
    var csrfName = <?php echo json_encode(csrf_token()); ?>;
    var csrfHash = <?php echo json_encode(csrf_hash()); ?>;

    function appendText(parent, className, value) {
        var node = document.createElement('div');
        node.className = className;
        node.textContent = value || '';
        parent.appendChild(node);
        return node;
    }

    function appendMessage(message) {
        var article = document.createElement('article');
        article.className = 'chat-message' + (Number(message.sender_id) === <?php echo $currentUserId; ?> ? ' mine' : '');
        article.setAttribute('data-message-id', message.id);
        appendText(article, 'chat-message-author', Number(message.sender_id) === <?php echo $currentUserId; ?> ? 'Vous' : message.sender_username);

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
                    copyForm.action = <?php echo json_encode(base_url('messages/cards/')); ?> + encodeURIComponent(message.id) + '/duplicate';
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
