<?php

declare(strict_types=1);

use App\Kernel;
use Symfony\Component\ErrorHandler\Debug;

require_once dirname(__DIR__) . '/vendor/autoload_runtime.php';

return function (array $context) {
    $context['APP_DEBUG'] = $context['APP_DEBUG'] ?? $context['APP_ENV'] !== 'prod';

    if ($context['APP_DEBUG']) {
        umask(0);
        Debug::enable();
    }

    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
