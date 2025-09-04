<?php

namespace App\Service;

class SystemInformationService
{
    public function getSystemUsage(): array
    {
        return [
            'cpu' => $this->getCpuUsage(),
            'memory' => $this->getMemoryUsage(),
            'disk' => $this->getDiskUsage(),
        ];
    }

    private function getCpuUsage(): float
    {
        $load = sys_getloadavg();
        $cpuCount = (int) trim((string) shell_exec('nproc'));
        $cpuCount = $cpuCount > 0 ? $cpuCount : 1;
        $usage = ($load[0] / $cpuCount) * 100;
        return round($usage, 2);
    }

    private function getMemoryUsage(): float
    {
        $data = @file_get_contents('/proc/meminfo');
        if ($data === false) {
            return 0.0;
        }
        preg_match('/MemTotal:\\s+(\d+)/', $data, $totalMatches);
        preg_match('/MemAvailable:\\s+(\d+)/', $data, $availableMatches);
        $total = (int) ($totalMatches[1] ?? 1);
        $available = (int) ($availableMatches[1] ?? 0);
        $used = $total - $available;
        $usage = ($used / $total) * 100;
        return round($usage, 2);
    }

    private function getDiskUsage(): float
    {
        $total = @disk_total_space('/') ?: 1;
        $free = @disk_free_space('/') ?: 0;
        $used = $total - $free;
        $usage = ($used / $total) * 100;
        return round($usage, 2);
    }

    public function getSoftwareVersions(): array
    {
        return [
            'Apache' => $this->getAptPackageInfo('apache2'),
            'MySQL' => $this->getMySqlInfo(),
            'PHP' => $this->getPhpInfo(),
            'Symfony' => $this->getSymfonyInfo(),
            'NPM' => $this->getNpmPackageInfo('npm'),
        ];
    }

    private function getPhpInfo(): array
    {
        return [
            'version' => PHP_VERSION,
            'latest' => null,
            'upToDate' => null,
        ];
    }

    private function getSymfonyInfo(): array
    {
        return [
            'version' => \Symfony\Component\HttpKernel\Kernel::VERSION,
            'latest' => null,
            'upToDate' => null,
        ];
    }

    private function getMySqlInfo(): array
    {
        $output = trim((string) shell_exec('mysql --version 2>/dev/null'));
        if ($output && preg_match('/([0-9]+\.[0-9]+\.[0-9]+)/', $output, $matches)) {
            return [
                'version' => $matches[1],
                'latest' => null,
                'upToDate' => null,
            ];
        }

        return ['version' => null, 'latest' => null, 'upToDate' => null];
    }

    private function getAptPackageInfo(string $package): array
    {
        $policy = shell_exec(sprintf('apt-cache policy %s', escapeshellarg($package)));
        if (!$policy) {
            return ['version' => null, 'latest' => null, 'upToDate' => null];
        }
        preg_match('/Installed: ([^\s]+)/', $policy, $installedMatch);
        preg_match('/Candidate: ([^\s]+)/', $policy, $candidateMatch);
        $installed = $installedMatch[1] ?? null;
        $candidate = $candidateMatch[1] ?? null;
        $upToDate = null;
        if ($installed && $candidate) {
            $upToDate = version_compare($installed, $candidate, '>=');
        }
        return [
            'version' => $installed,
            'latest' => $candidate,
            'upToDate' => $upToDate,
        ];
    }

    private function getComposerPackageInfo(string $package): array
    {
        $json = shell_exec(sprintf('composer show %s --format=json 2>/dev/null', escapeshellarg($package)));
        if (!$json) {
            return ['version' => null, 'latest' => null, 'upToDate' => null];
        }
        $data = json_decode($json, true);
        $version = $data['version'] ?? null;
        $latest = $data['latest'] ?? null;
        $upToDate = null;
        if ($version && $latest) {
            $upToDate = version_compare($version, $latest, '>=');
        }
        return [
            'version' => $version,
            'latest' => $latest,
            'upToDate' => $upToDate,
        ];
    }

    private function getNpmPackageInfo(string $package): array
    {
        $version = trim((string) shell_exec(sprintf('%s --version 2>/dev/null', $package)));
        if ($package === 'npm') {
            $latest = trim((string) shell_exec('npm view npm version 2>/dev/null'));
        } else {
            $latest = null;
        }
        $upToDate = null;
        if ($version && $latest) {
            $upToDate = version_compare($version, $latest, '>=');
        }
        return [
            'version' => $version ?: null,
            'latest' => $latest ?: null,
            'upToDate' => $upToDate,
        ];
    }
}
