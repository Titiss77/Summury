<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\\Database\\BaseConnection;
use Config\\Database;
use RuntimeException;

final class AtomicRateLimiter
{
    public function isExceeded(string $key, int $limit, int $windowSeconds, ?int $now = null): bool
    {
        if ($limit < 1 || $windowSeconds < 1 || $key === '') {
            throw new RuntimeException('Paramètres de limitation invalides.');
        }

        $db = db_connect();
        $this->ensureTableExists($db);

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

    /**
     * Creates the rate-limit table on first use when a production deployment
     * has not run CLI migrations yet. CREATE TABLE IF NOT EXISTS makes this
     * safe when two first requests arrive concurrently.
     */
    private function ensureTableExists(\\CodeIgniter\\Database\\BaseConnection $db): void
    {
        $table = $db->prefixTable('security_rate_limits');

        if ($db->tableExists($table, false)) {
            return;
        }

        $forge = \\Config\\Database::forge($db);
        $forge->addField([
            'bucket_key' => [
                'type' => 'VARCHAR',
                'constraint' => 128,
                'null' => false,
            ],
            'window_started_at' => [
                'type' => 'BIGINT',
                'constraint' => 20,
                'unsigned' => true,
                'null' => false,
            ],
            'attempts' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
                'null' => false,
                'default' => 0,
            ],
        ]);
        $forge->addKey('bucket_key', true);
        $forge->addKey('window_started_at', false, false, 'idx_security_rate_limits_window');
        $forge->createTable('security_rate_limits', true);

        if (!$db->tableExists($table, false)) {
            throw new RuntimeException('Impossible de créer la table security_rate_limits. Vérifiez les droits SQL du compte de production.');
        }
    }
}
