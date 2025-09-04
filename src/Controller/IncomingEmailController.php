<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Message;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class IncomingEmailController
{
    #[Route('/webhook/email', name: 'webhook_email', methods: ['POST'])]
    public function __invoke(Request $request, EntityManagerInterface $em): Response
    {
        $data = json_decode((string) $request->getContent(), true);
        if (!is_array($data)) {
            return new Response('invalid', 400);
        }
        $conversationId = (string) ($data['conversation_id'] ?? '');
        $email = (string) ($data['email'] ?? '');
        $content = (string) ($data['content'] ?? '');
        if ('' === $conversationId || '' === $email || '' === $content) {
            return new Response('invalid', 400);
        }
        $message = (new Message())
            ->setConversationId($conversationId)
            ->setSenderEmail($email)
            ->setSubject($data['subject'] ?? '')
            ->setContent($content)
            ->setCreatedAt(new \DateTimeImmutable());
        $em->persist($message);
        $em->flush();
        return new Response('ok');
    }
}
