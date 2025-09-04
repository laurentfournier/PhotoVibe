<?php
declare(strict_types=1);

namespace App\Service;

final class ServiceManager
{
    private string $servicesFile;
    private string $servicesDir;

    public function __construct(
        private readonly string $pagesDir,
        private readonly FilesystemHelper $fs
    ) {}

    /** @return array<int, array{slug:string,label?:string}> */
    public function getServices(): array
    {
        $json = $this->pagesDir . '/services.json';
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

    public function saveContent(string $slug, string $content, string $locale): void
    {
        $path = $this->pagesDir . '/' . $slug . '.' . $locale . '.html';
        $this->fs->atomicWrite($path, $content);
    }

    public function addService(string $slug, string $title): void
    {
        $services = $this->getServices();
        $services[] = ['slug' => $slug, 'title' => $title];
        file_put_contents($this->servicesFile, json_encode($services, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
