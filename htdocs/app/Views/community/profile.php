<?php
echo $this->extend('layout');
echo $this->section('content');
?>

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
        <div class="community-profile-follow php-css-1vgc6ll">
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

    <h3 class="php-css-4y4qie">Collection publique</h3>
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
