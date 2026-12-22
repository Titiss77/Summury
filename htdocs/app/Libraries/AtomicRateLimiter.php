<?php

declare(strict_types=1);

namespace App\Libraries;

use RuntimeException;

final class AtomicRateLimiter
{
    public function isExceeded(string $key, int $limit, int $windowSeconds, ?int $now = null): bool
    {
        if ($limit < 1 || $windowSeconds < 1 || $key === '') {
            throw new RuntimeException('Paramètres de limitation invalides.');
        }

        $db = db_connect();
        if (!$db->tableExists($db->prefixTable('security_rate_limits'), false)) {
            throw new RuntimeException('La migration security_rate_limits doit être exécutée.');
        }

        $now ??= time();
        $windowStart = intdiv($now, $windowSeconds) * $windowSeconds;

        $table = $db->prefixTable('security_rate_limits');

        if ($db->DBDriver === 'MySQLi') {
            $db->query(
                "INSERT INTO {$table} (bucket_key, window_started_at, attempts)
                 VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE
                    attempts = IF(window_started_at = VALUES(window_started_at), attempts + 1, 1),
                    window_started_at = VALUES(window_started_at)",
                [$key, $windowStart]
            );
        } elseif ($db->DBDriver === 'SQLite3') {
            $db->query(
                "INSERT INTO {$table} (bucket_key, window_started_at, attempts)
                 VALUES (?, ?, 1)
                 ON CONFLICT(bucket_key) DO UPDATE SET
                    attempts = CASE
                        WHEN {$table}.window_started_at = excluded.window_started_at
                        THEN {$table}.attempts + 1
                        ELSE 1
                    END,
                    window_started_at = excluded.window_started_at",
                [$key, $windowStart]
            );
        } else {
            throw new RuntimeException('Pilote SQL non pris en charge pour le rate limiting atomique.');
        }

        $row = $db->table('security_rate_limits')
            ->select('attempts')
            ->where('bucket_key', $key)
            ->get()
            ->getRowArray();

        if (!is_array($row) || !isset($row['attempts'])) {
            throw new RuntimeException('Impossible de lire le compteur de limitation.');
        }

        // Nettoyage borné des fenêtres expirées pour éviter une croissance infinie.
        $db->table('security_rate_limits')
            ->where('window_started_at <', $now - 86400)
            ->delete();

        return (int) $row['attempts'] > $limit;
    }
}
