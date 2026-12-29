<?php

declare(strict_types=1);

namespace App\Libraries;

/**
 * Centralise les règles d'accès pendant une maintenance.
 */
final class MaintenanceModePolicy
{
    private const EXEMPT_PATHS = [
        'login',
        'z',
        'z/m',
        'login/magic-link',
        'login/verify-magic-link',
        'auth/a/show',
        'auth/a/handle',
        'auth/a/verify',
        'logout',
        'x',
        'csrf-token',
        'favicon.ico',
        'favicon.svg',
        'robots.txt',
    ];

    public static function shouldBlock(
        bool $enabled,
        bool $isCli,
        bool $isPrivileged,
        string $path
    ): bool {
        if (!$enabled || $isCli || $isPrivileged) {
            return false;
        }

        return !self::isExemptPath($path);
    }

    public static function isExemptPath(string $path): bool
    {
        $path = strtolower(trim($path, '/'));

        if (in_array($path, self::EXEMPT_PATHS, true)) {
            return true;
        }

        if ('forgot-password' === $path || str_starts_with($path, 'forgot-password/')) {
            return true;
        }

        foreach (['assets/', 'uploads/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
