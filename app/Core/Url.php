<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Menyusun URL aplikasi relatif terhadap folder instalasi, sehingga aplikasi
 * berjalan baik di http://laundryapp.test/ maupun http://localhost/LaundryApp/.
 * Static member: base path disimpan sekali untuk seluruh request.
 */
final class Url
{
    private static string $base = '';

    /** Menentukan base path dari lokasi index.php dan URI yang diminta. */
    public static function deteksi(string $scriptName, string $requestUri): string
    {
        $folderSkrip = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        $path = parse_url($requestUri, PHP_URL_PATH) ?: '/';

        // Diakses lewat .htaccess di root proyek: URI tidak memuat "/public".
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
