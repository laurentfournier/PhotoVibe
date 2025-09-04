<?php
namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AboutPageTest extends WebTestCase
{
    /**
     * @dataProvider localeProvider
     */
    public function testAboutPageAvailableInAllLocales(string $locale, string $expectedTitle): void
    {
        /** @var KernelBrowser $client */
        $client = static::createClient();
        $client->followRedirects();

        $client->request('GET', '/language/' . $locale, [], [], ['HTTP_REFERER' => '/about']);
        $client->request('GET', '/about');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', $expectedTitle);
    }

    public function localeProvider(): array
    {
        return [
            ['en', 'About'],
            ['fr', 'À propos'],
            ['de', 'Über'],
            ['nl', 'Over'],
            ['bn', 'সম্পর্কে'],
            ['it', 'Informazioni'],
            ['es', 'Acerca de'],
        ];
    }
}
