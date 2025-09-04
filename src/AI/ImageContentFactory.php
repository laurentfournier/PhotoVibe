<?php
namespace App\AI;

final class ImageContentFactory
{
    public function __construct()
    {
    }

    /**
     * Builds a content item for the Responses API from a local path.
     * Returns an `input_image` item with a data URL.
     */
    public function buildFromPath(string $imagePath): array
    {
        if (!is_file($imagePath)) {
            throw new \InvalidArgumentException("Image not found: {$imagePath}");
        }

        $size = filesize($imagePath) ?: 0;
        if ($size > 20 * 1024 * 1024) {
            throw new \InvalidArgumentException("Image too large ({$size} bytes). Limit ~20MB.");
        }

        $mime    = (new \finfo(\FILEINFO_MIME_TYPE))->file($imagePath) ?: 'image/jpeg';
        $contents = (string) file_get_contents($imagePath);

        $b64 = $this->shrinkImage($contents, $mime);

        $dataUrl = sprintf('data:%s;base64,%s', $mime, $b64);

        return [
            'type'      => 'input_image',
            'image_url' => $dataUrl,
        ];
    }

    private function shrinkImage(string $contents, string &$mime): string
    {
        $src = @imagecreatefromstring($contents);
        if ($src === false) {
            return base64_encode($contents);
        }

        $width  = imagesx($src);
        $height = imagesy($src);
        $maxDim = 1024;
        $scale  = min(1.0, $maxDim / max($width, $height));
        $newW   = max(1, (int) ($width * $scale));
        $newH   = max(1, (int) ($height * $scale));

        if ($scale < 1) {
            $dst = imagecreatetruecolor($newW, $newH);
            if ($mime === 'image/png') {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
            }
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);
            imagedestroy($src);
            $src = $dst;
        }

        ob_start();
        if ($mime === 'image/png') {
            imagepng($src, null, 6);
        } else {
            imagejpeg($src, null, 75);
            $mime = 'image/jpeg';
        }
        $data = (string) ob_get_clean();

        imagedestroy($src);

        return base64_encode($data);
    }
}
