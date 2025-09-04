<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\TagRepository;
use App\Service\TagTranslationService;

final class TagTranslationUpdater
{
    /**
     * @param string[] $supportedLocales
     */
    public function __construct(
        private readonly TagRepository $tags,
        private readonly TagTranslationService $service,
        private readonly array $supportedLocales,
    ) {
    }

    /**
     * @return array{output: string[], errors: string[]}
     */
    public function update(): array
    {
        $output = [];
        $errors = [];
        foreach ($this->tags->findAll() as $tag) {
            $tagId = $tag->getId();
            try {
                $existing = array_map(fn($t) => $t->getLocale(), $tag->getTranslations()->toArray());
                $missing = array_diff($this->supportedLocales, $existing, [$tag->getSourceLocale()]);
                if (!$missing) {
                    continue;
                }
                $this->service->translate($tag, array_values($missing));
                $output[] = sprintf('Tag %d: translated for locales %s', $tagId, implode(',', $missing));
            } catch (\Throwable $e) {
                $errors[] = sprintf('Tag %d: %s', $tagId, $e->getMessage());
                $this->tags->getEntityManager()->clear();
            }
        }
        return ['output' => $output, 'errors' => $errors];
    }
}
