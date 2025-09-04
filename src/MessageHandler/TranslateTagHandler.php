<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\TranslateTagMessage;
use App\Repository\TagRepository;
use App\Service\TagTranslationService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class TranslateTagHandler
{
    public function __construct(
        private readonly TagRepository $tags,
        private readonly TagTranslationService $service,
    ) {
    }

    public function __invoke(TranslateTagMessage $message): void
    {
        $tag = $this->tags->find($message->tagId);
        if (!$tag) {
            return;
        }

        $this->service->translate($tag, $message->targetLocales);
    }
}
