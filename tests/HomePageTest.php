<?php
namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class HomePageTest extends WebTestCase
{
    /**
     * @dataProvider localeProvider
     */
    public function testHomePageAvailableInAllLocales(string $locale, string $expectedWelcome): void
    {
        /** @var KernelBrowser $client */
        $client = static::createClient();
        $client->followRedirects();

        $client->request('GET', '/language/' . $locale, [], [], ['HTTP_REFERER' => '/']);
        $client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('p.lead', $expectedWelcome);
    }

    public function localeProvider(): array
    {
        return [
            ['en', 'Welcome to this photographer\'s art page. Here you\'ll discover more about him and explore his photographic work.'],
            ['fr', 'Bienvenue sur la page artistique de ce photographe. Découvrez-en plus à son sujet et explorez son travail photographique.'],
            ['de', 'Willkommen auf der Kunstseite dieses Fotografen. Hier erfahren Sie mehr über ihn und entdecken seine fotografischen Arbeiten.'],
            ['nl', 'Welkom op de kunstpagina van deze fotograaf. Hier ontdek je meer over hem en verken je zijn fotografische werk.'],
            ['bn', 'এই ফটোগ্রাফারের শিল্প পৃষ্ঠায় আপনাকে স্বাগতম। এখানে আপনি তার সম্পর্কে আরও জানতে পারবেন এবং তার আলোকচিত্র কাজ অন্বেষণ করতে পারবেন।'],
            ['it', 'Benvenuto nella pagina artistica di questo fotografo. Qui potrai scoprire di più su di lui ed esplorare il suo lavoro fotografico.'],
            ['es', 'Bienvenido a la página artística de este fotógrafo. Aquí descubrirás más sobre él y explorarás su trabajo fotográfico.'],
        ];
    }
}
