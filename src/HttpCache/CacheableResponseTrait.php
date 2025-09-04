<?php

declare(strict_types=1);

namespace App\HttpCache;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

trait CacheableResponseTrait
{
    /**
     * Adds an ETag and Cache-Control headers to the response.
     *
     * @param Request $request       The current HTTP request
     * @param Response $response     The response to modify
     * @param int $sharedMaxAge      Maximum lifetime for proxies/CDNs (seconds)
     * @param int $clientMaxAge      Maximum lifetime for browsers (seconds)
     * @param bool $public           True for public cache, false for private
     */
    protected function applyHttpCache(
        Request $request,
        Response $response,
        int $sharedMaxAge = 3600,
        int $clientMaxAge = 3600,
        bool $public = true
    ): Response {
        $etag = sha1($response->getContent() ?: '');
        $response->setEtag($etag);

        if ($public) {
            $response->setPublic();
        } else {
            $response->setPrivate();
        }

        $response->setSharedMaxAge($sharedMaxAge);
        $response->headers->addCacheControlDirective('max-age', (string) $clientMaxAge);

        if ($response->isNotModified($request)) {
            return $response;
        }

        return $response;
    }
}
