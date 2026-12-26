<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

(new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
$_SERVER['APP_SECRET'] = $_ENV['APP_SECRET'] = 'test-secret';
$_SERVER['APP_DEBUG'] = '1';
