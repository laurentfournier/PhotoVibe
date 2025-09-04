<?php
namespace App\MessageHandler;

use App\Message\GenerateTagsForDirectory;
use App\Message\GenerateTagsForImage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

#[AsMessageHandler]
final class GenerateTagsForDirectoryHandler
{
    public function __construct(private readonly MessageBusInterface $bus) {}

    public function __invoke(GenerateTagsForDirectory $message): void
    {
        $iter = $message->recursive
            ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator($message->directory, FilesystemIterator::SKIP_DOTS))
            : new \DirectoryIterator($message->directory);

        foreach ($iter as $file) {
            /** @var \SplFileInfo $file */
            if ($file->isFile() && $this->isImage($file->getPathname())) {
                $this->bus->dispatch(new GenerateTagsForImage($file->getPathname()));
            }
        }
    }

    private function isImage(string $path): bool
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return in_array($ext, ['jpg','jpeg','png','webp','gif','bmp','tiff'], true);
    }
}
