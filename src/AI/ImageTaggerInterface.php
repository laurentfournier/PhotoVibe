<?php
namespace App\AI;

interface ImageTaggerInterface
{
    /** @return string[] lowercase, unique, cleaned tags */
    public function generateTagsFromImage(string $imagePath, int $maxTags = 12): array;
}
