<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\AvatarCatalog;
use CodeIgniter\Exceptions\PageNotFoundException;

class CommunityController extends BaseController
{
    public function index()
    {
        $userId = (int) auth()->id();
        $search = trim((string) $this->request->getGet('q'));
        $db = db_connect();

        $builder = $db->table('users u')
            ->select('u.id, u.username, u.avatar, u.created_at')
            ->select('(SELECT COUNT(*) FROM community_follows cf WHERE cf.followed_id = u.id) AS followers_count', false)
            ->select('(SELECT COUNT(*) FROM community_follows cf WHERE cf.follower_id = u.id) AS following_count', false)
            ->select('(SELECT COUNT(*) FROM item i WHERE i.id_user = u.id AND i.is_public = 1 AND i.deleted_at IS NULL AND i.id_division != 12) AS public_items_count', false)
            ->where('u.id !=', $userId)
            ->where('u.deleted_at IS NULL', null, false)
        ;

        if ('' !== $search) {
            $builder->like('u.username', $search);
        }

        $members = $builder->orderBy('followers_count', 'DESC')
            ->orderBy('u.created_at', 'DESC')
            ->limit(40)
            ->get()
            ->getResult()
        ;

        $followingRows = $db->table('community_follows')
            ->select('followed_id')
            ->where('follower_id', $userId)
            ->get()
            ->getResultArray()
        ;
        $followingIds = array_map(static fn (array $row): int => (int) $row['followed_id'], $followingRows);

        $activity = $db->table('item i')
            ->select('i.id, i.titre, i.image, i.status, i.episode, i.total_episodes, i.saison, i.total_saisons, i.updated_at, u.id AS user_id, u.username, u.avatar, d.nom AS division_nom')
            ->join('community_follows cf', 'cf.followed_id = i.id_user')
            ->join('users u', 'u.id = i.id_user')
            ->join('division d', 'd.id = i.id_division', 'left')
            ->where('cf.follower_id', $userId)
            ->where('i.is_public', 1)
            ->where('i.deleted_at IS NULL', null, false)
            ->where('i.id_division !=', 12)
            ->orderBy('i.updated_at', 'DESC')
            ->limit(30)
            ->get()
            ->getResult()
        ;

        $avatarUrls = [];
        foreach ($members as $member) {
            $avatarUrls[(int) $member->id] = AvatarCatalog::getUrlById($member->avatar ?? null);
        }
        foreach ($activity as $entry) {
            $avatarUrls[(int) $entry->user_id] = AvatarCatalog::getUrlById($entry->avatar ?? null);
        }

        return view('community/index', [
            'members' => $members,
            'activity' => $activity,
            'followingIds' => $followingIds,
            'avatarUrls' => $avatarUrls,
            'search' => $search,
            'communityCounts' => [
                'members' => (int) $db->table('users')->where('deleted_at IS NULL', null, false)->countAllResults(),
                'following' => count($followingIds),
            ],
        ]);
    }

    public function profile(string $userId)
    {
        $userId = (int) $userId;
        $currentUserId = (int) auth()->id();
        $db = db_connect();

        $member = $db->table('users')
            ->select('id, username, avatar, created_at')
            ->where('id', $userId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRow()
        ;

        if (!$member) {
            throw PageNotFoundException::forPageNotFound('Ce membre est introuvable.');
        }

        $publicItems = $db->table('item i')
            ->select('i.id, i.titre, i.image, i.status, i.episode, i.total_episodes, i.saison, i.total_saisons, i.updated_at, d.nom AS division_nom')
            ->join('division d', 'd.id = i.id_division', 'left')
            ->where('i.id_user', $userId)
            ->where('i.is_public', 1)
            ->where('i.deleted_at IS NULL', null, false)
            ->where('i.id_division !=', 12)
            ->orderBy('i.updated_at', 'DESC')
            ->limit(60)
            ->get()
            ->getResult()
        ;

        $publicItemsCount = (int) $db->table('item')
            ->where('id_user', $userId)
            ->where('is_public', 1)
            ->where('deleted_at IS NULL', null, false)
            ->where('id_division !=', 12)
            ->countAllResults()
        ;

        $isFollowing = $currentUserId !== $userId && $db->table('community_follows')
            ->where('follower_id', $currentUserId)
            ->where('followed_id', $userId)
            ->countAllResults() > 0
        ;

        return view('community/profile', [
            'member' => $member,
            'publicItems' => $publicItems,
            'isFollowing' => $isFollowing,
            'isOwnProfile' => $currentUserId === $userId,
            'followersCount' => (int) $db->table('community_follows')->where('followed_id', $userId)->countAllResults(),
            'followingCount' => (int) $db->table('community_follows')->where('follower_id', $userId)->countAllResults(),
            'publicItemsCount' => $publicItemsCount,
            'avatarUrl' => AvatarCatalog::getUrlById($member->avatar ?? null),
        ]);
    }

    public function follow(string $userId)
    {
        $userId = (int) $userId;
        $currentUserId = (int) auth()->id();
        if ($currentUserId === $userId) {
            return redirect()->back()->with('error', 'Vous ne pouvez pas vous suivre vous-même.');
        }

        $db = db_connect();
        $targetExists = $db->table('users')
            ->where('id', $userId)
            ->where('deleted_at IS NULL', null, false)
            ->countAllResults() > 0
        ;

        if (!$targetExists) {
            throw PageNotFoundException::forPageNotFound();
        }

        $alreadyFollowing = $db->table('community_follows')
            ->where('follower_id', $currentUserId)
            ->where('followed_id', $userId)
            ->countAllResults() > 0
        ;

        if (!$alreadyFollowing) {
            $inserted = $db->table('community_follows')->insert([
                'follower_id' => $currentUserId,
                'followed_id' => $userId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            if (!$inserted) {
                $error = $db->error();
                // Une requête concurrente peut avoir créé la relation après le SELECT.
                $nowFollowing = $db->table('community_follows')
                    ->where('follower_id', $currentUserId)
                    ->where('followed_id', $userId)
                    ->countAllResults() > 0
                ;

                if (!$nowFollowing) {
                    log_message('error', '[Community] Échec abonnement {follower}->{followed}: {message}', [
                        'follower' => $currentUserId,
                        'followed' => $userId,
                        'message' => $error['message'] ?? 'Erreur SQL inconnue',
                    ]);

                    return redirect()->back()->with('error', 'Impossible de suivre ce membre. Réessayez.');
                }
            }
        }

        return redirect()->back()->with('message', 'Vous suivez maintenant ce membre.');
    }

    public function unfollow(string $userId)
    {
        $userId = (int) $userId;

        db_connect()->table('community_follows')
            ->where('follower_id', (int) auth()->id())
            ->where('followed_id', $userId)
            ->delete()
        ;

        return redirect()->back()->with('message', 'Vous ne suivez plus ce membre.');
    }
}
