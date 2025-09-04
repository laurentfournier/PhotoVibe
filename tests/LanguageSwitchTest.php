<?php
namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class LanguageSwitchTest extends WebTestCase
{
    public function testLanguageSwitchToFrench(): void
    {
        /** @var KernelBrowser $client */
        $client = static::createClient();
        $client->followRedirects();

        // Default language should be English
        $crawler = $client->request('GET', '/');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('nav a.nav-link-1', 'Home');

        // Switch to French
        $crawler = $client->request('GET', '/language/fr', [], [], ['HTTP_REFERER' => '/']);
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('nav a.nav-link-1', 'Accueil');
    }
}
