<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class BugController extends BaseController
{
    private const STATUSES = ['open', 'in_progress', 'resolved', 'ignored'];

    public function index()
    {
        $db = db_connect();
        $status = $this->getRequestedStatus();
        $bugs = $this->getBugQuery($db, 'all' === $status ? '' : $status)->limit(300)->get()->getResultArray();

        return view('admin/bugs/index', [
            'bugs' => $bugs,
            'openCount' => $db->table('bug_reports')->where('status', 'open')->countAllResults(),
            'activeCount' => $db->table('bug_reports')->whereIn('status', ['open', 'in_progress'])->countAllResults(),
            'currentStatus' => $status,
        ]);
    }

    public function export()
    {
        $status = $this->getRequestedStatus();
        $query = $this->getBugQuery(db_connect(), 'all' === $status ? '' : $status);

        // Les incidents résolus ne font jamais partie de l'export.
        $bugs = $query->where('br.status !=', 'resolved')->get()->getResultArray();

        $statusLabels = [
            'open' => 'Nouveau',
            'in_progress' => 'En cours',
            'resolved' => 'Résolu',
            'ignored' => 'Ignoré',
            'all' => 'Tous (hors résolus)',
        ];
        $lines = [
            '# Export du centre de suivi des bugs',
            '',
            '- Date d’export : '.date('d/m/Y à H:i:s'),
            '- Nombre de signalements : '.count($bugs),
            '- Filtre : '.($statusLabels[$status] ?? $status),
            '- Les signalements résolus sont exclus.',
            '',
            '---',
            '',
        ];

        foreach ($bugs as $index => $bug) {
            $lines[] = '## '.($index + 1).'. '.($bug['message'] ?: 'Incident sans titre');
            $lines[] = '';
            $lines[] = '- **ID :** '.(int) $bug['id'];
            $lines[] = '- **Type :** '.($bug['type'] ?? 'Inconnu');
            $lines[] = '- **Sévérité :** '.($bug['severity'] ?? 'Non définie');
            $lines[] = '- **Statut :** '.($statusLabels[$bug['status']] ?? ($bug['status'] ?? 'Inconnu'));
            $lines[] = '- **Première occurrence :** '.($bug['created_at'] ?? 'Inconnue');
            $lines[] = '- **Dernière occurrence :** '.($bug['last_seen_at'] ?? 'Inconnue');
            $lines[] = '- **Occurrences :** '.(int) ($bug['occurrences'] ?? 0);
            $lines[] = '- **Page / méthode :** '.trim(($bug['http_method'] ?? '').' '.($bug['url'] ?? ''));
            $lines[] = '- **Utilisateur :** '.($bug['username'] ?? 'Identité indisponible');
            $lines[] = '- **Adresse IP :** '.(!empty($bug['ip_address']) ? $bug['ip_address'] : 'Non renseignée');
            $lines[] = '- **Navigateur :** '.($bug['browser'] ?? 'Non renseigné');

            if (!empty($bug['details'])) {
                $details = json_decode($bug['details'], true);
                $details = is_array($details)
                    ? json_encode($details, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    : (string) $bug['details'];
                $lines[] = '';
                $lines[] = '**Détails techniques :**';
                $lines[] = '';
                $lines[] = '~~~json';
                $lines[] = false !== $details ? (string) $details : (string) $bug['details'];
                $lines[] = '~~~';
            }

            $lines[] = '';
            $lines[] = '---';
            $lines[] = '';
        }

        if ([] === $bugs) {
            $lines[] = '_Aucun signalement trouvé._';
        }

        $filename = 'bugs-'.date('Y-m-d-His').'.md';

        return $this->response
            ->setContentType('text/markdown', 'UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="'.$filename.'"')
            ->setBody(implode("\n", $lines))
        ;
    }

    public function updateStatus($id)
    {
        $status = (string) $this->request->getPost('status');
        if (!in_array($status, self::STATUSES, true)) {
            return redirect()->back()->with('error', 'Statut invalide.');
        }

        db_connect()->table('bug_reports')->where('id', (int) $id)->update([
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->back()->with('message', 'Statut du signalement mis à jour.');
    }

    private function getBugQuery($db, string $status)
    {
        $query = $db->table('bug_reports br')
            ->select("br.*, CASE WHEN br.user_id IS NULL THEN 'Visiteur (non connecté)' WHEN users.id IS NULL THEN 'Compte supprimé' ELSE users.username END AS username", false)
            ->join('users', 'users.id = br.user_id', 'left')
            ->orderBy("CASE WHEN br.status = 'open' THEN 0 WHEN br.status = 'in_progress' THEN 1 ELSE 2 END", '', false)
            ->orderBy('br.last_seen_at', 'DESC')
        ;

        if (in_array($status, self::STATUSES, true)) {
            $query->where('br.status', $status);
        }

        return $query;
    }

    private function getRequestedStatus(): string
    {
        $status = $this->request->getGet('status');

        // Sans filtre explicite, le centre affiche uniquement les nouveaux incidents.
        if (null === $status || '' === $status) {
            return 'open';
        }

        return 'all' === $status || in_array($status, self::STATUSES, true)
            ? (string) $status
            : 'open';
    }
}
