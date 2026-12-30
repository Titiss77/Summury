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
            // Résoudre l'utilisateur une seule fois : éviter deux lectures distinctes de
            // l'état Shield (loggedIn() puis id()) pendant la même requête.
            // Le collecteur automatique est volontairement public pour accepter
            // aussi les signalements des visiteurs non connectés.
            $authenticatedUser = function_exists('auth') ? auth()->user() : null;
            $userId = null;
            if (null !== $authenticatedUser && isset($authenticatedUser->id)) {
                $candidateUserId = filter_var($authenticatedUser->id, FILTER_VALIDATE_INT);
                if (false !== $candidateUserId && $candidateUserId > 0) {
                    $userId = $candidateUserId;
                }
            }

            // Ne jamais faire confiance à un identifiant transmis par le navigateur.
            // Si Shield ne résout pas la session alors qu'elle contient une identité,
            // garder le signalement anonyme et tracer le problème côté serveur.
            if (null === $userId) {
                $sessionField = (string) (setting('Auth.sessionConfig')['field'] ?? 'user');
                $sessionUser = session()->get($sessionField);

                // Repli strictement serveur : l'identifiant vient de la session
                // Shield (jamais du JSON navigateur), le compte est revalidé en BDD
                // et les connexions en attente d'une action restent anonymes.
                if (
                    is_array($sessionUser)
                    && empty($sessionUser['auth_action'])
                    && !empty($sessionUser['id'])
                    && ctype_digit((string) $sessionUser['id'])
                    && db_connect()->tableExists('users')
                ) {
                    $sessionUserId = (int) $sessionUser['id'];
                    $storedUser = model(\CodeIgniter\Shield\Models\UserModel::class)->findById($sessionUserId);
                    if (null !== $storedUser && isset($storedUser->id) && (int) $storedUser->id === $sessionUserId) {
                        $userId = $sessionUserId;
                    }
                }

                if (null === $userId && is_array($sessionUser) && !empty($sessionUser['id'])) {
                    log_message('warning', 'BugReportLogger: session utilisateur présente mais compte non résolu pour le signalement automatique.');
                }
            }
            $safeDetails = BugReportSanitizer::sanitizeDetails($details);
            $safeMessage = mb_substr(trim($message), 0, 500);
            $safeType = substr(preg_replace('/[^a-zA-Z0-9_-]/', '', $type) ?: 'unknown', 0, 30);
            $fingerprint = hash('sha256', implode('|', [
                $safeType,
                $safeMessage,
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
                'type' => $safeType,
                'severity' => in_array($severity, ['critical', 'error', 'warning', 'info'], true) ? $severity : 'warning',
                'message' => $safeMessage,
                'details' => (($encoded = json_encode($safeDetails, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) !== false ? $encoded : null),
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
            // Une panne du collecteur ne doit jamais remplacer l'erreur initiale.
            try {
                log_message('error', 'BugReportLogger: impossible d’enregistrer un incident ({class}).', ['class' => $e::class]);
            } catch (\Throwable) {
                error_log('BugReportLogger: échec du stockage et de la journalisation du signalement.');
            }
        }
    }

    private static function safeUrl(RequestInterface $request): string
    {
        // Les paramètres GET peuvent contenir des données personnelles ou des jetons.
        return substr((string) $request->getUri()->getPath(), 0, 500);
    }

}
