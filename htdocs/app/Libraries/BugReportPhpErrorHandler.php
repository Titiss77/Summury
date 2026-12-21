<?php

declare(strict_types=1);

namespace App\\Libraries;

/**
 * Capture les erreurs PHP ordinaires et les erreurs fatales de fin de requête.
 * Le gestionnaire laisse PHP/CodeIgniter conserver leur comportement natif.
 */
final class BugReportPhpErrorHandler
{
    private static bool $registered = false;
    private static bool $handling = false;

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        self::$registered = true;

        set_error_handler(static function (
            int $severity,
            string $message,
            string $file,
            int $line
        ): bool {
            if (!(error_reporting() & $severity) || self::$handling) {
                return false;
            }

            self::$handling = true;
            try {
                $isDeprecation = in_array($severity, [E_DEPRECATED, E_USER_DEPRECATED], true);
                $isNotice = in_array($severity, [E_NOTICE, E_USER_NOTICE, E_STRICT], true);
                $isWarning = in_array($severity, [E_WARNING, E_USER_WARNING, E_CORE_WARNING, E_COMPILE_WARNING], true);

                BugReportLogger::capture(
                    $isDeprecation ? 'deprecation' : ($isNotice ? 'notice' : ($isWarning ? 'php_warning' : 'php_error')),
                    $isDeprecation || $isNotice ? 'info' : 'warning',
                    $message,
                    [
                        'php_error_type' => self::typeName($severity),
                        'file' => clean_path($file),
                        'line' => $line,
                    ]
                );
            } catch (\\Throwable $exception) {
                error_log('BugReport PHP handler failed: ' . $exception->getMessage());
            } finally {
                self::$handling = false;
            }

            // Ne masque pas l'erreur : le gestionnaire natif/CI peut encore la traiter.
            return false;
        });

        register_shutdown_function(static function (): void {
            $last = error_get_last();
            if ($last === null || !in_array($last['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
                return;
            }

            try {
                BugReportLogger::capture(
                    'php_fatal',
                    'critical',
                    (string) $last['message'],
                    [
                        'php_error_type' => self::typeName((int) $last['type']),
                        'file' => clean_path((string) $last['file']),
                        'line' => (int) $last['line'],
                    ]
                );
            } catch (\\Throwable $exception) {
                error_log('BugReport fatal handler failed: ' . $exception->getMessage());
            }
        });
    }

    private static function typeName(int $severity): string
    {
        $names = [
            E_ERROR => 'E_ERROR',
            E_WARNING => 'E_WARNING',
            E_PARSE => 'E_PARSE',
            E_NOTICE => 'E_NOTICE',
            E_CORE_ERROR => 'E_CORE_ERROR',
            E_CORE_WARNING => 'E_CORE_WARNING',
            E_COMPILE_ERROR => 'E_COMPILE_ERROR',
            E_COMPILE_WARNING => 'E_COMPILE_WARNING',
            E_USER_ERROR => 'E_USER_ERROR',
            E_USER_WARNING => 'E_USER_WARNING',
            E_USER_NOTICE => 'E_USER_NOTICE',
            E_STRICT => 'E_STRICT',
            E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
            E_DEPRECATED => 'E_DEPRECATED',
            E_USER_DEPRECATED => 'E_USER_DEPRECATED',
        ];

        return $names[$severity] ?? 'PHP_ERROR_' . $severity;
    }
}
