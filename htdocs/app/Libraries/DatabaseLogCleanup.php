<?php

declare(strict_types=1);

namespace App\Libraries;

use App\Models\CronLogModel;

/**
 * Nettoyage périodique des journaux applicatifs en base de données.
 *
 * Le déclenchement est opportuniste : une requête PHP lance le nettoyage
 * au maximum une fois par jour. Aucun cron système n'est nécessaire.
 */
class DatabaseLogCleanup
{
    private const CACHE_KEY = 'database_log_cleanup_last_run';
    private const RUN_INTERVAL_SECONDS = 86400;

    // Durées de conservation.
    private const AUDIT_RETENTION_DAYS = 180;
    private const REJECTED_REPORT_RETENTION_DAYS = 30;

    // Limite le temps d'exécution sur les hébergements mutualisés.
    private const BATCH_SIZE = 1000;
    private const MAX_BATCHES_PER_TABLE = 5;

    /**
     * Exécute le nettoyage au maximum une fois par jour.
     *
     * @return array{audit_logs:int, cron_logs:int, skipped?:bool}
     */
    public static function runOnceDaily(): array
    {
        $cache = null;

        try {
            $cache = service('cache');
            if ($cache->get(self::CACHE_KEY)) {
                return ['audit_logs' => 0, 'cron_logs' => 0, 'skipped' => true];
            }

            $db = db_connect();

            $auditDeleted = self::deleteOldRows(
                $db,
                'audit_logs',
                'created_at',
                date('Y-m-d H:i:s', time() - (self::AUDIT_RETENTION_DAYS * 86400))
            );

            // Seuls les signalements rejetés sont historiques.
            // Les signalements en attente et les liens confirmés comme morts
            // sont conservés car ils pilotent encore l'interface et les alertes.
            $cronDeleted = self::deleteOldRows(
                $db,
                'cron_logs',
                'last_run',
                date('Y-m-d H:i:s', time() - (self::REJECTED_REPORT_RETENTION_DAYS * 86400)),
                'task_name',
                CronLogModel::TASK_REJECTED_USER_REPORT
            );

            $cache->save(self::CACHE_KEY, time(), self::RUN_INTERVAL_SECONDS);

            if ($auditDeleted > 0 || $cronDeleted > 0) {
                log_message(
                    'info',
                    'Nettoyage automatique des journaux : {audit} audit(s), {cron} signalement(s) rejeté(s) supprimé(s).',
                    ['audit' => $auditDeleted, 'cron' => $cronDeleted]
                );
            }

            return ['audit_logs' => $auditDeleted, 'cron_logs' => $cronDeleted];
        } catch (\Throwable $e) {
            // Évite de relancer une opération défaillante à chaque requête.
            if (null !== $cache) {
                $cache->save(self::CACHE_KEY, time(), 3600);
            }
            log_message('error', 'Échec du nettoyage automatique des journaux : {message}', [
                'message' => $e->getMessage(),
            ]);

            return ['audit_logs' => 0, 'cron_logs' => 0];
        }
    }

    /**
     * Supprime un nombre limité de lignes anciennes pour éviter les requêtes
     * DELETE trop volumineuses sur les bases des hébergements mutualisés.
     *
     * @param mixed $db
     */
    private static function deleteOldRows(
        $db,
        string $table,
        string $dateColumn,
        string $cutoff,
        ?string $filterColumn = null,
        ?string $filterValue = null
    ): int {
        if (!$db->tableExists($table)) {
            return 0;
        }

        $deleted = 0;

        for ($batch = 0; $batch < self::MAX_BATCHES_PER_TABLE; ++$batch) {
            $builder = $db->table($table)
                ->select('id')
                ->where($dateColumn.' <', $cutoff)
                ->orderBy('id', 'ASC')
                ->limit(self::BATCH_SIZE)
            ;

            if (null !== $filterColumn && null !== $filterValue) {
                $builder->where($filterColumn, $filterValue);
            }

            $rows = $builder->get()->getResultArray();
            if ([] === $rows) {
                break;
            }

            $ids = array_column($rows, 'id');
            $delete = $db->table($table)->whereIn('id', $ids);

            if (null !== $filterColumn && null !== $filterValue) {
                $delete->where($filterColumn, $filterValue);
            }

            $delete->delete();
            $deleted += count($ids);
        }

        return $deleted;
    }
}
