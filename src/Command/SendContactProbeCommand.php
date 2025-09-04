<?php

declare(strict_types=1);

namespace App\Command;

use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

#[AsCommand(
    name: 'app:probe-contact-mail',
    description: 'Send a probe contact email to verify delivery',
)]
final class SendContactProbeCommand extends Command
{
    /**
     * @param TransportInterface      $transport  Mail transport to bypass async queue
     * @param LoggerInterface         $logger     Logger service
     * @param EventDispatcherInterface $dispatcher Event dispatcher for mail events
     */
    public function __construct(private TransportInterface $transport, private LoggerInterface $logger, private EventDispatcherInterface $dispatcher)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $payload = [
            'title' => 'Probe',
            'senderEmail' => 'probe@example.com',
            'content' => 'Probe body',
        ];

        $contactId = Uuid::v4()->toRfc4122();

        $email = (new TemplatedEmail())
            ->from('noreply@laurent-fournier.be')
            ->replyTo($payload['senderEmail'])
            ->to('mail@laurent-fournier.be')
            ->returnPath('bounces@laurent-fournier.be')
            ->subject('[Contact] ' . $payload['title'])
            ->htmlTemplate('emails/contact.html.twig')
            ->textTemplate('emails/contact.txt.twig')
            ->context($payload);

        $email->getHeaders()
            ->addTextHeader('X-Contact-Id', $contactId)
            ->addTextHeader('X-Contact-Email', $payload['senderEmail']);

        $this->logger->info('Probe contact email dispatched', [
            'contactId' => $contactId,
            'payload' => $payload,
        ]);

        $mailer = new Mailer($this->transport, null, $this->dispatcher);
        $mailer->send($email);

        $output->writeln('Probe contact email dispatched with ID ' . $contactId);

        return Command::SUCCESS;
    }
}
