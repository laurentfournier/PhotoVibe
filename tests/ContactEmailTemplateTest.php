<?php

declare(strict_types=1);

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

class ContactEmailTemplateTest extends KernelTestCase
{
    public function testTemplateRenders(): void
    {
        self::bootKernel();
        /** @var Environment $twig */
        $twig = self::getContainer()->get(Environment::class);
        $html = $twig->render('emails/contact.html.twig', [
            'title' => 'My title',
            'senderEmail' => 'user@example.com',
            'content' => 'My content',
        ]);

        self::assertStringContainsString('My title', $html);
        self::assertStringContainsString('user@example.com', $html);
        self::assertStringContainsString('My content', $html);
    }
}
