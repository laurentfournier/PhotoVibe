<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class AboutController extends AbstractController
{
    #[Route('/about', name: 'app_about')]
    public function index(Request $request): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $locale = $request->getLocale();
        $aboutFile = $this->getParameter('about_file_' . $locale);
        if (!is_string($aboutFile) || !file_exists($aboutFile)) {
            $aboutFile = $this->getParameter('about_file_en');
        }
        $content = file_exists($aboutFile) ? file_get_contents($aboutFile) : '';

        return $this->render('about/index.html.twig', [
            'content' => $content,
            'controllerName' => 'AboutController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/about/index.html.twig',
        ]);
    }
}
