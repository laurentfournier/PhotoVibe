<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\PhotoRepository;
use App\Repository\WatermarkRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MapController extends AbstractController
{
    /**
     * Display the map with photo markers.
     */
    #[Route('/map', name: 'app_map')]
    public function index(
        PhotoRepository $photoRepository,
        WatermarkRepository $watermarkRepository
    ): Response {
        $photos = $photoRepository->findAllForMap();
        $photoData = [];

        foreach ($photos as $photo) {
            $size = @getimagesize($photo['filePath']);
            $coords = $this->extractGps($photo['filePath']);
            $photoData[] = [
                'id' => $photo['id'],
                'country' => $photo['country'],
                'city' => $photo['city'],
                'url' => $this->generateUrl('app_uploaded_file', [
                    'filename' => str_replace('data/upload/', '', $photo['filePath']),
                ]),
                'thumb' => $this->generateUrl('app_thumbnail_file', [
                    'filename' => str_replace('data/upload/', '', $photo['filePath']),
                ]),
                'watermark' => $photo['watermarkColor'],
                'width' => $size[0] ?? 0,
                'height' => $size[1] ?? 0,
                'lat' => $coords['lat'],
                'lng' => $coords['lng'],
            ];
        }

        $response = $this->render('ux_map/index.html.twig', [
            'photos' => $photoData,
            'watermark' => $watermarkRepository->find(1),
        ]);
        $response->setPublic();
        $response->setMaxAge(3600);
        $response->setSharedMaxAge(3600);

        return $response;
    }

    /**
     * Extract GPS coordinates from image EXIF data.
     *
     * @return array{lat: ?float, lng: ?float}
     */
    private function extractGps(string $path): array
    {
        $exif = @exif_read_data($path, 'GPS');
        if (
            !is_array($exif)
            || !isset($exif['GPSLatitude'], $exif['GPSLongitude'])
        ) {
            return ['lat' => null, 'lng' => null];
        }

        $lat = $this->gpsToDecimal($exif['GPSLatitude'], $exif['GPSLatitudeRef'] ?? 'N');
        $lng = $this->gpsToDecimal($exif['GPSLongitude'], $exif['GPSLongitudeRef'] ?? 'E');

        return ['lat' => $lat, 'lng' => $lng];
    }

    private function gpsToDecimal(array $coord, string $hemisphere): float
    {
        $degrees = $this->gpsPartToFloat($coord[0] ?? '0/1');
        $minutes = $this->gpsPartToFloat($coord[1] ?? '0/1');
        $seconds = $this->gpsPartToFloat($coord[2] ?? '0/1');

        $decimal = $degrees + ($minutes / 60) + ($seconds / 3600);

        if (in_array($hemisphere, ['S', 'W'], true)) {
            $decimal *= -1;
        }

        return $decimal;
    }

    private function gpsPartToFloat(string $part): float
    {
        $bits = explode('/', $part);
        if (count($bits) === 2 && (float) $bits[1] !== 0.0) {
            return (float) $bits[0] / (float) $bits[1];
        }

        return (float) $part;
    }
}
