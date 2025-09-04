<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ParametersController extends AbstractController
{
    #[Route('/parameters', name: 'app_parameters')]
    public function index(): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');

        return $this->render('parameters/index.html.twig', [
            'controllerName' => 'ParametersController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/parameters/index.html.twig',
        ]);
    }
}
