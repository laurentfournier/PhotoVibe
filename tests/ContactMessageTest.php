<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Message;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ContactMessageTest extends WebTestCase
{
    public function testContactFormStoresMessage(): void
    {
        /** @var KernelBrowser $client */
        $client = static::createClient();


        $filePath = tempnam(sys_get_temp_dir(), 'ct');
        file_put_contents($filePath, 'attachment');

        $crawler = $client->request('GET', '/contact');

        $form = $crawler->filter('form')->form([
            'contact[title]' => 'Test Subject',
            'contact[email]' => 'user@example.com',
            'contact[content]' => 'Hello from test',
            'contact[attachments]' => [new UploadedFile($filePath, 'test.txt', 'text/plain', null, true)],
        ]);
        /** @var EntityManagerInterface $em */
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $schemaTool = new \Doctrine\ORM\Tools\SchemaTool($em);
        $schemaTool->createSchema($em->getMetadataFactory()->getAllMetadata());

        $client->submit($form);

        $this->assertResponseRedirects('/contact');

        unlink($filePath);

        $message = $em->getRepository(Message::class)->findOneBy(['senderEmail' => 'user@example.com']);
        self::assertNotNull($message);
        self::assertSame('Test Subject', $message->getSubject());
        $client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Email sent');
    }
}
