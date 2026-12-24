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
        if (1 === preg_match('/^[\p{Z}\s]*[=+@-]/u', $text)) {
            return "'".$text;
        }

        return $text;
    }
}
