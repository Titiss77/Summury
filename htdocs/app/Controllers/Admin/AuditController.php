<?php

declare(strict_types=1);

namespace App\\Controllers\\Admin;

use App\\Controllers\\BaseController;
use App\\Models\\AuditLogModel;

class AuditController extends BaseController
{
    /**
     * Affiche le journal d'audit et les contrôles de maintenance non destructifs.
     */
    public function index()
    {
        $auditModel = new AuditLogModel();
        $db = db_connect();

        // Les contrôles sont volontairement en lecture seule : aucune carte n'est modifiée.
        $maintenanceStats = $db->query(
            "SELECT
                COUNT(*) AS total_items,
                SUM(CASE WHEN lien IS NULL OR lien = '' THEN 1 ELSE 0 END) AS missing_links
             FROM item
             WHERE deleted_at IS NULL"
        )->getRowArray() ?? [];

        $duplicateLinks = $db->query(
            "SELECT lien, COUNT(*) AS occurrences
             FROM item
             WHERE deleted_at IS NULL
               AND lien IS NOT NULL
               AND lien <> ''
             GROUP BY lien
             HAVING COUNT(*) > 1
             ORDER BY occurrences DESC
             LIMIT 30"
        )->getResultArray();

        return view('admin/audit/index', [
            'logs' => $auditModel->getRecentLogs(200),
            'maintenanceStats' => $maintenanceStats,
            'duplicateLinks' => $duplicateLinks,
        ]);
    }
}
