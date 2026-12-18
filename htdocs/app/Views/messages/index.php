<?php
echo $this->extend('layout');
echo $this->section('content');
?>
<style>
.messages-page{max-width:1050px;margin:0 auto 3rem;padding:1.2rem 0 2rem;color:var(--text-main)}
.messages-heading{display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1.2rem}
.messages-heading h1{font-size:1.8rem;font-weight:850;margin:0}
.messages-panel{background:var(--bg-card);border:1px solid var(--border-color);border-radius:var(--radius-lg);overflow:hidden}
.messages-row{display:flex;align-items:center;gap:.9rem;padding:1rem 1.2rem;border-bottom:1px solid var(--border-color);text-decoration:none;color:var(--text-main);transition:background .15s}
.messages-row:last-child{border-bottom:0}
.messages-row:hover{background:var(--bg-body)}
.messages-avatar{width:48px;height:48px;border-radius:50%;object-fit:cover;background:var(--bg-body);flex-shrink:0}
.messages-avatar-fallback{display:grid;place-items:center;color:var(--primary);font-weight:850;background:var(--primary-light)}
.messages-row-main{min-width:0;flex:1}
.messages-row-main strong{display:block;font-weight:800}
.messages-row-preview{display:block;color:var(--text-muted);font-size:.84rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:.2rem}
.messages-row-meta{text-align:right;color:var(--text-muted);font-size:.72rem;white-space:nowrap}
.messages-unread{display:inline-grid;place-items:center;min-width:21px;height:21px;padding:0 .35rem;margin-top:.3rem;border-radius:20px;background:var(--primary);color:var(--bg-body);font-weight:850}
.messages-empty{padding:2rem;text-align:center;color:var(--text-muted)}
.messages-warning{padding:1rem 1.2rem;background:var(--bg-body);border-bottom:1px solid var(--border-color);color:var(--text-muted);font-size:.88rem}
@media(max-width:600px){.messages-page{padding:.5rem .2rem 2rem}.messages-heading h1{font-size:1.45rem}.messages-row{padding:.85rem}.messages-row-meta{font-size:.65rem}}
</style>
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
