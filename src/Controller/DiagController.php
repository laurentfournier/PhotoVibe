<?php
namespace App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DiagController
{
    #[Route('/_diag', name: 'app_diag', methods: ['GET'])]
    public function __invoke(): Response
    {
        $content = "OK DIAG\n";
        $content .= 'PHP_SAPI=' . PHP_SAPI . "\n";
        $content .= 'HOST=' . ($_SERVER['HTTP_HOST'] ?? '') . "\n";
        $content .= 'SERVER_NAME=' . ($_SERVER['SERVER_NAME'] ?? '') . "\n";
        $content .= 'SCRIPT_FILENAME=' . ($_SERVER['SCRIPT_FILENAME'] ?? '') . "\n";
        $content .= 'INDEX_MTIME=' . @filemtime(__DIR__ . '/../../public/index.php') . "\n";
        return new Response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
