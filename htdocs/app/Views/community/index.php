<?php
echo $this->extend('layout');
echo $this->section('content');
?>
<style>
.community-page{max-width:1180px;margin:0 auto 3rem;padding:1rem 0 2rem;color:var(--text-main)}
.community-hero{padding:clamp(1.5rem,4vw,2.5rem);border:1px solid var(--border-color);border-radius:var(--radius-lg);background:linear-gradient(125deg,var(--primary-light),var(--bg-card) 70%);margin-bottom:1.5rem}
.community-hero p{color:var(--text-muted);max-width:650px;margin:.45rem 0 0;line-height:1.6}
.community-hero h2{font-size:clamp(1.7rem,4vw,2.4rem);font-weight:850;letter-spacing:-.04em;margin:0}
.community-search{display:flex;gap:.6rem;margin-top:1.2rem;max-width:560px}
.community-search input{flex:1;min-width:0;padding:.75rem .9rem;border:1px solid var(--border-color);border-radius:var(--radius-md);background:var(--bg-card);color:var(--text-main)}
.community-search button,.community-follow-btn{border:0;border-radius:var(--radius-md);background:var(--primary);color:var(--bg-body);padding:.7rem 1rem;font-weight:750;cursor:pointer}
.community-grid{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(280px,.7fr);gap:1.2rem}
.community-panel{background:var(--bg-card);border:1px solid var(--border-color);border-radius:var(--radius-lg);padding:1.1rem;min-width:0}
.community-panel h3{font-size:1.12rem;font-weight:800;margin:0 0 .9rem}
.community-members{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.75rem}
.community-member{display:flex;gap:.75rem;align-items:center;padding:.85rem;border:1px solid var(--border-color);border-radius:var(--radius-md);min-width:0}
.community-avatar{width:44px;height:44px;border-radius:50%;object-fit:cover;background:var(--bg-body);flex-shrink:0}
.community-avatar-fallback{display:grid;place-items:center;font-weight:800;color:var(--primary);background:var(--primary-light)}
.community-member-info{min-width:0;flex:1}
.community-member-info a{font-weight:800;color:var(--text-main);text-decoration:none}
.community-member-info small{display:block;color:var(--text-muted);font-size:.75rem;margin-top:.2rem}
.community-follow-btn{padding:.48rem .7rem;font-size:.75rem;white-space:nowrap}
.community-follow-btn.secondary{background:var(--bg-body);border:1px solid var(--border-color);color:var(--text-main)}
.community-activity{display:flex;gap:.75rem;padding:.8rem 0;border-bottom:1px solid var(--border-color)}
.community-activity:last-child{border-bottom:0}
.community-activity img{width:54px;height:76px;object-fit:cover;border-radius:7px;flex-shrink:0;background:var(--bg-body)}
.community-activity-body{min-width:0;flex:1}
.community-activity-body p{margin:0 0 .3rem;font-size:.85rem;line-height:1.45}
.community-activity-body a{font-weight:800;color:var(--text-main);text-decoration:none}
.community-activity-meta{font-size:.74rem;color:var(--text-muted)}
.community-empty{padding:1.2rem;text-align:center;border:1px dashed var(--border-color);border-radius:var(--radius-md);color:var(--text-muted);font-size:.88rem}
.community-flash{margin-bottom:1rem}
@media(max-width:850px){.community-grid{grid-template-columns:1fr}}
@media(max-width:600px){.community-page{padding:.5rem .2rem 2rem}.community-members{grid-template-columns:1fr}.community-search{flex-wrap:wrap}.community-search button{flex:0 0 auto}}
</style>

<main class="community-page">
    <section class="community-hero">
        <h2>La communauté Summury</h2>
        <p>Découvrez les membres, explorez leurs collections publiques et suivez leurs dernières activités pour trouver de nouvelles œuvres.</p>
        <form class="community-search" method="get" action="<?= base_url('community') ?>">
            <input type="search" name="q" value="<?= esc($search) ?>" placeholder="Rechercher un membre..." aria-label="Rechercher un membre">
            <button type="submit">Rechercher</button>
        </form>
    </section>

    <?php if (session()->has('message')) : ?><div class="alert alert-success community-flash"><?= esc(session('message')) ?></div><?php endif; ?>
    <?php if (session()->has('error')) : ?><div class="alert alert-danger community-flash"><?= esc(session('error')) ?></div><?php endif; ?>

    <div class="community-grid">
        <section class="community-panel">
            <h3><?= $search !== '' ? 'Résultats de recherche' : 'Membres à découvrir' ?></h3>
            <?php if (!empty($members)) : ?>
            <div class="community-members">
                <?php foreach ($members as $member) :
                    $isFollowing = in_array((int) $member->id, $followingIds, true);
                    $avatar = $avatarUrls[(int) $member->id] ?? null;
                ?>
                <article class="community-member">
                    <?php if ($avatar) : ?>
                        <img class="community-avatar" src="<?= esc($avatar) ?>" alt="" loading="lazy">
                    <?php else : ?>
                        <span class="community-avatar community-avatar-fallback"><?= esc(mb_strtoupper(mb_substr($member->username, 0, 1))) ?></span>
                    <?php endif; ?>
                    <div class="community-member-info">
                        <a href="<?= base_url('community/u/' . (int) $member->id) ?>"><?= esc($member->username) ?></a>
                        <small><?= (int) $member->public_items_count ?> œuvre(s) publique(s) · <?= (int) $member->followers_count ?> abonné(s)</small>
                    </div>
                    <form method="post" action="<?= base_url('community/' . ($isFollowing ? 'unfollow' : 'follow') . '/' . (int) $member->id) ?>">
                        <?= csrf_field() ?>
                        <button class="community-follow-btn <?= $isFollowing ? 'secondary' : '' ?>" type="submit"><?= $isFollowing ? 'Suivi' : 'Suivre' ?></button>
                    </form>
                </article>
                <?php endforeach; ?>
            </div>
            <?php else : ?>
                <div class="community-empty"><?= $search !== '' ? 'Aucun membre ne correspond à cette recherche.' : 'Aucun autre membre à afficher pour le moment.' ?></div>
            <?php endif; ?>
        </section>

        <section class="community-panel">
            <h3>Activité des membres suivis</h3>
            <?php if (!empty($activity)) : ?>
                <?php foreach ($activity as $entry) : ?>
                <article class="community-activity">
                    <?php if (!empty($entry->image)) : ?><img src="<?= esc($entry->image) ?>" alt="" loading="lazy"><?php else : ?><div class="community-avatar community-avatar-fallback">▧</div><?php endif; ?>
                    <div class="community-activity-body">
                        <p><a href="<?= base_url('community/u/' . (int) $entry->user_id) ?>"><?= esc($entry->username) ?></a> suit <strong><?= esc($entry->titre) ?></strong>.</p>
                        <div class="community-activity-meta"><?= esc($entry->division_nom ?? 'Collection') ?> · <?= esc(date('d/m/Y', strtotime($entry->updated_at))) ?></div>
                    </div>
                </article>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="community-empty">Votre fil est vide. Suivez des membres pour retrouver ici leurs dernières mises à jour publiques.</div>
            <?php endif; ?>
        </section>
    </div>
</main>
<?php echo $this->endSection(); ?>
