<?php
namespace App\Message;

final class GenerateTagsForDirectory
{
    public function __construct(
        public readonly string $directory,
        public readonly bool $recursive = true
    ) {}
}
