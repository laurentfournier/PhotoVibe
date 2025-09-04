<?php
declare(strict_types=1);

namespace App\Controller;

use App\Form\HomeType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use App\Service\FilesystemHelper;

// English for code only
#[Route('/admin', name: 'admin_dashboard_')]
class AdminHomeController extends AbstractController
{
    #[Route('/home/{locale}', name: 'home', defaults: ['locale' => 'en'])]
    public function edit(Request $request, string $locale, TranslatorInterface $translator, FilesystemHelper $fs): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $file = $this->getParameter('home_file_' . $locale);
        if (!is_string($file) || !file_exists($file)) {
            $file = $this->getParameter('home_file_en');
        }

        $defaultContent = is_string($file)
            ? $fs->read((string) $file, (string) $translator->trans('home.welcome'))
            : (string) $translator->trans('home.welcome');

        $form = $this->createForm(HomeType::class, ['content' => $defaultContent]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = (array) $form->getData();
            $content = (string) ($data['content'] ?? '');

            try {
                $fs->atomicWrite((string) $file, $content);
                $this->addFlash('success', $translator->trans('admin.home_updated'));
            } catch (\Throwable $e) {
                $this->addFlash('danger', sprintf('Failed to write home content: %s', $e->getMessage()));
            }

            return $this->redirectToRoute('admin_dashboard_home', ['locale' => $locale]);
        }

        return $this->render('admin/home/edit.html.twig', [
            'homeForm' => $form->createView(),
            'controllerName' => 'AdminHomeController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/home/edit.html.twig',
        ]);
    }
}

