<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Message;
use App\Repository\MessageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin', name: 'admin_dashboard_')]
class AdminMessagesController extends AbstractController
{
    #[Route('/messages', name: 'messages')]
    public function index(Request $request, MessageRepository $messageRepository): Response
    {
        $messages = $messageRepository->findBy([], ['createdAt' => 'DESC']);
        $current = null;
        $id = $request->query->get('id');
        if ($id) {
            $current = $messageRepository->find((int) $id);
            if ($current && !$current->isRead()) {
                $current->setIsRead(true);
                $messageRepository->getEntityManager()->flush();
            }
        }

        return $this->render('admin/messages/index.html.twig', [
            'messages' => $messages,
            'current' => $current,
        ]);
    }

    #[Route('/messages/mark-read', name: 'messages_mark_read', methods: ['POST'])]
    public function markRead(Request $request, MessageRepository $repository, TranslatorInterface $translator, EntityManagerInterface $em): Response
    {
        $ids = $request->request->all('ids');
        if ($ids) {
            $items = $repository->findBy(['id' => $ids]);
            foreach ($items as $item) {
                $item->setIsRead(true);
            }
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.messages_marked_read'));
        }
        return $this->redirectToRoute('admin_dashboard_messages');
    }

    #[Route('/messages/delete', name: 'messages_delete', methods: ['POST'])]
    public function delete(Request $request, MessageRepository $repository, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $ids = $request->request->all('ids');
        if ($ids) {
            $items = $repository->findBy(['id' => $ids]);
            foreach ($items as $item) {
                $em->remove($item);
            }
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.messages_deleted'));
        }
        return $this->redirectToRoute('admin_dashboard_messages');
    }

    #[Route('/messages/{id}/reply', name: 'messages_reply', methods: ['POST'])]
    public function reply(Message $message, Request $request, EntityManagerInterface $em, MailerInterface $mailer, TranslatorInterface $translator): Response
    {
        $content = (string) $request->request->get('content');
        if ('' !== trim($content)) {
            $reply = (new Message())
                ->setConversationId($message->getConversationId())
                ->setSenderEmail('admin@local')
                ->setSubject('Re: ' . $message->getSubject())
                ->setContent($content)
                ->setCreatedAt(new \DateTimeImmutable())
                ->setIsAdmin(true);
            $em->persist($reply);
            $em->flush();

            $email = (new Email())
                ->from('noreply@laurent-fournier.be')
                ->to($message->getSenderEmail())
                ->subject('Re: ' . $message->getSubject() . ' #' . $message->getConversationId())
                ->text($content);
            $mailer->send($email);

            $this->addFlash('success', $translator->trans('flash.reply_sent'));
        }

        return $this->redirectToRoute('admin_dashboard_messages', ['id' => $message->getId()]);
    }
}
