<?php

declare(strict_types=1);

$envFile = dirname(__DIR__) . '/.env';
$env = [];

if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $env[$key] = trim($value, "\"'");
    }
}

$get = static function (string $key, string $default = '') use ($env): string {
    if (array_key_exists($key, $env)) {
        return $env[$key];
    }
    $fromSystem = getenv($key);

    return $fromSystem === false ? $default : $fromSystem;
};

return [
    'app' => [
        'name'     => $get('APP_NAME', 'Fitrah Laundry Manager'),
        'debug'    => filter_var($get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
        'timezone' => $get('APP_TIMEZONE', 'Asia/Makassar'),
        'log_file' => dirname(__DIR__) . '/storage/logs/app.log',
    ],
    'db' => [
        'driver'  => $get('DB_DRIVER', 'pdo'),
        'host'    => $get('DB_HOST', '127.0.0.1'),
        'port'    => (int) $get('DB_PORT', '3306'),
        'name'    => $get('DB_NAME', 'db_laundry'),
        'user'    => $get('DB_USER', 'root'),
        'pass'    => $get('DB_PASS', ''),
        'charset' => 'utf8mb4',
    ],
    'toko' => [
        'nama'     => $get('TOKO_NAMA', 'Laundry Fitrah Express'),
        'alamat'   => $get('TOKO_ALAMAT', 'Kilo 15, Balikpapan'),
        'whatsapp' => $get('TOKO_WHATSAPP', ''),
        'jam_buka' => $get('TOKO_JAM_BUKA', ''),
    ],
    'bisnis' => [
        'ambang_transaksi_besar' => (float) $get('AMBANG_TRANSAKSI_BESAR', '30000'),
    ],
];
