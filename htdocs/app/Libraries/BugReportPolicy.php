<?php

declare(strict_types=1);

namespace App\Libraries;

/**
 * Écarte du centre de bugs les requêtes de découverte automatisées qui
 * génèrent des 404 attendues, sans masquer les erreurs applicatives.
 */
final class BugReportPolicy
{
    public static function shouldIgnoreHttpError(
        string $path,
        string $method,
        int $status,
        string $userAgent = ''
    ): bool {
        if (404 !== $status) {
            return false;
        }

        // VirusTotal utilise un agent identifiable pour sonder les URL.
        // On ne filtre que ses 404 : les erreurs 4xx/5xx restent signalées.
        if (str_contains(strtolower($userAgent), 'virustotalcloud')) {
            return true;
        }

        $path = '/'.ltrim(strtolower(rawurldecode(parse_url($path, PHP_URL_PATH) ?: $path)), '/');
        $method = strtoupper($method);

        if ('/bug-report/automatic' === $path && 'GET' === $method) {
            return true;
        }

        if (str_ends_with($path, '.map')) {
            return true;
        }

        $knownProbes = [
            '#^/wp(?:-json|[-/])#',
            '#^/(?:\.env(?:\.|$)|\.git(?:/|$))#',
            '#^/(?:config|env|env-config|runtime-config|firebase-config)\.(?:js|json|ya?ml|bak|txt)$#',
            '#^/(?:manifest|asset-manifest)\.json$#',
            '#^/(?:openapi|swagger)(?:\.json|\.ya?ml)?$#',
            '#^/(?:sitemap\.xml|llms\.txt)$#',
            '#^/(?:phpinfo\.php|info\.php)$#',
            '#^/(?:vendor|storage|backup|backups|\.well-known/\.env)(?:/|$)#',
        ];

        foreach ($knownProbes as $pattern) {
            if (1 === preg_match($pattern, $path)) {
                return true;
            }
        }

        return false;
    }
}
