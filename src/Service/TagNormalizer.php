<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\String\Slugger\AsciiSlugger;

final class TagNormalizer
{
    private AsciiSlugger $slugger;

    /**
     * Instantiate the normalizer with an ASCII slugger.
     */
    public function __construct()
    {
        $this->slugger = new AsciiSlugger();
    }

    /**
     * Normalize a tag for comparison.
     *
     * Converts the tag to a lowercase ASCII slug and strips trailing numeric
     * suffixes such as "-1".
     */
    public function normalize(string $tag): string
    {
        $slug = strtolower($this->slugger->slug($tag)->toString());

        return (string) preg_replace('/-(?:\\d+)?$/', '', $slug);
    }
}
