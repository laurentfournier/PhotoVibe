<?php

namespace App\Controller;

use App\Repository\PhotoRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin', name: 'admin_dashboard_')]
class AdminStatisticsController extends AbstractController
{
    #[Route('/statistics', name: 'statistics')]
    public function index(UserRepository $userRepository, PhotoRepository $photoRepository): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');

        $userCount = $userRepository->count([]);

        $photoCount = $photoRepository->countActive();
        $totalDownloads = $photoRepository->sumDownloads();
        $photos = $photoRepository->findTopDownloads();

        $response = $this->render('admin/statistics/index.html.twig', [
            'userCount' => $userCount,
            'photoCount' => $photoCount,
            'totalDownloads' => $totalDownloads,
            'photos' => $photos,
            'controllerName' => 'AdminStatisticsController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/statistics/index.html.twig',
        ]);
        $response->setPublic();
        $response->setMaxAge(3600);
        $response->setSharedMaxAge(3600);

        return $response;
    }
}
