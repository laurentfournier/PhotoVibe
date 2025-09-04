<?php
namespace App\Controller;

use App\Entity\User;
use App\Form\UserAdminType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin', name: 'admin_dashboard_')]
class AdminUsersController extends AbstractController
{
    #[Route('/users', name: 'users')]
    public function index(UserRepository $userRepository): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        return $this->render('admin/users/index.html.twig', [
            'users' => $userRepository->findAllActive(),
            'controllerName' => 'AdminUsersController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/users/index.html.twig',
        ]);
    }

    #[Route('/user/add', name: 'users_add')]
    public function add(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $passwordHasher, TranslatorInterface $translator): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $user = new User();
        $user->setLastConnection(new \DateTime());
        $form = $this->createForm(UserAdminType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();
            if ($plainPassword) {
                $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
            }

            $em->persist($user);
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.user_added'));
            return $this->redirectToRoute('admin_dashboard_users');
        }

        return $this->render('admin/users/edit.html.twig', [
            'editForm' => $form->createView(),
            'controllerName' => 'AdminUsersController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/users/edit.html.twig',
        ]);
    }

    #[Route('/user/{id}/edit', name: 'users_edit', requirements: ['id' => '\\d+'])]
    public function edit(Request $request, User $user, EntityManagerInterface $em, UserPasswordHasherInterface $passwordHasher, TranslatorInterface $translator): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $form = $this->createForm(UserAdminType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();
            if ($plainPassword) {
                $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
            }

            $em->flush();
            $this->addFlash('success', $translator->trans('flash.user_updated'));
            return $this->redirectToRoute('admin_dashboard_users');
        }

        return $this->render('admin/users/edit.html.twig', [
            'editForm' => $form->createView(),
            'controllerName' => 'AdminUsersController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/users/edit.html.twig',
        ]);
    }

    #[Route('/user/{id}/delete', name: 'users_delete', requirements: ['id' => '\\d+'])]
    public function delete(User $user, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $user->setIsDeleted(true);
        $em->flush();
        $this->addFlash('success', $translator->trans('flash.user_deleted'));
        return $this->redirectToRoute('admin_dashboard_users');
    }

    #[Route('/users/bulk-delete', name: 'users_bulk_delete', methods: ['POST'])]
    public function bulkDelete(Request $request, UserRepository $userRepository, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $ids = $request->request->all('ids');
        if ($ids) {
            $users = $userRepository->findBy(['id' => $ids]);
            foreach ($users as $user) {
                $user->setIsDeleted(true);
            }
            $em->flush();
            $this->addFlash('success', $translator->trans('flash.users_deleted'));
        }

        return $this->redirectToRoute('admin_dashboard_users');
    }
}
