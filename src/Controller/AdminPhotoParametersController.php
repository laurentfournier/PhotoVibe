<?php
namespace App\Controller;

use App\Entity\Colorimetry;
use App\Entity\Location;
use App\Entity\Tag;
use App\Entity\Type;
use App\Form\ColorimetryType as ColorimetryForm;
use App\Form\LocationType as LocationForm;
use App\Form\TagType as TagForm;
use App\Form\TypeType as TypeForm;
use App\Repository\ColorimetryRepository;
use App\Repository\LocationRepository;
use App\Repository\TagRepository;
use App\Repository\TypeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/photo-parameters', name: 'admin_dashboard_photo_parameters_')]
class AdminPhotoParametersController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(ColorimetryRepository $colorimetryRepository, LocationRepository $locationRepository, TagRepository $tagRepository, TypeRepository $typeRepository): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        return $this->render('admin/photo_parameters/index.html.twig', [
            'colorimetries' => $colorimetryRepository->findAllActive(),
            'locations' => $locationRepository->findAllActive(),
            'tags' => $tagRepository->findAllActive(),
            'types' => $typeRepository->findAllActive(),
            'controllerName' => 'AdminPhotoParametersController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/photo_parameters/index.html.twig',
        ]);
    }

    #[Route('/colorimetry/add', name: 'colorimetry_add')]
    public function addColorimetry(Request $request, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $colorimetry = new Colorimetry();
        $form = $this->createForm(ColorimetryForm::class, $colorimetry);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($colorimetry);
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.colorimetry_added'));
            return $this->redirectToRoute('admin_dashboard_photo_parameters_index');
        }

        return $this->render('admin/photo_parameters/edit.html.twig', [
            'editForm' => $form->createView(),
            'parameterLabel' => 'admin.colorimetry',
            'controllerName' => 'AdminPhotoParametersController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/photo_parameters/edit.html.twig',
        ]);
    }

    #[Route('/colorimetry/{id}/edit', name: 'colorimetry_edit', requirements: ['id' => '\d+'])]
    public function editColorimetry(Request $request, Colorimetry $colorimetry, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $form = $this->createForm(ColorimetryForm::class, $colorimetry);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.colorimetry_updated'));
            return $this->redirectToRoute('admin_dashboard_photo_parameters_index');
        }

        return $this->render('admin/photo_parameters/edit.html.twig', [
            'editForm' => $form->createView(),
            'parameterLabel' => 'admin.colorimetry',
            'controllerName' => 'AdminPhotoParametersController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/photo_parameters/edit.html.twig',
        ]);
    }

    #[Route('/location/add', name: 'location_add')]
    public function addLocation(Request $request, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $location = new Location();
        $form = $this->createForm(LocationForm::class, $location);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($location);
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.location_added'));
            return $this->redirectToRoute('admin_dashboard_photo_parameters_index');
        }

        return $this->render('admin/photo_parameters/edit.html.twig', [
            'editForm' => $form->createView(),
            'parameterLabel' => 'admin.location',
            'controllerName' => 'AdminPhotoParametersController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/photo_parameters/edit.html.twig',
        ]);
    }

    #[Route('/location/{id}/edit', name: 'location_edit', requirements: ['id' => '\d+'])]
    public function editLocation(Request $request, Location $location, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $form = $this->createForm(LocationForm::class, $location);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.location_updated'));
            return $this->redirectToRoute('admin_dashboard_photo_parameters_index');
        }

        return $this->render('admin/photo_parameters/edit.html.twig', [
            'editForm' => $form->createView(),
            'parameterLabel' => 'admin.location',
            'controllerName' => 'AdminPhotoParametersController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/photo_parameters/edit.html.twig',
        ]);
    }

    #[Route('/tag/add', name: 'tag_add')]
    public function addTag(Request $request, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $tag = new Tag();
        $form = $this->createForm(TagForm::class, $tag);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($tag);
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.tag_added'));
            return $this->redirectToRoute('admin_dashboard_photo_parameters_index');
        }

        return $this->render('admin/photo_parameters/edit.html.twig', [
            'editForm' => $form->createView(),
            'parameterLabel' => 'admin.tag',
            'controllerName' => 'AdminPhotoParametersController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/photo_parameters/edit.html.twig',
        ]);
    }

    #[Route('/tag/{id}/edit', name: 'tag_edit', requirements: ['id' => '\d+'])]
    public function editTag(Request $request, Tag $tag, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $form = $this->createForm(TagForm::class, $tag);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.tag_updated'));
            return $this->redirectToRoute('admin_dashboard_photo_parameters_index');
        }

        return $this->render('admin/photo_parameters/edit.html.twig', [
            'editForm' => $form->createView(),
            'parameterLabel' => 'admin.tag',
            'controllerName' => 'AdminPhotoParametersController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/photo_parameters/edit.html.twig',
        ]);
    }

    #[Route('/type/add', name: 'type_add')]
    public function addType(Request $request, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $type = new Type();
        $form = $this->createForm(TypeForm::class, $type);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($type);
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.type_added'));
            return $this->redirectToRoute('admin_dashboard_photo_parameters_index');
        }

        return $this->render('admin/photo_parameters/edit.html.twig', [
            'editForm' => $form->createView(),
            'parameterLabel' => 'admin.type',
            'controllerName' => 'AdminPhotoParametersController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/photo_parameters/edit.html.twig',
        ]);
    }

    #[Route('/type/{id}/edit', name: 'type_edit', requirements: ['id' => '\d+'])]
    public function editType(Request $request, Type $type, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $form = $this->createForm(TypeForm::class, $type);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.type_updated'));
            return $this->redirectToRoute('admin_dashboard_photo_parameters_index');
        }

        return $this->render('admin/photo_parameters/edit.html.twig', [
            'editForm' => $form->createView(),
            'parameterLabel' => 'admin.type',
            'controllerName' => 'AdminPhotoParametersController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/photo_parameters/edit.html.twig',
        ]);
    }

    #[Route('/colorimetry/{id}/delete', name: 'colorimetry_delete', requirements: ['id' => '\\d+'])]
    public function deleteColorimetry(Colorimetry $colorimetry, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $colorimetry->setIsDeleted(true);
        $em->flush();
        $this->addFlash('success', $translator->trans('flash.colorimetry_deleted'));
        return $this->redirectToRoute('admin_dashboard_photo_parameters_index');
    }

    #[Route('/colorimetry/bulk-delete', name: 'colorimetry_bulk_delete', methods: ['POST'])]
    public function bulkDeleteColorimetry(Request $request, ColorimetryRepository $colorimetryRepository, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $ids = $request->request->all('ids');
        if ($ids) {
            $items = $colorimetryRepository->findBy(['id' => $ids]);
            foreach ($items as $item) {
                $item->setIsDeleted(true);
            }
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.colorimetries_deleted'));
        }

        return $this->redirectToRoute('admin_dashboard_photo_parameters_index');
    }

    #[Route('/location/{id}/delete', name: 'location_delete', requirements: ['id' => '\\d+'])]
    public function deleteLocation(Location $location, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $location->setIsDeleted(true);
        $em->flush();
        $this->addFlash('success', $translator->trans('flash.location_deleted'));
        return $this->redirectToRoute('admin_dashboard_photo_parameters_index');
    }

    #[Route('/location/bulk-delete', name: 'location_bulk_delete', methods: ['POST'])]
    public function bulkDeleteLocation(Request $request, LocationRepository $locationRepository, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $ids = $request->request->all('ids');
        if ($ids) {
            $items = $locationRepository->findBy(['id' => $ids]);
            foreach ($items as $item) {
                $item->setIsDeleted(true);
            }
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.locations_deleted'));
        }

        return $this->redirectToRoute('admin_dashboard_photo_parameters_index');
    }

    #[Route('/tag/{id}/delete', name: 'tag_delete', requirements: ['id' => '\\d+'])]
    public function deleteTag(Tag $tag, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $tag->setIsDeleted(true);
        $em->flush();
        $this->addFlash('success', $translator->trans('flash.tag_deleted'));
        return $this->redirectToRoute('admin_dashboard_photo_parameters_index');
    }

    #[Route('/tag/bulk-delete', name: 'tag_bulk_delete', methods: ['POST'])]
    public function bulkDeleteTag(Request $request, TagRepository $tagRepository, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $ids = $request->request->all('ids');
        if ($ids) {
            $items = $tagRepository->findBy(['id' => $ids]);
            foreach ($items as $item) {
                $item->setIsDeleted(true);
            }
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.tags_deleted'));
        }

        return $this->redirectToRoute('admin_dashboard_photo_parameters_index');
    }

    #[Route('/type/{id}/delete', name: 'type_delete', requirements: ['id' => '\\d+'])]
    public function deleteType(Type $type, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $type->setIsDeleted(true);
        $em->flush();
        $this->addFlash('success', $translator->trans('flash.type_deleted'));
        return $this->redirectToRoute('admin_dashboard_photo_parameters_index');
    }

    #[Route('/type/bulk-delete', name: 'type_bulk_delete', methods: ['POST'])]
    public function bulkDeleteType(Request $request, TypeRepository $typeRepository, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $ids = $request->request->all('ids');
        if ($ids) {
            $items = $typeRepository->findBy(['id' => $ids]);
            foreach ($items as $item) {
                $item->setIsDeleted(true);
            }
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.types_deleted'));
        }

        return $this->redirectToRoute('admin_dashboard_photo_parameters_index');
    }
}
