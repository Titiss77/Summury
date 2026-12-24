<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;

class AuditController extends BaseController
{
    /**
     * Affiche le journal complet de sécurité.
     */
    public function index()
    {
        $auditModel = new AuditLogModel();

        return view('admin/audit/index', [
            'logs' => $auditModel->getRecentLogs(200),
        ]);
    }
}
