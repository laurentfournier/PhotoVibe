<?php
declare(strict_types=1);

namespace App\Service;

final class FooterManager
{
    public function __construct(
        private readonly string $pagesDir,
        private readonly FilesystemHelper $fs
    ) {}

    /** @return array<int, array{slug:string,label?:string}> */
    public function getPages(): array
    {
        $json = $this->pagesDir . '/pages.json';
        return $this->fs->readJson($json, []);
    }

    public function getContent(string $slug, string $locale): string
    {
        $path = $this->pagesDir . '/' . $slug . '.' . $locale . '.html';
        if (!@is_file($path)) {
            $path = $this->pagesDir . '/' . $slug . '.en.html';
        }
        return $this->fs->read($path, '');
    }

    public function saveContent(string $slug, string $content, string $locale = 'en'): void
    {
        $path = $this->pagesDir . '/' . $slug . '.' . $locale . '.html';
        $this->fs->atomicWrite($path, $content);
    }
}
