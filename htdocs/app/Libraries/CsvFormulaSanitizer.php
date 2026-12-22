<?php

declare(strict_types=1);

namespace App\Libraries;

final class CsvFormulaSanitizer
{
    public static function sanitizeCell(mixed $value): string
    {
        if (null === $value || !is_scalar($value)) {
            return '';
        }

        $text = (string) $value;
        if (preg_match('/^[\p{Z}\s]*[=+@-]/u', $text) === 1) {
            return "'" . $text;
        }

        return $text;
    }
}
