<?php
echo $this->extend('layout');
echo $this->section('content');
?>
<style>
.community-profile-page{max-width:1100px;margin:0 auto 3rem;padding:1rem 0 2rem;color:var(--text-main)}
.community-profile-hero{display:flex;align-items:center;gap:1.2rem;padding:1.5rem;background:var(--bg-card);border:1px solid var(--border-color);border-radius:var(--radius-lg);margin-bottom:1.5rem}
.community-profile-avatar{width:84px;height:84px;border-radius:50%;object-fit:cover;background:var(--bg-body);flex-shrink:0}
.community-profile-initial{display:grid;place-items:center;color:var(--primary);font-size:2rem;font-weight:850;background:var(--primary-light)}
.community-profile-info{min-width:0;flex:1}
.community-profile-info h2{margin:0;font-size:1.7rem;font-weight:850}
.community-profile-info p{margin:.35rem 0 0;color:var(--text-muted);font-size:.85rem}
.community-profile-stats{display:flex;gap:1.2rem;flex-wrap:wrap;margin-top:.8rem;color:var(--text-muted);font-size:.82rem}
.community-profile-stats strong{color:var(--text-main)}
.community-profile-follow{margin-left:auto}
.community-profile-follow button{border:0;border-radius:var(--radius-md);padding:.75rem 1rem;background:var(--primary);color:var(--bg-body);font-weight:800;cursor:pointer}
.community-profile-follow button.secondary{background:var(--bg-body);color:var(--text-main);border:1px solid var(--border-color)}
.community-profile-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem}
.community-profile-item{overflow:hidden;background:var(--bg-card);border:1px solid var(--border-color);border-radius:var(--radius-lg)}
.community-profile-item img{display:block;width:100%;height:190px;object-fit:cover;background:var(--bg-body)}
.community-profile-item-body{padding:.8rem}
.community-profile-item-body strong{display:block;font-size:.9rem;line-height:1.3}
.community-profile-item-body small{display:block;color:var(--text-muted);margin-top:.35rem}
.community-profile-empty{padding:1.5rem;border:1px dashed var(--border-color);border-radius:var(--radius-md);color:var(--text-muted);text-align:center}
@media(max-width:850px){.community-profile-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:600px){.community-profile-page{padding:.5rem .2rem 2rem}.community-profile-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.community-profile-hero{align-items:flex-start;flex-wrap:wrap}.community-profile-follow{margin-left:0;width:100%}.community-profile-follow button{width:100%}.community-profile-item img{height:150px}}
</style>
<main class="community-profile-page">
    <section class="community-profile-hero">
        <?php if ($avatarUrl) : ?><img class="community-profile-avatar" src="<?= esc($avatarUrl) ?>" alt="" loading="lazy"><?php else : ?><div class="community-profile-avatar community-profile-initial"><?= esc(mb_strtoupper(mb_substr($member->username, 0, 1))) ?></div><?php endif; ?>
        <div class="community-profile-info">
            <h2><?= esc($member->username) ?></h2>
            <p>Membre Summury depuis <?= esc(date('m/Y', strtotime((string) $member->created_at))) ?></p>
            <div class="community-profile-stats">
                <span><strong><?= $followersCount ?></strong> abonnés</span>
                <span><strong><?= $followingCount ?></strong> abonnements</span>
                <span><strong><?= $publicItemsCount ?></strong> œuvres publiques affichées</span>
            </div>
        </div>
        <?php if (!$isOwnProfile) : ?>
        <div class="community-profile-follow" style="display:flex;gap:.5rem;flex-wrap:wrap">
        <form method="post" action="<?= base_url('messages/start/' . (int) $member->id) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="secondary">Envoyer un message</button>
        </form>
        <form method="post" action="<?= base_url('community/' . ($isFollowing ? 'unfollow' : 'follow') . '/' . (int) $member->id) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="<?= $isFollowing ? 'secondary' : '' ?>"><?= $isFollowing ? 'Ne plus suivre' : 'Suivre ce membre' ?></button>
        </form>
        </div>
        <?php endif; ?>
    </section>

    <h3 style="font-size:1.2rem;font-weight:800;margin:0 0 1rem">Collection publique</h3>
    <?php if (!empty($publicItems)) : ?>
    <div class="community-profile-grid">
        <?php foreach ($publicItems as $item) : ?>
        <article class="community-profile-item">
            <?php if (!empty($item->image)) : ?><img src="<?= esc($item->image) ?>" alt="" loading="lazy"><?php else : ?><div class="community-profile-item-placeholder"></div><?php endif; ?>
            <div class="community-profile-item-body">
                <strong><?= esc($item->titre) ?></strong>
                <small><?= esc($item->division_nom ?? 'Collection') ?> · <?= esc($item->status ?? '') ?></small>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <?php else : ?><div class="community-profile-empty">Ce membre n'a pas encore d'œuvre publique.</div><?php endif; ?>
</main>
<?php echo $this->endSection(); ?>
