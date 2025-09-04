<?php
declare(strict_types=1);

namespace App\Controller;

use App\Form\FooterContentType;
use App\Service\FooterManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/footer', name: 'admin_footer_')]
class AdminFooterController extends AbstractController
{
    #[Route('/', name: 'index')]
    public function index(Request $request, FooterManager $footerManager): Response
    {
        $pages = $footerManager->getPages();
        $selectedSlug = $request->query->get('slug', $pages[0]['slug'] ?? null);

        $form = $this->createForm(
            FooterContentType::class,
            [
                'slug' => $selectedSlug,
                'content' => '',
            ],
            [
                'pages' => $pages,
            ]
        );

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = (array) $form->getData();

            try {
                $footerManager->saveContent(
                    (string) $data['slug'],
                    (string) $data['content'],
                    $request->getLocale()
                );
                $this->addFlash('success', 'Saved.');
            } catch (\Throwable $e) {
                $this->addFlash('danger', sprintf('Failed to write footer content: %s', $e->getMessage()));
            }

            return $this->redirectToRoute('admin_footer_index', ['slug' => $data['slug']]);
        }

        // Only prefill from disk on initial GET (not after submission)
        if (!$form->isSubmitted()) {
            $selected = $form->get('slug')->getData() ?: $selectedSlug;
            if ($selected) {
                $content = $footerManager->getContent((string) $selected, $request->getLocale());
                $form->get('content')->setData($content);
            }
        }

        return $this->render('admin/footer/edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
