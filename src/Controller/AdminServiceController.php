<?php
declare(strict_types=1);

namespace App\Controller;

use App\Form\ServiceContentType;
use App\Form\ServiceNewType;
use App\Service\ServiceManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

// English for code only
#[Route('/admin/services', name: 'admin_services_')]
class AdminServiceController extends AbstractController
{
    #[Route('/', name: 'index')]
    public function index(Request $request, \App\Service\ServiceManager $serviceManager): Response
    {
        $services = $serviceManager->getServices();
        $selectedSlug = $request->query->get('slug', $services[0]['slug'] ?? null);

        $form = $this->createForm(ServiceContentType::class, [
            'slug' => $selectedSlug,
            'content' => '',
        ], [
            'services' => $services,
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            try {
                $serviceManager->saveContent((string) $data['slug'], (string) $data['content'], $request->getLocale());
                $this->addFlash('success', 'Service updated');
            } catch (\Throwable $e) {
                $this->addFlash('danger', sprintf('Failed to write service content: %s', $e->getMessage()));
            }

            return $this->redirectToRoute('admin_services_index', ['slug' => $data['slug']]);
        }

        if (!$form->isSubmitted()) {
            $selected = $form->get('slug')->getData() ?: $selectedSlug;
            if ($selected) {
                $content = $serviceManager->getContent((string) $selected, $request->getLocale());
                $form->get('content')->setData($content);
            }
        }

        return $this->render('admin/services/edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/new', name: 'new')]
    public function new(Request $request, ServiceManager $serviceManager): Response
    {
        $form = $this->createForm(ServiceNewType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $serviceManager->addService((string) $data['slug'], (string) $data['title']);
            $serviceManager->saveContent((string) $data['slug'], (string) $data['content'], $request->getLocale());
            $this->addFlash('success', 'Service created');
            return $this->redirectToRoute('admin_services_index', ['slug' => $data['slug']]);
        }

        return $this->render('admin/services/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
