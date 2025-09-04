<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Form\FormError;
use Doctrine\ORM\EntityManagerInterface;
use App\Form\RegistrationType;
use App\Form\ProfileType;
use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class UserController extends AbstractController
{
    #[Route('/user', name: 'app_user')]
    public function index(Request $request, UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $entityManager, TranslatorInterface $translator): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $form = $this->createForm(ProfileType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $plainPassword = $form->get('plainPassword')->getData();
            if ($plainPassword) {
                $currentPassword = $form->get('currentPassword')->getData();
                if (!$passwordHasher->isPasswordValid($user, (string) $currentPassword)) {
                    $form->get('currentPassword')->addError(new FormError($translator->trans('flash.wrong_current_password')));
                }
            }

            if ($form->isValid()) {
                if ($plainPassword) {
                    $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
                }

                $entityManager->flush();

                $this->addFlash('success', $translator->trans('flash.profile_updated'));

                return $this->redirectToRoute('app_user');
            }
        }

        $projectDir = $this->getParameter('kernel.project_dir');

        return $this->render('user/index.html.twig', [
            'profileForm' => $form->createView(),
            'controllerName' => 'UserController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/user/index.html.twig',
        ]);
    }

    #[Route('/register', name: 'app_register')]
    /**
     * Handle user registration and send a verification email.
     */
    public function register(Request $request, UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $entityManager, MailerInterface $mailer, TranslatorInterface $translator, UrlGeneratorInterface $urlGenerator): Response
    {
        $user = new User();
        $form = $this->createForm(RegistrationType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->setPassword($passwordHasher->hashPassword($user, $form->get('plainPassword')->getData()));
            $user->setRoles(['ROLE_USER']);
            $user->setLastConnection(new \DateTime());
            $user->setVerificationToken(bin2hex(random_bytes(32)));

            $entityManager->persist($user);
            $entityManager->flush();

            $verificationUrl = $urlGenerator->generate('app_verify_email', ['token' => $user->getVerificationToken()], UrlGeneratorInterface::ABSOLUTE_URL);

            $email = (new TemplatedEmail())
                ->from('noreply@laurent-fournier.be')
                ->to($user->getEmail() ?? '')
                ->subject($translator->trans('register.email_subject'))
                ->htmlTemplate('emails/verify_email.html.twig')
                ->context(['verificationUrl' => $verificationUrl]);

            $mailer->send($email);

            $this->addFlash('success', $translator->trans('flash.registration_check_email'));

            return $this->redirectToRoute('app_login');
        }

        $projectDir = $this->getParameter('kernel.project_dir');

        return $this->render('user/register.html.twig', [
            'registrationForm' => $form->createView(),
            'controllerName' => 'UserController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/user/register.html.twig',
        ]);
    }

    #[Route('/verify/{token}', name: 'app_verify_email')]
    /**
     * Validate a user's email address using the provided token.
     */
    public function verifyEmail(string $token, UserRepository $userRepository, EntityManagerInterface $entityManager, TranslatorInterface $translator): Response
    {
        $user = $userRepository->findOneBy(['verificationToken' => $token]);

        if (!$user instanceof User) {
            $this->addFlash('danger', $translator->trans('flash.invalid_verification'));

            return $this->redirectToRoute('app_login');
        }

        $user->setIsVerified(true);
        $user->setVerificationToken(null);
        $entityManager->flush();

        $this->addFlash('success', $translator->trans('flash.email_verified'));

        return $this->redirectToRoute('app_login');
    }
}
