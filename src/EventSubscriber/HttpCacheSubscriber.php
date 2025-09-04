<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\HttpCache\CacheableResponseTrait;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class HttpCacheSubscriber implements EventSubscriberInterface
{
    use CacheableResponseTrait;

    public function __construct(
        private readonly Security $security,
        private readonly array $publicPatterns,
        private readonly int $sharedMaxAge,
        private readonly int $clientMaxAge
    ) {
    }

    /**
     * @return array<string, array{0: string, 1?: int}>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => ['onKernelResponse', -1100],
        ];
    }

    /**
     * Applies HTTP cache headers on matching anonymous responses.
     */
    public function onKernelResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        $response = $event->getResponse();

        if ($request->getMethod() !== Request::METHOD_GET) {
            return;
        }

        if (!\in_array($response->getStatusCode(), [200, 203, 204], true)) {
            return;
        }

        if ($this->security->getUser()) {
            return;
        }

        $path = $request->getPathInfo();
        if (!$this->matchesAny($path, $this->publicPatterns)) {
            return;
        }

        $this->applyHttpCache($request, $response, $this->sharedMaxAge, $this->clientMaxAge, true);
    }

    private function matchesAny(string $path, array $patterns): bool
    {
        foreach ($patterns as $re) {
            if (@preg_match($re, '') === false) {
                continue;
            }
            if (preg_match($re, $path)) {
                return true;
            }
        }

        return false;
    }
}
