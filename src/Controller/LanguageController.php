<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\User;

class LanguageController extends AbstractController
{
    #[Route('/language/{locale}', name: 'app_language_set')]
    public function setLocale(string $locale, Request $request, SessionInterface $session, EntityManagerInterface $entityManager): RedirectResponse
    {
        if (!in_array($locale, ['en', 'fr', 'de', 'nl', 'bn', 'it', 'es'])) {
            $locale = 'en';
        }

        $session->set('_locale', $locale);
        $user = $this->getUser();
        if ($user instanceof User) {
            $user->setPreferredLocale($locale);
            $entityManager->flush();
        }

        $referer = $request->headers->get('referer');
        $response = new RedirectResponse($referer ?: $this->generateUrl('app_home'));
        $response->headers->setCookie(
            Cookie::create('_locale', $locale, new \DateTime('+1 year'), '/', null, false, false, false, Cookie::SAMESITE_LAX)
        );

        return $response;
    }
}
