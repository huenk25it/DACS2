<?php

namespace App\Support;

use DateTimeInterface;

final class VietnameseDate
{
    public static function normalize(string $value, bool $withTime = false): string
    {
        $pattern = $withTime
            ? '~\A(\d{1,2})/(\d{1,2})/(\d{4})\s+([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?\z~'
            : '~\A(\d{1,2})/(\d{1,2})/(\d{4})\z~';

        if (! preg_match($pattern, $value, $parts) || ! checkdate((int) $parts[2], (int) $parts[1], (int) $parts[3])) {
            return $value;
        }

        $day = sprintf('%04d-%02d-%02d', $parts[3], $parts[2], $parts[1]);

        return $withTime ? $day.' '.$parts[4].':'.$parts[5].':'.($parts[6] ?? '00') : $day;
    }

    public static function display(mixed $value, bool $withTime = false): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format($withTime ? 'd/m/Y H:i' : 'd/m/Y');
        }
        if (! is_string($value)) {
            return '';
        }
        if (! preg_match('~\A(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}:\d{2}))?~', $value, $parts)) {
            return $value;
        }

        $day = $parts[3].'/'.$parts[2].'/'.$parts[1];

        return $withTime && isset($parts[4]) ? $day.' '.$parts[4] : $day;
    }
}
