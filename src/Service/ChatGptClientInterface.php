<?php

declare(strict_types=1);

namespace App\Service;

interface ChatGptClientInterface
{
    /**
     * @param array<int, array<string, mixed>> $contentItems
     * @param array<string, mixed> $options
     */
    public function respond(array $contentItems, array $options = []): string;

    public function translate(string $text, string $sourceLocale, string $targetLocale): string;
}
