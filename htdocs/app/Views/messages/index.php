<?php
echo $this->extend('layout');
echo $this->section('content');
?>

<main class="messages-page">
    <div class="messages-heading"><h1>Messagerie</h1><a class="btn" href="<?= base_url('community') ?>">Trouver un membre</a></div>
    <section class="messages-panel">
        <?php if (!empty($messagingUnavailable)) : ?>
            <div class="messages-warning">La messagerie n’est pas encore initialisée. La migration de la base de données doit être exécutée.</div>
        <?php elseif (!empty($messagingError)) : ?>
            <div class="messages-warning">Impossible de charger les conversations pour le moment. Consulte les journaux de l’application.</div>
        <?php endif; ?>
        <?php if (!empty(session('error'))) : ?>
            <div class="messages-warning"><?= esc(session('error')) ?></div>
        <?php endif; ?>
        <?php if (!empty($conversations)) : ?>
            <?php foreach ($conversations as $conversation) : ?>
            <a class="messages-row" href="<?= base_url('messages/' . (int) $conversation->id) ?>">
                <?php if (!empty($conversation->avatar_url)) : ?>
                    <img class="messages-avatar" src="<?= esc($conversation->avatar_url) ?>" alt="" loading="lazy">
                <?php else : ?>
                    <span class="messages-avatar messages-avatar-fallback"><?= esc(mb_strtoupper(mb_substr($conversation->other_username, 0, 1))) ?></span>
                <?php endif; ?>
                <span class="messages-row-main">
                    <strong><?= esc($conversation->other_username) ?></strong>
                    <span class="messages-row-preview"><?= esc($conversation->preview !== '' ? $conversation->preview : 'Aucun message') ?></span>
                </span>
                <span class="messages-row-meta">
                    <?php $activityAt = $conversation->last_message_at ?: ($conversation->conversation_updated_at ?? null); ?>
                    <?= !empty($activityAt) ? esc(date('d/m/Y H:i', strtotime($activityAt))) : 'Nouvelle' ?>
                    <?php if ((int) $conversation->unread_count > 0) : ?><span class="messages-unread"><?= (int) $conversation->unread_count ?></span><?php endif; ?>
                </span>
            </a>
            <?php endforeach; ?>
        <?php else : ?>
            <div class="messages-empty">Aucune conversation pour le moment. Ouvre le profil d’un membre dans la communauté pour démarrer une discussion.</div>
        <?php endif; ?>
    </section>
</main>
<?php echo $this->endSection(); ?>
