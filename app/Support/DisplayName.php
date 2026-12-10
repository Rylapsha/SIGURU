<?php

namespace App\Support;

final class DisplayName
{
    public static function withoutTitles(?string $name, string $fallback = ''): string
    {
        $name = trim((string) $name);

        if ($name === '') {
            return $fallback;
        }

        $name = preg_split('/\s*[,;]\s*/u', $name, 2)[0] ?? $name;
        $name = preg_replace('/^(?:(?:Hj|H|Drs|Dra|Dr|Prof|Ir)\.?\s+)+/iu', '', $name) ?? $name;
        $name = trim($name);

        return $name !== '' ? $name : $fallback;
    }
}
