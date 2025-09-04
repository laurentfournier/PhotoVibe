<?php

declare(strict_types=1);

namespace App\Service;

use App\Message\TranslateTagMessage;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

final class TagManager
{
    /**
     * @param string[] $supportedLocales
     */
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly TagNormalizer $normalizer,
        private readonly MessageBusInterface $bus,
        private readonly array $supportedLocales,
        private readonly string $defaultLocale,
    ) {
    }

    /**
     * Adds tags to the photo without removing existing links.
     *
     * @return array{0:int,1:int} [countCreated, countLinked]
     */
    public function addTags(int $photoId, array $tags): array
    {
        return $this->store($photoId, $tags);
    }

    /**
     * Replaces all tags for the photo with the provided list.
     *
     * @return array{0:int,1:int} [countCreated, countLinked]
     */
    public function replaceTags(int $photoId, array $tags): array
    {
        $conn = $this->em->getConnection();
        $conn->executeStatement('DELETE FROM photo_tag WHERE photo_id = ?', [$photoId], [ParameterType::INTEGER]);

        return $this->store($photoId, $tags);
    }

    /**
     * @return array{0:int,1:int}
     */
    private function store(int $photoId, array $tags): array
    {
        /** @var Connection $conn */
        $conn = $this->em->getConnection();
        $created = 0;
        $linked = 0;
        $platform = $conn->getDatabasePlatform()->getName();

        $canonMap = [];
        foreach ($tags as $tag) {
            $canonical = $this->normalizer->normalize($tag);
            $canonMap[$tag] = $canonical;
            if ($platform === 'mysql') {
                $sql = 'INSERT INTO tag (canonical_key, source_text, source_locale, word) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE source_text=VALUES(source_text), source_locale=VALUES(source_locale), word=VALUES(word)';
            } else {
                $sql = 'INSERT OR IGNORE INTO tag (canonical_key, source_text, source_locale, word) VALUES (?, ?, ?, ?)';
            }
            $created += $conn->executeStatement($sql, [$canonical, $tag, $this->defaultLocale, $tag]);
        }

        $rows = $conn->fetchAllAssociative('SELECT id, canonical_key FROM tag WHERE canonical_key IN (?)', [array_values($canonMap)], [Connection::PARAM_STR_ARRAY]);
        $ids = [];
        foreach ($rows as $row) {
            $ids[$row['canonical_key']] = (int) $row['id'];
        }

        foreach ($tags as $tag) {
            $canonical = $canonMap[$tag];
            $tagId = $ids[$canonical] ?? null;
            if ($tagId === null) {
                continue;
            }
            if ($platform === 'mysql') {
                $sql = 'INSERT IGNORE INTO photo_tag (photo_id, tag_id) VALUES (?, ?)';
            } else {
                $sql = 'INSERT OR IGNORE INTO photo_tag (photo_id, tag_id) VALUES (?, ?)';
            }
            $linked += $conn->executeStatement($sql, [$photoId, $tagId], [ParameterType::INTEGER, ParameterType::INTEGER]);

            $existing = $conn->fetchFirstColumn('SELECT locale FROM tag_translation WHERE tag_id = ?', [$tagId]);
            $missing = array_diff($this->supportedLocales, $existing, [$this->defaultLocale]);
            if ($missing) {
                $this->bus->dispatch(new TranslateTagMessage($tagId, array_values($missing)));
            }
        }

        return [$created, $linked];
    }
}

