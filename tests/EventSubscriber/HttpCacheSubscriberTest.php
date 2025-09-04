<?php

declare(strict_types=1);

namespace App\Tests\EventSubscriber;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class HttpCacheSubscriberTest extends WebTestCase
{
    /**
     * Ensures anonymous gallery responses are cacheable.
     */
    public function testGalleryResponseHasEtagAndCacheControl(): void
    {
        $client = static::createClient();
        $client->request('GET', '/gallery');

        $response = $client->getResponse();

        self::assertTrue($response->headers->has('etag'));
        $cacheControl = (string) $response->headers->get('cache-control');
        self::assertStringContainsString('public', $cacheControl);
        self::assertStringContainsString('s-maxage=3600', $cacheControl);
        self::assertStringContainsString('max-age=3600', $cacheControl);
    }

}
