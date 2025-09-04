<?php

namespace App\Message;

final class TranslateTagMessage
{
    /** @param string[] $targetLocales */
    public function __construct(
        public readonly int $tagId,
        public readonly array $targetLocales,
    ) {
    }
}
