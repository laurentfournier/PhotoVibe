<?php
declare(strict_types=1);

namespace App\Service;

final class FilesystemHelper
{
    /** @var string[] */
    private array $allowedRoots;

    /**
     * @param string[] $allowedRoots Absolute directories where reads/writes are allowed.
     */
    public function __construct(array $allowedRoots)
    {
        $this->allowedRoots = array_values(array_filter($allowedRoots, 'is_string'));
    }

    public function read(string $path, string $default = ''): string
    {
        $this->assertPathAllowed($path);
        if (@is_file($path) && @is_readable($path)) {
            $data = @file_get_contents($path);
            return ($data === false) ? $default : (string) $data;
        }
        return $default;
    }

    /**
     * Atomic write in the same directory (tempnam + LOCK_EX + rename).
     * Throws RuntimeException on error.
     */
    public function atomicWrite(string $path, string $content): void
    {
        $this->assertPathAllowed($path);

        $dir = \dirname($path);
        if (!is_dir($dir)) {
            throw new \RuntimeException(sprintf('Directory does not exist: %s', $dir));
        }
        if (!is_writable($dir)) {
            throw new \RuntimeException(sprintf('Directory not writable: %s', $dir));
        }

        $tmp = @tempnam($dir, basename($path) . '.tmp.');
        if ($tmp === false) {
            throw new \RuntimeException('Could not create temporary file.');
        }

        try {
            if (@file_put_contents($tmp, $content, LOCK_EX) === false) {
                throw new \RuntimeException('file_put_contents failed.');
            }
            if (!@rename($tmp, $path)) {
                throw new \RuntimeException('Atomic rename failed.');
            }
            @chmod($path, 0664);
        } finally {
            @is_file($tmp) && @unlink($tmp);
        }
    }

    /** @param array<string,mixed> $data */
    public function writeJson(string $path, array $data): void
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new \RuntimeException('json_encode failed.');
        }
        $this->atomicWrite($path, $json . PHP_EOL);
    }

    /** @return array<string,mixed> */
    public function readJson(string $path, array $default = []): array
    {
        $raw = $this->read($path, '');
        if ($raw === '') {
            return $default;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : $default;
    }

    private function assertPathAllowed(string $path): void
    {
        // allow both realpath() and the raw path (useful when file doesn't exist yet)
        $real = realpath($path) ?: $path;
        $real = rtrim(str_replace('\\', '/', $real), '/');

        foreach ($this->allowedRoots as $root) {
            $r = realpath($root) ?: $root;
            $r = rtrim(str_replace('\\', '/', $r), '/');

            if ($real === $r || str_starts_with($real . '/', $r . '/')) {
                return;
            }
        }

        throw new \RuntimeException(sprintf('Read/Write outside allowed roots: %s', $path));
    }
}
