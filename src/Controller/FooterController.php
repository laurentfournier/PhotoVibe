<?php
namespace App\Controller;

use App\Service\FooterManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class FooterController extends AbstractController
{
    #[Route('/footer/{slug}', name: 'app_footer_show')]
    public function show(string $slug, Request $request, FooterManager $footerManager): Response
    {
        $pages = $footerManager->getPages();
        $page = null;
        foreach ($pages as $p) {
            if ($p['slug'] === $slug) {
                $page = $p;
                break;
            }
        }
        if (!$page) {
            throw $this->createNotFoundException();
        }
        $content = $footerManager->getContent($slug, $request->getLocale());
        return $this->render('footer/show.html.twig', [
            'page' => $page,
            'content' => $content,
        ]);
    }
}
