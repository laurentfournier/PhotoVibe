<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

// Ensure the Kernel class can be located without relying on phpunit.xml
$_SERVER['KERNEL_CLASS'] = $_ENV['KERNEL_CLASS'] = App\Kernel::class;

// Always run the application in the test environment
$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}
