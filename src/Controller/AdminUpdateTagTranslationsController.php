<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\TagTranslationUpdater;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/update-tag-translations')]
class AdminUpdateTagTranslationsController extends AbstractController
{
    #[Route('', name: 'admin_update_tag_translations_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/update_tag_translations.html.twig');
    }

    #[Route('/run', name: 'admin_update_tag_translations_run', methods: ['POST'])]
    public function run(TagTranslationUpdater $updater): Response
    {
        $result = $updater->update();

        return $this->render('admin/update_tag_translations.html.twig', [
            'output' => $result['output'],
            'errors' => $result['errors'],
        ]);
    }
}
