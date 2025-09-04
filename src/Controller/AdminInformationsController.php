<?php

namespace App\Controller;

use App\Service\SystemInformationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin', name: 'admin_dashboard_')]
class AdminInformationsController extends AbstractController
{
    #[Route('/informations', name: 'informations')]
    public function index(SystemInformationService $infoService): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');

        return $this->render('admin/informations/index.html.twig', [
            'usages' => $infoService->getSystemUsage(),
            'software' => $infoService->getSoftwareVersions(),
            'controllerName' => 'AdminInformationsController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/informations/index.html.twig',
        ]);
    }
}
