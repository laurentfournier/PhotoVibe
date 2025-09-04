<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Message;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ContactInvalidEmailTest extends WebTestCase
{
    public function testContactFormRejectsInvalidEmail(): void
    {
        /** @var KernelBrowser $client */
        $client = static::createClient();


        $crawler = $client->request('GET', '/contact');

        $form = $crawler->filter('form')->form([
            'contact[title]' => 'Bad Email',
            'contact[email]' => 'invalid-email',
            'contact[content]' => 'Test content',
        ]);
        /** @var EntityManagerInterface $em */
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $schemaTool = new \Doctrine\ORM\Tools\SchemaTool($em);
        $schemaTool->createSchema($em->getMetadataFactory()->getAllMetadata());

        $client->submit($form);

        self::assertResponseIsSuccessful();
        $count = $em->getRepository(Message::class)->count([]);
        self::assertSame(0, $count);
        self::assertSelectorExists('.invalid-feedback');
    }
}
