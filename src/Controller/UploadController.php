<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class UploadController extends AbstractController
{
    #[Route('/data/upload/{filename}', name: 'app_uploaded_file', requirements: ['filename' => '.+'])]
    public function uploadedFile(string $filename): Response
    {
        $uploadDir = $this->getParameter('kernel.project_dir').'/data/upload/';
        $path = realpath($uploadDir . $filename);
        if ($path === false || !str_starts_with($path, $uploadDir) || !is_file($path)) {
            throw $this->createNotFoundException();
        }

        $response = $this->file($path);
        $response->setPublic();
        $response->setMaxAge(31536000);
        $response->setSharedMaxAge(31536000);

        return $response;
    }

    #[Route('/data/thumb/{filename}', name: 'app_thumbnail_file', requirements: ['filename' => '.+'])]
    public function thumbnailFile(string $filename, Request $request): Response
    {
        $uploadDir = $this->getParameter('kernel.project_dir').'/data/upload/';
        $sourcePath = realpath($uploadDir . $filename);
        if ($sourcePath === false || !str_starts_with($sourcePath, $uploadDir) || !is_file($sourcePath)) {
            throw $this->createNotFoundException();
        }

        $maxDim = max(1, $request->query->getInt('max', 300));
        $thumbDir = $this->getParameter('kernel.project_dir').'/data/thumb/'.$maxDim.'/';
        if (!is_dir($thumbDir) && !mkdir($thumbDir, 0775, true) && !is_dir($thumbDir)) {
            throw new \RuntimeException(sprintf('Directory "%s" could not be created.', $thumbDir));
        }
        $thumbPath = $thumbDir.$filename;

        if (!file_exists($thumbPath)) {
            $info = getimagesize($sourcePath);
            if ($info === false) {
                throw $this->createNotFoundException();
            }

            [$width, $height] = [$info[0], $info[1]];
            $scale = min($maxDim / $width, $maxDim / $height, 1);
            $newWidth = (int) ($width * $scale);
            $newHeight = (int) ($height * $scale);

            switch ($info['mime']) {
                case 'image/jpeg':
                    $src = imagecreatefromjpeg($sourcePath);
                    break;
                case 'image/png':
                    $src = imagecreatefrompng($sourcePath);
                    break;
                default:
                    return $this->file($sourcePath);
            }

            $dst = imagecreatetruecolor($newWidth, $newHeight);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

            switch ($info['mime']) {
                case 'image/jpeg':
                    if (false === imagejpeg($dst, $thumbPath, 85)) {
                        imagedestroy($src);
                        imagedestroy($dst);
                        throw new \RuntimeException('Unable to create JPEG thumbnail.');
                    }
                    break;
                case 'image/png':
                    if (false === imagepng($dst, $thumbPath)) {
                        imagedestroy($src);
                        imagedestroy($dst);
                        throw new \RuntimeException('Unable to create PNG thumbnail.');
                    }
                    break;
            }

            imagedestroy($src);
            imagedestroy($dst);
        }

        $response = $this->file($thumbPath);
        $response->setPublic();
        $response->setMaxAge(31536000);
        $response->setSharedMaxAge(31536000);

        return $response;
    }
}

