<?php

declare(strict_types=1);

/*
 * Front controller: satu-satunya pintu masuk aplikasi.
 * Tahap D: semua exception ditangkap di SATU titik ini. Pengguna hanya melihat
 * pesan ramah; detail teknis dicatat ke storage/logs/app.log.
 */

use App\Core\Autoloader;
use App\Core\Csrf;
use App\Core\Logger;
use App\Core\Model;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;
use App\Core\Url;
use App\Core\View;
use App\Database\ConnectionFactory;
use App\Exceptions\AppException;
use App\Exceptions\DatabaseException;

// Server bawaan PHP (php -S): biarkan file statis (CSS/JS) dilayani langsung.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

$root = dirname(__DIR__);
require $root . '/app/Core/Autoloader.php';
(new Autoloader('App\\', $root . '/app'))->register();
require $root . '/app/helpers.php';

$config = require $root . '/config/config.php';
date_default_timezone_set($config['app']['timezone']);

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

$logger = new Logger($config['app']['log_file']);
$session = new Session();
$session->start();
$csrf = new Csrf($session);
$view = new View($root . '/app/Views', [
    'namaAplikasi' => $config['app']['name'],
    'csrfToken'    => $csrf->token(),
    'pengguna'     => $session->get('pengguna'),
]);

$request = Request::dariGlobal(Url::deteksi($_SERVER['SCRIPT_NAME'] ?? '', $_SERVER['REQUEST_URI'] ?? '/'));

try {
    if ($request->method() === 'POST') {
        $csrf->validasi($request->input(Csrf::FIELD));
    }

    Model::setConnection(ConnectionFactory::make($config['db']));

    $router = new Router();
    (require $root . '/config/routes.php')($router);
    $router->dispatch(
        $request,
        static fn (string $kelas) => new $kelas($request, $session, $view, $config),
    );
} catch (AppException $e) {
    if ($e instanceof DatabaseException || $e->statusHttp() >= 500) {
        $logger->error($e, $request->method() . ' ' . $request->path());
    }
    http_response_code($e->statusHttp());
    echo $view->render('errors/error', [
        'judul' => $e->statusHttp() === 404 ? 'Tidak ditemukan' : 'Terjadi kendala',
        'kode'  => $e->statusHttp(),
        'pesan' => $e->pesanPengguna(),
        'flash' => [],
    ]);
} catch (Throwable $e) {
    $logger->error($e, $request->method() . ' ' . $request->path());
    http_response_code(500);
    echo $view->render('errors/error', [
        'judul' => 'Terjadi kendala',
        'kode'  => 500,
        'pesan' => $config['app']['debug']
            ? $e::class . ': ' . $e->getMessage()
            : 'Maaf, terjadi kesalahan pada aplikasi. Silakan coba lagi.',
        'flash' => [],
    ]);
}
