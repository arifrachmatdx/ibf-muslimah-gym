<?php

namespace App\Support;

class PhpUploadLimit
{
    public static function maxKilobytes(): int
    {
        $upload = self::parseIniSize((string) ini_get('upload_max_filesize'));
        $post = self::parseIniSize((string) ini_get('post_max_size'));

        return (int) min($upload, $post, 5120);
    }

    public static function maxMegabytes(): float
    {
        return round(self::maxKilobytes() / 1024, 1);
    }

    public static function maxBytes(): int
    {
        return self::maxKilobytes() * 1024;
    }

    private static function parseIniSize(string $size): int
    {
        $size = trim($size);

        if ($size === '' || $size === '-1') {
            return 5120;
        }

        $unit = strtolower(substr($size, -1));
        $value = (float) $size;

        return (int) match ($unit) {
            'g' => $value * 1024 * 1024,
            'm' => $value * 1024,
            'k' => $value,
            default => (int) ceil($value / 1024),
        };
    }
}
