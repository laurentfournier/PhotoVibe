<?php
declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Form\AboutType;
use Symfony\Contracts\Translation\TranslatorInterface;
use App\Service\FilesystemHelper;

// English for code only
#[Route('/admin', name: 'admin_dashboard_')]
class AdminAboutController extends AbstractController
{
    #[Route('/about/{locale}', name: 'about', defaults: ['locale' => 'en'])]
    public function edit(Request $request, string $locale, TranslatorInterface $translator, FilesystemHelper $fs): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $aboutFile = $this->getParameter('about_file_' . $locale);
        if (!is_string($aboutFile) || !file_exists($aboutFile)) {
            $aboutFile = $this->getParameter('about_file_en');
        }

        $defaultContent = is_string($aboutFile)
            ? $fs->read((string) $aboutFile, '')
            : '';

        $form = $this->createForm(AboutType::class, ['content' => $defaultContent]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = (array) $form->getData();
            $content = (string) ($data['content'] ?? '');

            try {
                $fs->atomicWrite((string) $aboutFile, $content);
                $this->addFlash('success', $translator->trans('admin.about_updated'));
            } catch (\Throwable $e) {
                $this->addFlash('danger', sprintf('Failed to write about content: %s', $e->getMessage()));
            }

            return $this->redirectToRoute('admin_dashboard_about', ['locale' => $locale]);
        }

        return $this->render('admin/about/edit.html.twig', [
            'aboutForm' => $form->createView(),
            'controllerName' => 'AdminAboutController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/about/edit.html.twig',
        ]);
    }
}
