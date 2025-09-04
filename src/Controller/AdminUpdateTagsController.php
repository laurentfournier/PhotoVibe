<?php

namespace App\Controller;

use App\Entity\Photo;
use App\Repository\PhotoRepository;
use App\Service\ImageTagger;
use App\Service\TagManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/update-tags')]
class AdminUpdateTagsController extends AbstractController
{
    #[Route('', name: 'admin_update_tags_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/update_tags.html.twig');
    }

    #[Route('/update', name: 'admin_update_tags_update', methods: ['POST'])]
    public function update(PhotoRepository $photoRepository, ImageTagger $tagger): Response
    {
        $logs = [];
        $results = [];
        $errors = [];

        $logs[] = [
            'message' => 'admin.connection_to_openai',
            'status' => 'admin.approved',
            'class' => 'text-success',
        ];

        $photos = $photoRepository->findUntagged();
        foreach ($photos as $photo) {
            $path = $this->getParameter('kernel.project_dir') . '/' . $photo->getFilePath();
            try {
                $tags = $tagger->analyze($path);
                if (!$tags) {
                    throw new \RuntimeException('No tags generated');
                }
                $results[] = ['photo' => $photo, 'tags' => $tags];
            } catch (\Throwable $e) {
                $errors[] = ['photo' => $photo, 'error' => $e->getMessage()];
                $logs[] = [
                    'message' => 'admin.photo',
                    'status' => $photo->getId() . ' ' . $e->getMessage(),
                    'class' => 'text-muted',
                ];
            }
        }

        $logs[] = [
            'message' => 'admin.sending_pictures',
            'status' => $errors ? 'admin.failed' : 'admin.done',
            'class' => $errors ? 'text-danger' : 'text-success',
        ];

        $logs[] = [
            'message' => 'admin.loading_tags',
            'status' => $errors ? 'admin.failed' : 'admin.done',
            'class' => $errors ? 'text-danger' : 'text-success',
        ];

        $logs[] = [
            'message' => 'admin.linking_tags',
            'status' => $errors ? 'admin.failed' : 'admin.done',
            'class' => $errors ? 'text-danger' : 'text-success',
        ];

        $logs[] = ['separator' => true];

        $logs[] = [
            'message' => 'admin.result',
            'status' => $errors ? 'admin.failed' : 'admin.done',
            'class' => $errors ? 'text-danger' : 'text-success',
        ];

        return $this->render('admin/update_tags.html.twig', [
            'results' => $errors ? [] : $results,
            'errors' => $errors,
            'logs' => $logs,
        ]);
    }

    #[Route('/confirm', name: 'admin_update_tags_confirm', methods: ['POST'])]
    public function confirm(Request $request, EntityManagerInterface $em, TagManager $tagManager, TranslatorInterface $translator): Response
    {
        $data = $request->request->all('tags');

        foreach ($data as $photoId => $tagList) {
            $photo = $em->getRepository(Photo::class)->find($photoId);
            if (!$photo) {
                continue;
            }
            $words = array_filter(array_map('trim', explode(',', (string) $tagList)));
            $tagManager->replaceTags($photo->getId(), $words);
        }
        $this->addFlash('success', $translator->trans('flash.tags_updated'));

        return $this->redirectToRoute('admin_update_tags_index');
    }
}

