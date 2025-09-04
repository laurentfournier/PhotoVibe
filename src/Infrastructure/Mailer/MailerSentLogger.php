<?php

declare(strict_types=1);

namespace App\Infrastructure\Mailer;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Mailer\Event\FailedMessageEvent;
use Symfony\Component\Mailer\Event\SentMessageEvent;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

final class MailerSentLogger implements EventSubscriberInterface
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    /**
     * @return array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            SentMessageEvent::class => 'onSent',
            FailedMessageEvent::class => 'onFailed',
        ];
    }

    /**
     * Handle the sent message event after SMTP acceptance.
     */
    public function onSent(SentMessageEvent $event): void
    {
        $sent = $event->getMessage();
        $original = $sent->getOriginalMessage();

        $this->logger->info('SMTP accepted message', [
            'messageId' => $sent->getMessageId(),
            'to' => $original instanceof Email ? array_map(static fn(Address $a): string => $a->toString(), $original->getTo() ?? []) : [],
            'from' => $original instanceof Email ? array_map(static fn(Address $a): string => $a->toString(), $original->getFrom() ?? []) : [],
            'subject' => $original instanceof Email ? $original->getSubject() : null,
            'transport' => '' !== $sent->getDebug() ? 'debug' : 'default',
            'x-contact' => $original instanceof Email ? $original->getHeaders()->getHeaderBody('X-Contact-Id') : null,
        ]);
    }

    /**
     * Handle a failed SMTP send.
     */
    public function onFailed(FailedMessageEvent $event): void
    {
        $this->logger->error('SMTP send failed', [
            'error' => $event->getError()?->getMessage(),
        ]);
    }
}
