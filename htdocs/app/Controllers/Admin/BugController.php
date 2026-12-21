<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class BugController extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $query = $db->table('bug_reports br')
            ->select('br.*, users.username')
            ->join('users', 'users.id = br.user_id', 'left')
            ->orderBy("CASE WHEN br.status = 'open' THEN 0 WHEN br.status = 'in_progress' THEN 1 ELSE 2 END", '', false)
            ->orderBy('br.last_seen_at', 'DESC')
            ->limit(300);

        $status = (string) $this->request->getGet('status');
        if (in_array($status, ['open', 'in_progress', 'resolved', 'ignored'], true)) {
            $query->where('br.status', $status);
        }

        return view('admin/bugs/index', [
            'bugs' => $query->get()->getResultArray(),
            'openCount' => $db->table('bug_reports')->where('status', 'open')->countAllResults(),
            'activeCount' => $db->table('bug_reports')->whereIn('status', ['open', 'in_progress'])->countAllResults(),
            'currentStatus' => $status,
        ]);
    }

    public function updateStatus($id)
    {
        $status = (string) $this->request->getPost('status');
        if (!in_array($status, ['open', 'in_progress', 'resolved', 'ignored'], true)) {
            return redirect()->back()->with('error', 'Statut invalide.');
        }

        db_connect()->table('bug_reports')->where('id', (int) $id)->update([
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->back()->with('message', 'Statut du signalement mis à jour.');
    }
}
