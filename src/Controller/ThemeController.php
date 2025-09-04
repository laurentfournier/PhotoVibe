<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\User;

class ThemeController extends AbstractController
{
    #[Route('/theme/{mode}', name: 'app_theme_set', methods: ['POST'])]
    public function setTheme(string $mode, Request $request, SessionInterface $session, EntityManagerInterface $entityManager): JsonResponse
    {
        if (!in_array($mode, ['light', 'dark'])) {
            return new JsonResponse(['status' => 'invalid mode'], 400);
        }

        $session->set('theme', $mode);
        $user = $this->getUser();
        if ($user instanceof User) {
            $user->setPreferredTheme($mode);
            $entityManager->flush();
        }

        $response = new JsonResponse(['status' => 'ok']);
        $response->headers->setCookie(
            Cookie::create('theme', $mode, new \DateTime('+1 year'), '/', null, false, false, false, Cookie::SAMESITE_LAX)
        );

        return $response;
    }
}
