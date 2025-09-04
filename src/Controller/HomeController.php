<?php

namespace App\Controller;

use App\Repository\PhotoRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(Request $request, PhotoRepository $photoRepository, TranslatorInterface $translator): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $locale = $request->getLocale();
        $file = $this->getParameter('home_file_' . $locale);
        if (!is_string($file) || !file_exists($file)) {
            $file = $this->getParameter('home_file_en');
        }
        $content = file_exists($file) ? file_get_contents($file) : $translator->trans('home.welcome');
        $photos = $photoRepository->findRandom(5);

        return $this->render('home/index.html.twig', [
            'controllerName' => 'HomeController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/home/index.html.twig',
            'photos' => $photos,
            'homeContent' => $content,
        ]);
    }
}
