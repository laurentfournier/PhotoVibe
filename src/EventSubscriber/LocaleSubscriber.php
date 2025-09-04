<?php
namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class LocaleSubscriber implements EventSubscriberInterface
{
    private string $defaultLocale;

    public function __construct(string $defaultLocale = 'en')
    {
        $this->defaultLocale = $defaultLocale;
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $session = $request->getSession();

        $cookieLocale = $request->cookies->get('_locale');

        if ($session) {
            $locale = $session->get('_locale', $cookieLocale ?: $this->defaultLocale);
            if ($cookieLocale && $session->get('_locale') !== $cookieLocale) {
                $session->set('_locale', $cookieLocale);
            }
        } else {
            $locale = $cookieLocale ?: $this->defaultLocale;
        }

        $allowedLocales = ['en', 'fr', 'de', 'nl', 'bn', 'it', 'es'];
        if (!in_array($locale, $allowedLocales)) {
            $locale = $this->defaultLocale;
        }

        $request->setLocale($locale);
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => [['onKernelRequest', 20]],
        ];
    }
}
