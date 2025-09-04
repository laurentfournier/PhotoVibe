<?php
namespace App\Controller;

use App\Entity\Watermark;
use App\Form\WatermarkType;
use App\Repository\WatermarkRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin', name: 'admin_dashboard_')]
class AdminWatermarkController extends AbstractController
{
    #[Route('/watermark', name: 'watermark')]
    public function index(Request $request, WatermarkRepository $repo, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $watermark = $repo->find(1);
        if (!$watermark) {
            $watermark = new Watermark();
        }
        $form = $this->createForm(WatermarkType::class, $watermark);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $uploadDir = $projectDir.'/data/upload/watermark/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $whiteFile = $form->get('white')->getData();
            $removeWhite = $form->get('removeWhite')->getData();
            if ($removeWhite) {
                if ($watermark->getWhitePath()) {
                    @unlink($projectDir.'/'.$watermark->getWhitePath());
                }
                $watermark->setWhitePath(null);
            } elseif ($whiteFile instanceof UploadedFile) {
                $filename = uniqid('white_').'.'.$whiteFile->guessExtension();
                $whiteFile->move($uploadDir, $filename);
                $watermark->setWhitePath('data/upload/watermark/'.$filename);
            }

            $blackFile = $form->get('black')->getData();
            $removeBlack = $form->get('removeBlack')->getData();
            if ($removeBlack) {
                if ($watermark->getBlackPath()) {
                    @unlink($projectDir.'/'.$watermark->getBlackPath());
                }
                $watermark->setBlackPath(null);
            } elseif ($blackFile instanceof UploadedFile) {
                $filename = uniqid('black_').'.'.$blackFile->guessExtension();
                $blackFile->move($uploadDir, $filename);
                $watermark->setBlackPath('data/upload/watermark/'.$filename);
            }

            $em->persist($watermark);
            $em->flush();

            $this->addFlash('success', $translator->trans('flash.watermark_updated'));

            return $this->redirectToRoute('admin_dashboard_watermark');
        }

        return $this->render('admin/watermark/index.html.twig', [
            'form' => $form->createView(),
            'watermark' => $watermark,
            'controllerName' => 'AdminWatermarkController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/watermark/index.html.twig',
        ]);
    }
}
