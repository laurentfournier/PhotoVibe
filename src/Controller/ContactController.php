<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\ContactType;
use App\Entity\Message;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\Translation\TranslatorInterface;

class ContactController extends AbstractController
{
    /**
     * @param LoggerInterface $contactLogger
     */
    public function __construct(
        #[Autowire(service: 'monolog.logger.contact')]
        private readonly LoggerInterface $contactLogger,
    ) {
    }

    #[Route('/contact', name: 'app_contact')]
    /**
     * Display the contact form and handle its submission.
     *
     * @param Request             $request   The incoming HTTP request
     * @param TranslatorInterface $translator Translator for flash messages
     * @param EntityManagerInterface $em      Entity manager for persisting messages
     */
    public function index(
        Request $request,
        TranslatorInterface $translator,
        EntityManagerInterface $em
    ): Response
    {

        $form = $this->createForm(ContactType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $contactId = Uuid::v4()->toRfc4122();

            $this->contactLogger->info('Contact form submitted', [
                'contactId' => $contactId,
                'email' => (string) $data['email'],
            ]);

            $message = (new Message())
                ->setConversationId($contactId)
                ->setSenderEmail((string) $data['email'])
                ->setSubject((string) $data['title'])
                ->setContent((string) $data['content'])
                ->setCreatedAt(new \DateTimeImmutable());

            /**
             * @var UploadedFile[] $files
             */
            $files = $form->get('attachments')->getData() ?? [];
            $attachments = [];
            foreach ($files as $file) {
                if (!$file instanceof UploadedFile || !is_file($file->getPathname())) {
                    continue;
                }
                $dir = $this->getParameter('kernel.project_dir') . '/public/uploads/messages/' . $contactId;
                if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
                    continue;
                }
                $filename = uniqid('att_') . '_' . $file->getClientOriginalName();
                $file->move($dir, $filename);
                $attachments[] = ['path' => 'uploads/messages/' . $contactId . '/' . $filename, 'name' => $file->getClientOriginalName()];
            }
            $message->setAttachments($attachments);

            $em->persist($message);
            $em->flush();

            $this->addFlash('success', $translator->trans('flash.contact_sent'));

            return $this->redirectToRoute('app_contact');
        }

        return $this->render('contact/index.html.twig', [
            'contactForm' => $form->createView(),
            'logs' => null,
        ]);
    }
}

