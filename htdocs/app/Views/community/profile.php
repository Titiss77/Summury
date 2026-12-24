<?php
echo $this->extend('layout');
echo $this->section('content');
?>

<main class="community-profile-page">
    <section class="community-profile-hero">
        <?php if ($avatarUrl) { ?><img class="community-profile-avatar" src="<?php echo esc($avatarUrl); ?>" alt="" loading="lazy"><?php } else { ?><div class="community-profile-avatar community-profile-initial"><?php echo esc(mb_strtoupper(mb_substr($member->username, 0, 1))); ?></div><?php } ?>
        <div class="community-profile-info">
            <h2><?php echo esc($member->username); ?></h2>
            <p>Membre Summury depuis <?php echo esc(date('m/Y', strtotime((string) $member->created_at))); ?></p>
            <div class="community-profile-stats">
                <span><strong><?php echo $followersCount; ?></strong> abonnés</span>
                <span><strong><?php echo $followingCount; ?></strong> abonnements</span>
                <span><strong><?php echo $publicItemsCount; ?></strong> œuvres publiques affichées</span>
            </div>
        </div>
        <?php if (!$isOwnProfile) { ?>
        <div class="community-profile-follow php-css-1vgc6ll">
        <form method="post" action="<?php echo base_url('messages/start/'.(int) $member->id); ?>">
            <?php echo csrf_field(); ?>
            <button type="submit" class="secondary">Envoyer un message</button>
        </form>
        <form method="post" action="<?php echo base_url('community/'.($isFollowing ? 'unfollow' : 'follow').'/'.(int) $member->id); ?>">
            <?php echo csrf_field(); ?>
            <button type="submit" class="<?php echo $isFollowing ? 'secondary' : ''; ?>"><?php echo $isFollowing ? 'Ne plus suivre' : 'Suivre ce membre'; ?></button>
        </form>
        </div>
        <?php } ?>
    </section>

    <h3 class="php-css-4y4qie">Collection publique</h3>
    <?php if (!empty($publicItems)) { ?>
    <div class="community-profile-grid">
        <?php foreach ($publicItems as $item) { ?>
        <article class="community-profile-item">
            <?php if (!empty($item->image)) { ?><img src="<?php echo esc($item->image); ?>" alt="" loading="lazy"><?php } else { ?><div class="community-profile-item-placeholder"></div><?php } ?>
            <div class="community-profile-item-body">
                <strong><?php echo esc($item->titre); ?></strong>
                <small><?php echo esc($item->division_nom ?? 'Collection'); ?> · <?php echo esc($item->status ?? ''); ?></small>
            </div>
        </article>
        <?php } ?>
    </div>
    <?php } else { ?><div class="community-profile-empty">Ce membre n'a pas encore d'œuvre publique.</div><?php } ?>
</main>
<?php echo $this->endSection(); ?>
