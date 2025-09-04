<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Process\Process;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin', name: 'admin_dashboard_')]
class AdminTestsController extends AbstractController
{
    #[Route('/tests', name: 'tests', methods: ['GET', 'POST'])]
    public function index(Request $request, TranslatorInterface $translator): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $testsDir = $projectDir . '/tests';

        $testFiles = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($testsDir, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), 'Test.php')) {
                $testFiles[] = substr($file->getPathname(), strlen($testsDir) + 1);
            }
        }
        if (file_exists($testsDir . '/debug-openai-image.sh')) {
            $testFiles[] = 'debug-openai-image.sh';
        }
        sort($testFiles);

        $output = null;
        $errorOutput = null;
        $selectedTest = 'all';

        if ($request->isMethod('POST')) {
            $selectedTest = $request->request->get('test', 'all');

            if ($selectedTest === 'debug-openai-image.sh') {
                $uploadedFile = $request->files->get('image');

                if ($uploadedFile) {
                    $tempPath = tempnam(sys_get_temp_dir(), 'test-image-');
                    $uploadedFile->move(
                        \dirname($tempPath),
                        \basename($tempPath)
                    );
                    $process = new Process([
                        'bash',
                        $testsDir . '/debug-openai-image.sh',
                        $tempPath,
                    ], $projectDir);
                    $process->run();
                    $output = $process->getOutput();
                    $errorOutput = $process->getErrorOutput();
                    @unlink($tempPath);
                } else {
                    $errorOutput = $translator->trans('admin.no_image_provided');
                }
            } else {
                $testPath = $selectedTest === 'all'
                    ? 'tests'
                    : 'tests/' . $selectedTest;
                $process = new Process([
                    './vendor/bin/phpunit',
                    $testPath,
                ], $projectDir);
                $process->run();
                $output = $process->getOutput();
                $errorOutput = $process->getErrorOutput();
            }
        }

        return $this->render('admin/tests/index.html.twig', [
            'output' => $output,
            'errorOutput' => $errorOutput,
            'tests' => $testFiles,
            'selectedTest' => $selectedTest,
            'controllerName' => 'AdminTestsController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/admin/tests/index.html.twig',
        ]);
    }
}

