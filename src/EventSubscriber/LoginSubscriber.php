<?php
namespace App\EventSubscriber;

use App\Entity\User;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

class LoginSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccess',
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof User) {
            return;
        }

        $request = $event->getRequest();
        $session = $request->getSession();
        if ($session) {
            $session->set('_locale', $user->getPreferredLocale());
            $session->set('theme', $user->getPreferredTheme());
        }

        $response = $event->getResponse();
        if (!$response instanceof Response) {
            return;
        }

        $response->headers->setCookie(
            Cookie::create(
                '_locale',
                $user->getPreferredLocale(),
                new \DateTime('+1 year'),
                '/',
                null,
                false,
                false,
                false,
                Cookie::SAMESITE_LAX
            )
        );

        $response->headers->setCookie(
            Cookie::create(
                'theme',
                $user->getPreferredTheme(),
                new \DateTime('+1 year'),
                '/',
                null,
                false,
                false,
                false,
                Cookie::SAMESITE_LAX
            )
        );
    }
}
