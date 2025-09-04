<?php
namespace App\Tests;

use App\Entity\User;
use App\EventSubscriber\LoginSubscriber;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

class LoginSubscriberTest extends TestCase
{
    private function createUser(): User
    {
        $user = new User();
        $user->setFName('John');
        $user->setLName('Doe');
        $user->setEmail('john@example.com');
        $user->setLastConnection(new \DateTime());
        $user->setPassword('secret');

        return $user;
    }

    public function testDoesNotOverrideExistingResponse(): void
    {
        $subscriber = new LoginSubscriber();
        $user = $this->createUser();
        $response = new Response();
        $response->headers->setCookie(Cookie::create('BEARTWORK_REMEMBERME', 'token'));

        $token = new PostAuthenticationToken($user, 'main', $user->getRoles());
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));

        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $passport = $this->createMock(Passport::class);
        $passport->method('getUser')->willReturn($user);

        $event = new LoginSuccessEvent($authenticator, $passport, $token, $request, $response, 'main');

        $subscriber->onLoginSuccess($event);

        $cookies = $event->getResponse()->headers->getCookies();
        $names = array_map(fn (Cookie $c) => $c->getName(), $cookies);
        $this->assertContains('BEARTWORK_REMEMBERME', $names);
    }

    public function testReturnsEarlyWhenNoResponse(): void
    {
        $subscriber = new LoginSubscriber();
        $user = $this->createUser();
        $token = new PostAuthenticationToken($user, 'main', $user->getRoles());
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));

        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $passport = $this->createMock(Passport::class);
        $passport->method('getUser')->willReturn($user);

        $event = new LoginSuccessEvent($authenticator, $passport, $token, $request, null, 'main');

        $subscriber->onLoginSuccess($event);

        $this->assertNull($event->getResponse());
    }
}
