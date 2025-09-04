<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Tag;
use App\Entity\TagTranslation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

final class TagTranslationService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SluggerInterface $slugger,
        private readonly ChatGptClientInterface $chatGpt,
    ) {
    }

    /**
     * @param string[] $targetLocales
     */
    public function translate(Tag $tag, array $targetLocales): void
    {
        $text = $tag->getSourceText();
        if ($text === null || trim($text) === '') {
            $text = $tag->getWord();
            if ($text === null || trim($text) === '') {
                return;
            }
        }

        $existing     = array_map(fn(TagTranslation $t) => $t->getLocale(), $tag->getTranslations()->toArray());
        $missing      = array_diff($targetLocales, $existing);
        $sourceLocale = $tag->getSourceLocale() ?? 'en';
        $repo         = $this->em->getRepository(TagTranslation::class);
        foreach ($missing as $locale) {
            $translated = trim($this->chatGpt->translate($text, $sourceLocale, $locale));
            if ($translated === '') {
                continue;
            }

            $baseSlug = strtolower($this->slugger->slug($translated)->toString());
            $slug     = $baseSlug;
            $i        = 1;
            while ($repo->findOneBy(['slug' => $slug, 'locale' => $locale]) !== null) {
                $slug = sprintf('%s-%d', $baseSlug, $i++);
            }

            $translation = (new TagTranslation())
                ->setLocale($locale)
                ->setText($translated)
                ->setSlug($slug)
                ->setApproved(false);
            $tag->addTranslation($translation);
            $this->em->persist($translation);
        }
        $this->em->flush();
    }
}
