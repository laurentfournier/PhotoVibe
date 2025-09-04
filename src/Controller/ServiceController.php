<?php
namespace App\Controller;

use App\Service\ServiceManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ServiceController extends AbstractController
{
    #[Route('/services/{slug}', name: 'app_service_show')]
    public function show(string $slug, Request $request, ServiceManager $serviceManager): Response
    {
        $services = $serviceManager->getServices();
        $service = null;
        foreach ($services as $s) {
            if ($s['slug'] === $slug) {
                $service = $s;
                break;
            }
        }
        if (!$service) {
            throw $this->createNotFoundException();
        }
        $content = $serviceManager->getContent($slug, $request->getLocale());
        return $this->render('services/show.html.twig', [
            'service' => $service,
            'content' => $content,
        ]);
    }
}
