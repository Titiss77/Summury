<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\BugReportLogger;

class BugReportController extends BaseController
{
    public function form()
    {
        return view('bug_report/form');
    }

    public function submit()
    {
        $rules = [
            'message' => 'required|min_length[10]|max_length[3000]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($this->isRateLimited(5)) {
            return redirect()->back()->withInput()->with('error', 'Trop de signalements envoyés récemment. Réessayez plus tard.');
        }

        BugReportLogger::capture(
            'manual',
            'info',
            (string) $this->request->getPost('message'),
            [
                'page' => (string) $this->request->getPost('page'),
                'steps' => (string) $this->request->getPost('steps'),
                'expected' => (string) $this->request->getPost('expected'),
            ],
            $this->request
        );

        return redirect()->to('/')->with('message', 'Merci, votre signalement a été transmis.');
    }

    public function automatic()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false]);
        }

        if ($this->isRateLimited(30)) {
            return $this->response->setStatusCode(429)->setJSON(['success' => false]);
        }

        $payload = $this->request->getJSON(true) ?? [];

        // Cloudflare injecte ce script de mesure hors du code applicatif.
        // Son échec de chargement (notamment chez les robots) n'est pas un bug Summury.
        $source = (string) ($payload['source'] ?? '');
        if (str_contains($source, '/beacon.min.js/')) {
            return $this->response->setStatusCode(204);
        }
        $type = in_array($payload['type'] ?? '', ['javascript', 'promise', 'http', 'network', 'resource', 'console', 'console_warning', 'security', 'slow_resource'], true)
            ? (string) $payload['type']
            : 'javascript';
        $message = mb_substr(trim((string) ($payload['message'] ?? 'Erreur navigateur non détaillée')), 0, 500);
        if ($message === '') {
            $message = 'Erreur JavaScript non détaillée';
        }

        $severity = in_array($payload['severity'] ?? '', ['critical', 'error', 'warning', 'info'], true)
            ? (string) $payload['severity']
            : (in_array($type, ['console_warning', 'slow_resource'], true) ? 'info' : 'error');

        BugReportLogger::capture(
            $type,
            $severity,
            $message,
            [
                'source' => (string) ($payload['source'] ?? ''),
                'line' => (int) ($payload['line'] ?? 0),
                'column' => (int) ($payload['column'] ?? 0),
                'stack' => mb_substr((string) ($payload['stack'] ?? ''), 0, 6000),
                'browser_url' => (string) ($payload['page'] ?? ''),
            ],
            $this->request
        );

        return $this->response->setJSON(['success' => true, 'csrf_token' => csrf_hash()]);
    }
}
