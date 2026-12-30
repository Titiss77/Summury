<?php

declare(strict_types=1);

namespace App\Libraries;

/**
 * Réduit les données techniques conservées par le centre de signalements.
 */
final class BugReportSanitizer
{
    private const BLOCKED_KEY_PATTERN = '/password|passwd|passphrase|token|csrf|secret|authorization|cookie|session|api[_-]?key|access[_-]?key|private[_-]?key|credential|email|phone|address/i';

    public static function sanitizeDetails(array $details): array
    {
        $safe = [];

        foreach ($details as $key => $value) {
            $name = (string) $key;

            if (1 === preg_match(self::BLOCKED_KEY_PATTERN, $name)) {
                continue;
            }

            if (is_array($value)) {
                $safe[$name] = self::sanitizeDetails($value);
                continue;
            }

            if (is_string($value)) {
                if (in_array($name, ['source', 'browser_url', 'reported_page', 'page', 'url'], true)) {
                    $value = (string) (parse_url($value, PHP_URL_PATH) ?: '');
                }

                $safe[$name] = mb_substr($value, 0, 6000);
                continue;
            }

            if (is_int($value) || is_float($value) || is_bool($value) || null === $value) {
                $safe[$name] = $value;
            }
        }

        return $safe;
    }
}
