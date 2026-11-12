<?php

declare(strict_types=1);

use App\Core\Autoloader;

$root = dirname(__DIR__);
require $root . '/app/Core/Autoloader.php';
(new Autoloader('App\\', $root . '/app'))->register();
(new Autoloader('Tests\\', __DIR__))->register();
require $root . '/app/helpers.php';

$config = require $root . '/config/config.php';
date_default_timezone_set($config['app']['timezone']);

return $config;
