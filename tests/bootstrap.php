<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

// 1. Force the PHP environment variables to test
$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';

$dotenv = new Dotenv();

if (file_exists(dirname(__DIR__).'/.env')) {
    $dotenv->load(dirname(__DIR__).'/.env');
}

if (file_exists(dirname(__DIR__).'/.env.test')) {
    $dotenv->overload(dirname(__DIR__).'/.env.test');
}

if (file_exists(dirname(__DIR__).'/.env.test.local')) {
    $dotenv->overload(dirname(__DIR__).'/.env.test.local');
}

if ($_SERVER['APP_DEBUG'] ?? false) {
    umask(0000);
}
