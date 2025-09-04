<?php
namespace App\Controller;

use App\Entity\Photo;
use App\Entity\PhotoTag;
use App\Entity\Tag;
use App\Form\PhotoType;
use App\Form\PhotoBatchUploadType;
use App\Form\PhotoBatchType;
use App\Form\PhotoBulkEditType;
use App\Repository\PhotoRepository;
use App\Service\ImageTagger;
use App\Service\TagManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin', name: 'admin_dashboard_')]
class AdminPhotosController extends AbstractController
{
    #[Route('/photos', name: 'photos')]
    public function index(PhotoRepository $photoRepository): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        return $this->render('admin/photos/index.html.twig', [
            'photos' => $photoRepository->findAllActive(),
            'controllerName' => 'AdminPhotosController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/photos/index.html.twig',
        ]);
    }

    #[Route('/photo/add', name: 'photo_add')]
    public function add(Request $request, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $photo = new Photo();
        $photo->setUploadDate(new \DateTime());
        $form = $this->createForm(PhotoType::class, $photo);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $uploadedFile = $form->get('file')->getData();
            if ($uploadedFile instanceof UploadedFile) {
                $uploadDir = $this->getParameter('kernel.project_dir').'/data/upload/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $filename = uniqid().'.'.$uploadedFile->guessExtension();
                $uploadedFile->move($uploadDir, $filename);
                $photo->setFilePath('data/upload/'.$filename);
            }
            $tagsText = trim((string) $form->get('tags')->getData());
            $words = $tagsText === '' ? [] : array_unique(preg_split('/\s+/', $tagsText));
            foreach ($words as $word) {
                if ($word === '') {
                    continue;
                }
                $tag = $em->getRepository(Tag::class)->findOneBy(['word' => $word]);
                if (!$tag) {
                    $tag = new Tag();
                    $tag->setWord($word);
                    $em->persist($tag);
                }
                $photoTag = new PhotoTag();
                $photoTag->setPhoto($photo);
                $photoTag->setTag($tag);
                $em->persist($photoTag);
                $photo->addPhotoTag($photoTag);
            }
            $em->persist($photo);
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.photo_added'));
            return $this->redirectToRoute('admin_dashboard_photos');
        }

        return $this->render('admin/photos/edit.html.twig', [
            'editForm' => $form->createView(),
            'controllerName' => 'AdminPhotosController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/photos/edit.html.twig',
        ]);
    }

    #[Route('/photo/{id}/delete', name: 'photo_delete', requirements: ['id' => '\\d+'])]
    public function delete(Photo $photo, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $photo->setIsDeleted(true);
        $em->flush();
        $this->addFlash('success', $translator->trans('flash.photo_deleted'));
        return $this->redirectToRoute('admin_dashboard_photos');
    }

    #[Route('/photos/bulk-delete', name: 'photos_bulk_delete', methods: ['POST'])]
    public function bulkDelete(Request $request, PhotoRepository $photoRepository, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $ids = $request->request->all('ids');
        if ($ids) {
            $photos = $photoRepository->findBy(['id' => $ids]);
            foreach ($photos as $photo) {
                $photo->setIsDeleted(true);
            }
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.photos_deleted'));
        }

        return $this->redirectToRoute('admin_dashboard_photos');
    }

    #[Route('/photo/{id}/update-tags', name: 'photo_update_tags', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function updateTags(Photo $photo, ImageTagger $tagger, TagManager $tagManager, TranslatorInterface $translator): Response
    {
        [$logs, $results, $errors] = $this->processTagUpdate([$photo], $tagger, $tagManager);
        if (!$errors) {
            $this->addFlash('success', $translator->trans('flash.tags_updated'));
        }

        return $this->render('admin/photos/update_tags_modal.html.twig', [
            'logs' => $logs,
            'results' => $results,
            'errors' => $errors,
            'redoPath' => $this->generateUrl('admin_dashboard_photo_update_tags', ['id' => $photo->getId()]),
        ]);
    }

    #[Route('/photos/bulk-update-tags', name: 'photos_bulk_update_tags', methods: ['POST'])]
    public function bulkUpdateTags(Request $request, PhotoRepository $photoRepository, ImageTagger $tagger, TagManager $tagManager, TranslatorInterface $translator): Response
    {
        $ids = $request->request->all('ids');
        $photos = $ids ? $photoRepository->findBy(['id' => $ids]) : [];
        [$logs, $results, $errors] = $this->processTagUpdate($photos, $tagger, $tagManager);
        if (!$errors) {
            $this->addFlash('success', $translator->trans('flash.tags_updated'));
        }

        return $this->render('admin/photos/update_tags_modal.html.twig', [
            'logs' => $logs,
            'results' => $results,
            'errors' => $errors,
            'redoPath' => $this->generateUrl('admin_dashboard_photos_bulk_update_tags'),
            'ids' => $ids,
        ]);
    }

    #[Route('/photo/{id}/edit', name: 'photo_edit', requirements: ['id' => '\\d+'])]
    public function edit(Request $request, Photo $photo, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $form = $this->createForm(PhotoType::class, $photo);
        $existingTags = [];
        foreach ($photo->getPhotoTags() as $photoTag) {
            $existingTags[] = $photoTag->getTag()->getWord();
        }
        $form->get('tags')->setData(implode(' ', $existingTags));
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $uploadedFile = $form->get('file')->getData();
            if ($uploadedFile instanceof UploadedFile) {
                $uploadDir = $this->getParameter('kernel.project_dir').'/data/upload/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $filename = uniqid().'.'.$uploadedFile->guessExtension();
                $uploadedFile->move($uploadDir, $filename);
                $photo->setFilePath('data/upload/'.$filename);
            }
            foreach ($photo->getPhotoTags() as $photoTag) {
                $em->remove($photoTag);
            }
            $photo->getPhotoTags()->clear();

            $tagsText = trim((string) $form->get('tags')->getData());
            $words = $tagsText === '' ? [] : array_unique(preg_split('/\s+/', $tagsText));
            foreach ($words as $word) {
                if ($word === '') {
                    continue;
                }
                $tag = $em->getRepository(Tag::class)->findOneBy(['word' => $word]);
                if (!$tag) {
                    $tag = new Tag();
                    $tag->setWord($word);
                    $em->persist($tag);
                }
                $photoTag = new PhotoTag();
                $photoTag->setPhoto($photo);
                $photoTag->setTag($tag);
                $em->persist($photoTag);
                $photo->addPhotoTag($photoTag);
            }

            $em->flush();
            $this->addFlash('success', $translator->trans('flash.photo_updated'));
            return $this->redirectToRoute('admin_dashboard_photos');
        }

        return $this->render('admin/photos/edit.html.twig', [
            'editForm' => $form->createView(),
            'controllerName' => 'AdminPhotosController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/photos/edit.html.twig',
        ]);
    }

    #[Route('/photos/bulk-edit', name: 'photos_bulk_edit', methods: ['GET', 'POST'])]
    public function bulkEdit(Request $request, PhotoRepository $photoRepository, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $ids = $request->get('ids', []);
        if (!$ids) {
            return $this->redirectToRoute('admin_dashboard_photos');
        }

        $projectDir = $this->getParameter('kernel.project_dir');
        $form = $this->createForm(PhotoBulkEditType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $tagsText = trim((string) $form->get('tags')->getData());
            $models = $form->get('models')->getData();
            $photos = $photoRepository->findBy(['id' => $ids]);
            foreach ($photos as $photo) {
                if ($data['type']) {
                    $photo->setType($data['type']);
                }
                if ($data['location']) {
                    $photo->setLocation($data['location']);
                }
                if ($data['city']) {
                    $photo->setCity($data['city']);
                }
                if ($data['colorimetry']) {
                    $photo->setColorimetry($data['colorimetry']);
                }
                if (!empty($data['watermarkColor'])) {
                    $photo->setWatermarkColor($data['watermarkColor']);
                }
                if ($tagsText !== '') {
                    foreach ($photo->getPhotoTags() as $photoTag) {
                        $em->remove($photoTag);
                    }
                    $photo->getPhotoTags()->clear();
                    $words = array_unique(preg_split('/\s+/', $tagsText));
                    foreach ($words as $word) {
                        if ($word === '') {
                            continue;
                        }
                        $tag = $em->getRepository(Tag::class)->findOneBy(['word' => $word]);
                        if (!$tag) {
                            $tag = new Tag();
                            $tag->setWord($word);
                            $em->persist($tag);
                        }
                        $photoTag = new PhotoTag();
                        $photoTag->setPhoto($photo);
                        $photoTag->setTag($tag);
                        $em->persist($photoTag);
                        $photo->addPhotoTag($photoTag);
                    }
                }
                if ($models && count($models) > 0) {
                    $photo->getModels()->clear();
                    foreach ($models as $model) {
                        $photo->addModel($model);
                    }
                }
            }
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.photos_updated'));
            return $this->redirectToRoute('admin_dashboard_photos');
        }

        return $this->render('admin/photos/bulk_edit.html.twig', [
            'editForm' => $form->createView(),
            'ids' => $ids,
            'controllerName' => 'AdminPhotosController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/photos/bulk_edit.html.twig',
        ]);
    }

    #[Route('/photos/import', name: 'photos_import')]
    public function import(Request $request, SessionInterface $session): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $form = $this->createForm(PhotoBatchUploadType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $files = $form->get('files')->getData();
            if ($files instanceof UploadedFile) {
                $files = [$files];
            }
            $uploadDir = $this->getParameter('kernel.project_dir').'/data/upload/tmp/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $paths = [];
            foreach ($files as $file) {
                if ($file instanceof UploadedFile) {
                    $filename = uniqid().'.'.$file->guessExtension();
                    $file->move($uploadDir, $filename);
                    $paths[] = 'data/upload/tmp/'.$filename;
                }
            }
            $session->set('import_files', $paths);
            return $this->redirectToRoute('admin_dashboard_photos_import_edit');
        }

        return $this->render('admin/photos/import.html.twig', [
            'form' => $form->createView(),
            'controllerName' => 'AdminPhotosController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/photos/import.html.twig',
        ]);
    }

    #[Route('/photos/import/edit', name: 'photos_import_edit')]
    public function importEdit(Request $request, SessionInterface $session, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $paths = $session->get('import_files', []);
        if (empty($paths)) {
            return $this->redirectToRoute('admin_dashboard_photos_import');
        }

        $photos = [];
        foreach ($paths as $path) {
            $photo = new Photo();
            $photo->setFilePath($path);
            $photo->setUploadDate(new \DateTime());
            $photo->setDownloadCount(0);
            $photos[] = $photo;
        }

        $form = $this->createForm(PhotoBatchType::class, ['photos' => $photos]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $applyBulk = $form->get('apply_bulk')->getData();
            $bulkData = $form->get('bulk')->getData();
            if ($applyBulk && is_array($bulkData)) {
                foreach ($data['photos'] as $photo) {
                    $photo->setType($bulkData['type']);
                    $photo->setLocation($bulkData['location']);
                    $photo->setCity($bulkData['city']);
                    $photo->setColorimetry($bulkData['colorimetry']);
                    $photo->setWatermarkColor($bulkData['watermarkColor']);
                    foreach ($bulkData['photoTags'] as $tag) {
                        $photo->addPhotoTag($tag);
                    }
                    foreach ($bulkData['models'] as $model) {
                        $photo->addModel($model);
                    }
                }
            }
            $uploadDir = $this->getParameter('kernel.project_dir').'/data/upload/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            foreach ($data['photos'] as $photo) {
                $tmp = $photo->getFilePath();
                $filename = basename($tmp);
                rename($this->getParameter('kernel.project_dir').'/'.$tmp, $uploadDir.$filename);
                $photo->setFilePath('data/upload/'.$filename);
                $em->persist($photo);
            }
            $em->flush();
            $session->remove('import_files');
            $this->addFlash('success', $translator->trans('flash.photos_added'));
            return $this->redirectToRoute('admin_dashboard_photos');
        }

        return $this->render('admin/photos/import_edit.html.twig', [
            'form' => $form->createView(),
            'controllerName' => 'AdminPhotosController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/photos/import_edit.html.twig',
        ]);
    }

    /**
     * @param Photo[] $photos
     * @return array{0: array, 1: array, 2: array}
     */
    private function processTagUpdate(array $photos, ImageTagger $tagger, TagManager $tagManager): array
    {
        $logs = [];
        $results = [];
        $errors = [];

        $logs[] = [
            'message' => 'admin.connection_to_openai',
            'status' => 'admin.approved',
            'class' => 'text-success',
        ];

        foreach ($photos as $photo) {
            $path = $this->getParameter('kernel.project_dir') . '/' . $photo->getFilePath();
            try {
                $tags = $tagger->analyze($path);
                if (!$tags) {
                    throw new \RuntimeException('No tags generated');
                }
                $tagManager->replaceTags($photo->getId(), $tags);
                $results[] = ['photo' => $photo, 'tags' => $tags];
            } catch (\Throwable $e) {
                $errors[] = ['photo' => $photo, 'error' => $e->getMessage()];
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

        return [$logs, $results, $errors];
    }
}
