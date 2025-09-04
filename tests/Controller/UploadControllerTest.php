<?php
declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class UploadControllerTest extends WebTestCase
{
    public function testThumbnailRespectsRequestedMaxSize(): void
    {
        $client = static::createClient();
        $projectDir = static::getContainer()->getParameter('kernel.project_dir');

        $uploadDir = $projectDir . '/data/upload';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $source = imagecreatetruecolor(400, 200);
        imagejpeg($source, $uploadDir . '/test.jpg');
        imagedestroy($source);

        $client->request('GET', '/data/thumb/test.jpg?max=100');
        self::assertResponseIsSuccessful();

        $thumbPath = $projectDir . '/data/thumb/100/test.jpg';
        self::assertFileExists($thumbPath);
        $info = getimagesize($thumbPath);
        self::assertSame(100, $info[0]);
        self::assertSame(50, $info[1]);

        unlink($uploadDir . '/test.jpg');
        unlink($thumbPath);
        rmdir($projectDir . '/data/thumb/100');
    }
}
