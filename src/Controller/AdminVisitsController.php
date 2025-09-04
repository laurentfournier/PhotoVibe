<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\VisitStatsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin', name: 'admin_dashboard_')]
class AdminVisitsController extends AbstractController
{
    #[Route('/visits', name: 'visits')]
    /**
     * Displays visit statistics in the admin dashboard.
     */
    public function index(Request $request, VisitStatsService $visitStatsService): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $period = $request->query->get('period', 'all_time');
        $date = $request->query->get('date');

        $stats = $visitStatsService->getStats($period, $date, $request->getLocale());

        return $this->render('admin/visits/index.html.twig', [
            'total' => $stats['total'],
            'perOs' => $stats['perOs'],
            'perBrowser' => $stats['perBrowser'],
            'perCountry' => $stats['perCountry'],
            'period' => $period,
            'date' => $date,
            'controllerName' => 'AdminVisitsController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/visits/index.html.twig',
        ]);
    }
}

