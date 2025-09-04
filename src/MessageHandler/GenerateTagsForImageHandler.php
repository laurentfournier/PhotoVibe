<?php
namespace App\MessageHandler;

use App\Message\GenerateTagsForImage;
use App\Repository\PhotoRepository;
use App\Service\ImageTagService;
use App\Service\TagManager;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class GenerateTagsForImageHandler
{
    public function __construct(
        private readonly ImageTagService $tagger,
        private readonly PhotoRepository $photos,
        private readonly TagManager $tagManager,
        #[Autowire('%kernel.project_dir%')] private readonly string $projectDir,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function __invoke(GenerateTagsForImage $message): void
    {
        $tags = $this->tagger->generateTagsFromImage($message->imagePath);

        $relativePath = str_starts_with($message->imagePath, $this->projectDir . '/')
            ? substr($message->imagePath, strlen($this->projectDir . '/'))
            : $message->imagePath;

        $photo = $this->photos->findOneBy(['filePath' => $relativePath]);
        if (!$photo) {
            $this->logger?->warning('Photo not found for tagging', [
                'path' => $message->imagePath,
            ]);

            return;
        }
        [$created, $linked] = $this->tagManager->addTags($photo->getId(), $tags);

        $this->logger?->info('Tags generated', [
            'image' => $message->imagePath,
            'tags' => $tags,
            'count_created' => $created,
            'count_linked' => $linked,
        ]);
    }
}
