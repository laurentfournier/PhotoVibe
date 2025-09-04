<?php
namespace App\Tests\AI;

use App\AI\ImageContentFactory;
use PHPUnit\Framework\TestCase;

class ImageContentFactoryTest extends TestCase
{
    public function testBuildFromPathShrinksImage(): void
    {
        $factory = new ImageContentFactory();

        $img = imagecreatetruecolor(1200, 600);
        $path = tempnam(sys_get_temp_dir(), 'jpg');
        imagejpeg($img, $path);
        imagedestroy($img);

        $content = $factory->buildFromPath($path);

        $this->assertSame('input_image', $content['type']);
        $this->assertArrayHasKey('image_url', $content);
        $this->assertIsString($content['image_url']);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $content['image_url']);

        $data = explode(',', $content['image_url'], 2)[1];
        $decoded = base64_decode($data);
        $res = imagecreatefromstring($decoded);
        $this->assertSame(1024, imagesx($res));
        $this->assertSame(512, imagesy($res));
        imagedestroy($res);
        unlink($path);
    }
}
