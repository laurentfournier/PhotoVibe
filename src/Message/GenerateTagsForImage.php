<?php
namespace App\Message;

final class GenerateTagsForImage
{
    public function __construct(public readonly string $imagePath) {}
}
