<?php

declare(strict_types=1);

namespace App\Core;

final class Url
{
    private static string $base = '';

    public static function deteksi(string $scriptName, string $requestUri): string
    {
        $folderSkrip = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        $path = parse_url($requestUri, PHP_URL_PATH) ?: '/';

        if (str_ends_with($folderSkrip, '/public') && !str_starts_with($path, $folderSkrip)) {
            $folderSkrip = substr($folderSkrip, 0, -strlen('/public'));
        }
        self::$base = $folderSkrip;

        return self::$base;
    }

    public static function ke(string $path = '/'): string
    {
        return self::$base . '/' . ltrim($path, '/');
    }
}
