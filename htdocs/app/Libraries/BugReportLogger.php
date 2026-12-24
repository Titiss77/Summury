<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\HTTP\RequestInterface;

class BugReportLogger
{
    /**
     * Enregistre ou regroupe un incident similaire sans interrompre la requête.
     */
    public static function capture(
        string $type,
        string $severity,
        string $message,
        array $details = [],
        ?RequestInterface $request = null
    ): void {
        try {
            $db = db_connect();
            if (!$db->tableExists('bug_reports')) {
                log_message('error', 'BugReportLogger: la table bug_reports est absente. Exécutez php spark migrate.');

                return;
            }

            $request ??= service('request');
            $url = self::safeUrl($request);
            $method = strtoupper((string) $request->getMethod());
            $browser = substr((string) $request->getServer('HTTP_USER_AGENT'), 0, 500);
            $userId = function_exists('auth') && auth()->loggedIn() ? (int) auth()->id() : null;
            $safeDetails = self::sanitizeDetails($details);
            $fingerprint = hash('sha256', implode('|', [
                $type,
                $message,
                $url,
                (string) ($safeDetails['source'] ?? $safeDetails['file'] ?? ''),
                (string) ($safeDetails['line'] ?? ''),
            ]));
            $now = date('Y-m-d H:i:s');

            $existing = $db->table('bug_reports')->where('fingerprint', $fingerprint)->get()->getRowArray();
            if ($existing) {
                $db->table('bug_reports')->where('id', $existing['id'])->update([
                    'occurrences' => (int) $existing['occurrences'] + 1,
                    'last_seen_at' => $now,
                    'updated_at' => $now,
                    'status' => 'resolved' === $existing['status'] ? 'open' : $existing['status'],
                ]);

                return;
            }

            $db->table('bug_reports')->insert([
                'user_id' => $userId,
                'type' => substr($type, 0, 30),
                'severity' => in_array($severity, ['critical', 'error', 'warning', 'info'], true) ? $severity : 'warning',
                'message' => substr(trim($message), 0, 500),
                'details' => json_encode($safeDetails, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'url' => $url,
                'http_method' => substr($method, 0, 10),
                'browser' => '' !== $browser ? $browser : null,
                'ip_address' => $request->getIPAddress(),
                'fingerprint' => $fingerprint,
                'status' => 'open',
                'occurrences' => 1,
                'created_at' => $now,
                'updated_at' => $now,
                'last_seen_at' => $now,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'BugReportLogger: impossible d’enregistrer un incident : '.$e->getMessage());
        }
    }

    private static function safeUrl(RequestInterface $request): string
    {
        // Les paramètres GET peuvent contenir des données personnelles ou des jetons.
        return substr((string) $request->getUri()->getPath(), 0, 500);
    }

    private static function sanitizeDetails(array $details): array
    {
        $blocked = '/password|passwd|token|csrf|secret|authorization|cookie|message_body/i';
        $safe = [];
        foreach ($details as $key => $value) {
            if (preg_match($blocked, (string) $key)) {
                continue;
            }
            if (in_array((string) $key, ['source', 'browser_url', 'page', 'url'], true) && is_string($value)) {
                $value = (string) parse_url($value, PHP_URL_PATH);
            }
            if (is_array($value)) {
                $safe[$key] = self::sanitizeDetails($value);
            } elseif (is_scalar($value) || null === $value) {
                $safe[$key] = mb_substr((string) $value, 0, 6000);
            }
        }

        return $safe;
    }
}
