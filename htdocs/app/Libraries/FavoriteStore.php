<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

class FavoriteStore
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @return list<int>
     */
    public function getForUser(int $userId): array
    {
        if ($userId < 1 || !$this->db->tableExists('user_favorites')) {
            return [];
        }

        $rows = $this->db->table('user_favorites')
            ->select('item_id')
            ->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray()
        ;

        return array_values(array_map(
            static fn (array $row): int => (int) $row['item_id'],
            $rows,
        ));
    }

    /**
     * Définit l'état du favori. La contrainte unique protège aussi des doublons concurrents.
     */
    public function setForUser(int $userId, int $itemId, bool $favorite): bool
    {
        if ($userId < 1 || $itemId < 1 || !$this->db->tableExists('user_favorites')) {
            return false;
        }

        $builder = $this->db->table('user_favorites')
            ->where('user_id', $userId)
            ->where('item_id', $itemId)
        ;

        if (!$favorite) {
            return false !== $builder->delete();
        }

        if ($this->db->table('user_favorites')
            ->where('user_id', $userId)
            ->where('item_id', $itemId)
            ->countAllResults() > 0) {
            return true;
        }

        try {
            $inserted = $this->db->table('user_favorites')->insert([
                'user_id' => $userId,
                'item_id' => $itemId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\\Throwable $exception) {
            // Une insertion concurrente peut violer la clé primaire composite.
            $inserted = false;
        }

        if ($inserted) {
            return true;
        }

        return $this->db->table('user_favorites')
            ->where('user_id', $userId)
            ->where('item_id', $itemId)
            ->countAllResults() > 0;
    }
}
