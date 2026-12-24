<?php
echo $this->extend('layout');
echo $this->section('content');
?>


<main class="community-page">
    <section class="community-hero">
        <h2>La communauté Summury</h2>
        <p>Découvrez les membres, explorez leurs collections publiques et suivez leurs dernières activités pour trouver de nouvelles œuvres.</p>
        <form class="community-search" method="get" action="<?php echo base_url('community'); ?>">
            <input type="search" name="q" value="<?php echo esc($search); ?>" placeholder="Rechercher un membre..." aria-label="Rechercher un membre">
            <button type="submit">Rechercher</button>
        </form>
    </section>

    <?php if (session()->has('message')) { ?><div class="alert alert-success community-flash"><?php echo esc(session('message')); ?></div><?php } ?>
    <?php if (session()->has('error')) { ?><div class="alert alert-danger community-flash"><?php echo esc(session('error')); ?></div><?php } ?>

    <div class="community-grid">
        <section class="community-panel">
            <h3><?php echo '' !== $search ? 'Résultats de recherche' : 'Membres à découvrir'; ?></h3>
            <?php if (!empty($members)) { ?>
            <div class="community-members">
                <?php foreach ($members as $member) {
                    $isFollowing = in_array((int) $member->id, $followingIds, true);
                    $avatar = $avatarUrls[(int) $member->id] ?? null;
                    ?>
                <article class="community-member">
                    <?php if ($avatar) { ?>
                        <img class="community-avatar" src="<?php echo esc($avatar); ?>" alt="" loading="lazy">
                    <?php } else { ?>
                        <span class="community-avatar community-avatar-fallback"><?php echo esc(mb_strtoupper(mb_substr($member->username, 0, 1))); ?></span>
                    <?php } ?>
                    <div class="community-member-info">
                        <a href="<?php echo base_url('community/u/'.(int) $member->id); ?>"><?php echo esc($member->username); ?></a>
                        <small><?php echo (int) $member->public_items_count; ?> œuvre(s) publique(s) · <?php echo (int) $member->followers_count; ?> abonné(s)</small>
                    </div>
                    <form method="post" action="<?php echo base_url('community/'.($isFollowing ? 'unfollow' : 'follow').'/'.(int) $member->id); ?>">
                        <?php echo csrf_field(); ?>
                        <button class="community-follow-btn <?php echo $isFollowing ? 'secondary' : ''; ?>" type="submit"><?php echo $isFollowing ? 'Suivi' : 'Suivre'; ?></button>
                    </form>
                </article>
                <?php } ?>
            </div>
            <?php } else { ?>
                <div class="community-empty"><?php echo '' !== $search ? 'Aucun membre ne correspond à cette recherche.' : 'Aucun autre membre à afficher pour le moment.'; ?></div>
            <?php } ?>
        </section>

        <section class="community-panel">
            <h3>Activité des membres suivis</h3>
            <?php if (!empty($activity)) { ?>
                <?php foreach ($activity as $entry) { ?>
                <article class="community-activity">
                    <?php if (!empty($entry->image)) { ?><img src="<?php echo esc($entry->image); ?>" alt="" loading="lazy"><?php } else { ?><div class="community-avatar community-avatar-fallback">▧</div><?php } ?>
                    <div class="community-activity-body">
                        <p><a href="<?php echo base_url('community/u/'.(int) $entry->user_id); ?>"><?php echo esc($entry->username); ?></a> suit <strong><?php echo esc($entry->titre); ?></strong>.</p>
                        <div class="community-activity-meta"><?php echo esc($entry->division_nom ?? 'Collection'); ?> · <?php echo esc(date('d/m/Y', strtotime($entry->updated_at))); ?></div>
                    </div>
                </article>
                <?php } ?>
            <?php } else { ?>
                <div class="community-empty">Votre fil est vide. Suivez des membres pour retrouver ici leurs dernières mises à jour publiques.</div>
            <?php } ?>
        </section>
    </div>
</main>
<?php echo $this->endSection(); ?>
