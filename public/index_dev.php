<?php

declare(strict_types=1);

use App\Kernel;
use Symfony\Component\ErrorHandler\Debug;

require_once dirname(__DIR__) . '/vendor/autoload_runtime.php';

$allowedIps = ['127.0.0.1', '::1'];

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', $allowedIps, true)) {
    header('HTTP/1.0 403 Forbidden');
    echo 'You are not allowed to access this file.';
    exit;
}

return function (array $context) {
    $context['APP_ENV'] = 'dev';
    $context['APP_DEBUG'] = true;

    if ($context['APP_DEBUG']) {
        umask(0);
        Debug::enable();
    }

    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
