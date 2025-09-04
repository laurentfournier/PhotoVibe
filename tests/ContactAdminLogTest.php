<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ContactAdminLogTest extends WebTestCase
{
    public function testAdminSeesMessageAfterSending(): void
    {
        $client = $this->createAdminClient();


        $filePath = tempnam(sys_get_temp_dir(), 'ct');
        file_put_contents($filePath, 'attachment');

        $crawler = $client->request('GET', '/contact');

        $form = $crawler->filter('form')->form([
            'contact[title]' => 'Admin Test',
            'contact[email]' => 'admin@example.com',
            'contact[content]' => 'Hello as admin',
            'contact[attachments]' => [new UploadedFile($filePath, 'test.txt', 'text/plain', null, true)],
        ]);
        $client->submit($form);

        self::assertResponseRedirects('/contact');

        unlink($filePath);

        $client->request('GET', '/admin/messages');
        self::assertSelectorTextContains('.list-group-item a', 'Admin Test');
    }

    private function createAdminClient(): KernelBrowser
    {
        /** @var KernelBrowser $client */
        $client = static::createClient();
        $client->disableReboot();
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $schemaTool = new \Doctrine\ORM\Tools\SchemaTool($em);
        $schemaTool->createSchema($em->getMetadataFactory()->getAllMetadata());

        $user = (new User())
            ->setFName('Admin')
            ->setLName('User')
            ->setEmail('admin@example.com')
            ->setRoles(['ROLE_ADMINISTRATOR'])
            ->setLastConnection(new \DateTime())
            ->setPassword('test');
        $em->persist($user);
        $em->flush();

        $client->loginUser($user);

        return $client;
    }
}
