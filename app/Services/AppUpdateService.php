<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Native\Desktop\Facades\Shell;
use Symfony\Component\Process\Process;

class AppUpdateService
{
    public const CACHE_KEY = 'madra_app_update_check';

    public const DEFAULT_RELEASE_TAG = 'v0.2.0';

    public const REPOSITORY_SLUG = 'rizqiopel/madra-school-server';

    public const SUPPORT_URL = 'https://trakteer.id/rizqiopel/tip';

    /**
     * Static metadata shared with every Inertia response (100% offline).
     *
     * @return array{
     *     version: string,
     *     release_tag: string,
     *     support_url: string,
     *     repository_url: string,
     *     releases_url: string,
     * }
     */
    public function metadata(): array
    {
        $releaseTag = $this->currentReleaseTag();

        return [
            'version' => $this->normalizeVersion($releaseTag),
            'release_tag' => $releaseTag,
            'support_url' => self::SUPPORT_URL,
            'repository_url' => 'https://github.com/'.self::REPOSITORY_SLUG,
            'releases_url' => 'https://github.com/'.self::REPOSITORY_SLUG.'/releases',
        ];
    }

    public function currentReleaseTag(): string
    {
        $configured = config('nativephp.release_tag');
        if (is_string($configured) && trim($configured) !== '') {
            return trim($configured);
        }

        return self::DEFAULT_RELEASE_TAG;
    }

    /**
     * Check GitHub Releases for a newer version without blocking offline usage.
     *
     * @return array{
     *     status: 'up_to_date'|'update_available'|'offline',
     *     has_update: bool,
     *     current_version: string,
     *     latest_version: string|null,
     *     release_name: string|null,
     *     release_url: string,
     *     published_at: string|null,
     *     checked_at: string,
     *     asset_name: string|null,
     *     asset_download_url: string|null,
     *     asset_size: int|null,
     * }
     */
    public function checkForUpdate(bool $force = false): array
    {
        if ($force) {
            Cache::forget(self::CACHE_KEY);
        }

        /** @var array{status: 'up_to_date'|'update_available'|'offline', has_update: bool, current_version: string, latest_version: string|null, release_name: string|null, release_url: string, published_at: string|null, checked_at: string, asset_name: string|null, asset_download_url: string|null, asset_size: int|null} $result */
        $result = Cache::remember(self::CACHE_KEY, now()->addHours(6), fn (): array => $this->fetchLatestRelease());

        return $result;
    }

    /**
     * @return array{
     *     status: 'up_to_date'|'update_available'|'offline',
     *     has_update: bool,
     *     current_version: string,
     *     latest_version: string|null,
     *     release_name: string|null,
     *     release_url: string,
     *     published_at: string|null,
     *     checked_at: string,
     *     asset_name: string|null,
     *     asset_download_url: string|null,
     *     asset_size: int|null,
     * }
     */
    protected function fetchLatestRelease(): array
    {
        $meta = $this->metadata();
        $currentVersion = $meta['version'];
        $checkedAt = now()->toIso8601String();

        try {
            $response = Http::timeout(4)
                ->connectTimeout(2)
                ->acceptJson()
                ->withUserAgent('MADRA-School-Server/'.$currentVersion)
                ->get('https://api.github.com/repos/'.self::REPOSITORY_SLUG.'/releases', [
                    'per_page' => 10,
                ]);

            if (! $response->successful()) {
                return $this->offlineResult($currentVersion, $meta['releases_url'], $checkedAt);
            }

            $releases = $response->json();
            if (! is_array($releases) || $releases === []) {
                return [
                    'status' => 'up_to_date',
                    'has_update' => false,
                    'current_version' => $currentVersion,
                    'latest_version' => $currentVersion,
                    'release_name' => $meta['release_tag'],
                    'release_url' => $meta['releases_url'],
                    'published_at' => null,
                    'checked_at' => $checkedAt,
                    'asset_name' => null,
                    'asset_download_url' => null,
                    'asset_size' => null,
                ];
            }

            $isCurrentPrerelease = str_contains($currentVersion, '-');
            $best = null;

            foreach ($releases as $release) {
                if (! is_array($release) || ($release['draft'] ?? false) === true) {
                    continue;
                }

                if (! $isCurrentPrerelease && ($release['prerelease'] ?? false) === true) {
                    continue;
                }

                $tag = isset($release['tag_name']) && is_string($release['tag_name'])
                    ? trim($release['tag_name'])
                    : '';

                if ($tag === '') {
                    continue;
                }

                $normalized = $this->normalizeVersion($tag);
                if ($best === null || version_compare($normalized, $best['version'], '>')) {
                    $best = [
                        'version' => $normalized,
                        'release' => $release,
                    ];
                }
            }

            if ($best === null) {
                return [
                    'status' => 'up_to_date',
                    'has_update' => false,
                    'current_version' => $currentVersion,
                    'latest_version' => $currentVersion,
                    'release_name' => $meta['release_tag'],
                    'release_url' => $meta['releases_url'],
                    'published_at' => null,
                    'checked_at' => $checkedAt,
                    'asset_name' => null,
                    'asset_download_url' => null,
                    'asset_size' => null,
                ];
            }

            $bestVersion = $best['version'];
            $bestRelease = $best['release'];
            $hasUpdate = version_compare($bestVersion, $currentVersion, '>');
            $asset = $this->extractInstallerAsset($bestRelease['assets'] ?? null);

            return [
                'status' => $hasUpdate ? 'update_available' : 'up_to_date',
                'has_update' => $hasUpdate,
                'current_version' => $currentVersion,
                'latest_version' => $bestVersion,
                'release_name' => is_string($bestRelease['name'] ?? null) && $bestRelease['name'] !== ''
                    ? $bestRelease['name']
                    : (is_string($bestRelease['tag_name'] ?? null) ? $bestRelease['tag_name'] : 'v'.$bestVersion),
                'release_url' => is_string($bestRelease['html_url'] ?? null) && $bestRelease['html_url'] !== ''
                    ? $bestRelease['html_url']
                    : $meta['releases_url'],
                'published_at' => is_string($bestRelease['published_at'] ?? null) ? $bestRelease['published_at'] : null,
                'checked_at' => $checkedAt,
                'asset_name' => $asset['name'],
                'asset_download_url' => $asset['url'],
                'asset_size' => $asset['size'],
            ];
        } catch (\Throwable) {
            return $this->offlineResult($currentVersion, $meta['releases_url'], $checkedAt);
        }
    }

    /**
     * @return array{name: string|null, url: string|null, size: int|null}
     */
    protected function extractInstallerAsset(mixed $assets): array
    {
        if (! is_array($assets)) {
            return ['name' => null, 'url' => null, 'size' => null];
        }

        foreach ($assets as $asset) {
            if (! is_array($asset)) {
                continue;
            }

            $name = is_string($asset['name'] ?? null) ? trim($asset['name']) : '';
            $url = is_string($asset['browser_download_url'] ?? null) ? trim($asset['browser_download_url']) : '';
            $size = is_numeric($asset['size'] ?? null) ? (int) $asset['size'] : null;

            if ($name !== '' && str_ends_with(strtolower($name), '.exe') && str_starts_with($url, 'https://github.com/'.self::REPOSITORY_SLUG.'/')) {
                return [
                    'name' => $name,
                    'url' => $url,
                    'size' => $size,
                ];
            }
        }

        return ['name' => null, 'url' => null, 'size' => null];
    }

    /**
     * @return array{
     *     status: 'idle'|'downloading'|'completed'|'failed',
     *     filename: string|null,
     *     downloaded_bytes: int,
     *     total_bytes: int,
     *     percent: int,
     *     saved_path: string|null,
     *     error: string|null,
     *     updated_at: string|null,
     * }
     */
    public function getDownloadStatus(): array
    {
        $path = $this->downloadStatusPath();
        if (! File::exists($path)) {
            return $this->emptyDownloadStatus();
        }

        $decoded = json_decode((string) File::get($path), true);
        if (! is_array($decoded)) {
            return $this->emptyDownloadStatus();
        }

        $status = in_array($decoded['status'] ?? null, ['idle', 'downloading', 'completed', 'failed'], true)
            ? (string) $decoded['status']
            : 'idle';

        return [
            'status' => $status,
            'filename' => is_string($decoded['filename'] ?? null) ? $decoded['filename'] : null,
            'downloaded_bytes' => (int) ($decoded['downloaded_bytes'] ?? 0),
            'total_bytes' => (int) ($decoded['total_bytes'] ?? 0),
            'percent' => max(0, min(100, (int) ($decoded['percent'] ?? 0))),
            'saved_path' => is_string($decoded['saved_path'] ?? null) ? $decoded['saved_path'] : null,
            'error' => is_string($decoded['error'] ?? null) ? $decoded['error'] : null,
            'updated_at' => is_string($decoded['updated_at'] ?? null) ? $decoded['updated_at'] : null,
        ];
    }

    /**
     * Unduh installer .exe dari rilis GitHub terbaru dengan pembaruan progres real-time.
     *
     * @return array{
     *     status: 'idle'|'downloading'|'completed'|'failed',
     *     filename: string|null,
     *     downloaded_bytes: int,
     *     total_bytes: int,
     *     percent: int,
     *     saved_path: string|null,
     *     error: string|null,
     *     updated_at: string|null,
     * }
     */
    public function downloadLatestInstaller(): array
    {
        $info = $this->checkForUpdate(false);
        $url = $info['asset_download_url'];
        $filename = $info['asset_name'] !== null ? basename($info['asset_name']) : null;
        $expectedSize = $info['asset_size'] ?? 0;

        if ($url === null || $filename === null || ! str_starts_with($url, 'https://github.com/'.self::REPOSITORY_SLUG.'/')) {
            $failed = [
                'status' => 'failed',
                'filename' => $filename,
                'downloaded_bytes' => 0,
                'total_bytes' => $expectedSize,
                'percent' => 0,
                'saved_path' => null,
                'error' => 'Berkas installer (.exe) tidak ditemukan pada rilis terbaru. Silakan unduh manual dari halaman GitHub Releases.',
                'updated_at' => now()->toIso8601String(),
            ];
            $this->writeDownloadStatus($failed);

            return $failed;
        }

        $targetDir = $this->resolveDownloadDirectory();
        File::ensureDirectoryExists($targetDir);

        $finalPath = $targetDir.DIRECTORY_SEPARATOR.$filename;
        $partPath = $finalPath.'.part';

        $this->writeDownloadStatus([
            'status' => 'downloading',
            'filename' => $filename,
            'downloaded_bytes' => 0,
            'total_bytes' => $expectedSize,
            'percent' => 0,
            'saved_path' => null,
            'error' => null,
            'updated_at' => now()->toIso8601String(),
        ]);

        $lastWriteAt = 0.0;
        $lastPercent = -1;

        try {
            $response = Http::timeout(0)
                ->connectTimeout(15)
                ->withUserAgent('MADRA-School-Server/'.$this->metadata()['version'])
                ->withOptions([
                    'sink' => $partPath,
                    'progress' => function (int|float $downloadTotal, int|float $downloadedBytes) use ($filename, $expectedSize, &$lastWriteAt, &$lastPercent): void {
                        $total = (int) ($downloadTotal > 0 ? $downloadTotal : $expectedSize);
                        $downloaded = (int) $downloadedBytes;
                        $percent = $total > 0 ? (int) min(99, floor(($downloaded / $total) * 100)) : 0;
                        $now = microtime(true);

                        if ($percent !== $lastPercent || ($now - $lastWriteAt) >= 0.3) {
                            $lastPercent = $percent;
                            $lastWriteAt = $now;
                            $this->writeDownloadStatus([
                                'status' => 'downloading',
                                'filename' => $filename,
                                'downloaded_bytes' => $downloaded,
                                'total_bytes' => $total,
                                'percent' => $percent,
                                'saved_path' => null,
                                'error' => null,
                                'updated_at' => now()->toIso8601String(),
                            ]);
                        }
                    },
                ])
                ->get($url);

            if (! $response->successful() || ! File::exists($partPath)) {
                @unlink($partPath);
                $failed = [
                    'status' => 'failed',
                    'filename' => $filename,
                    'downloaded_bytes' => 0,
                    'total_bytes' => $expectedSize,
                    'percent' => 0,
                    'saved_path' => null,
                    'error' => 'Server GitHub mengembalikan status HTTP '.$response->status().'.',
                    'updated_at' => now()->toIso8601String(),
                ];
                $this->writeDownloadStatus($failed);

                return $failed;
            }

            if (File::exists($finalPath)) {
                File::delete($finalPath);
            }
            File::move($partPath, $finalPath);

            $finalSize = (int) File::size($finalPath);
            $completed = [
                'status' => 'completed',
                'filename' => $filename,
                'downloaded_bytes' => $finalSize,
                'total_bytes' => max($finalSize, $expectedSize),
                'percent' => 100,
                'saved_path' => $finalPath,
                'error' => null,
                'updated_at' => now()->toIso8601String(),
            ];
            $this->writeDownloadStatus($completed);

            return $completed;
        } catch (\Throwable $e) {
            @unlink($partPath);
            $failed = [
                'status' => 'failed',
                'filename' => $filename,
                'downloaded_bytes' => 0,
                'total_bytes' => $expectedSize,
                'percent' => 0,
                'saved_path' => null,
                'error' => 'Gagal mengunduh pembaruan: '.$e->getMessage(),
                'updated_at' => now()->toIso8601String(),
            ];
            $this->writeDownloadStatus($failed);

            return $failed;
        }
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function openDownloadedInstaller(bool $runInstaller = false): array
    {
        $status = $this->getDownloadStatus();
        $path = $status['saved_path'];

        if ($status['status'] !== 'completed' || $path === null || ! File::exists($path)) {
            return [
                'ok' => false,
                'message' => 'Berkas installer pembaruan belum ditemukan. Silakan unduh terlebih dahulu.',
            ];
        }

        try {
            if ((bool) config('nativephp-internal.running', false)) {
                if ($runInstaller) {
                    Shell::openFile($path);
                } else {
                    Shell::showInFolder($path);
                }
            } elseif (PHP_OS_FAMILY === 'Windows') {
                if ($runInstaller) {
                    (new Process(['cmd', '/c', 'start', '', $path]))->start();
                } else {
                    (new Process(['explorer.exe', '/select,'.$path]))->start();
                }
            }

            return [
                'ok' => true,
                'message' => $runInstaller
                    ? 'Installer pembaruan sedang dibuka.'
                    : 'Folder unduhan berhasil dibuka.',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Tidak dapat membuka berkas: '.$e->getMessage(),
            ];
        }
    }

    protected function resolveDownloadDirectory(): string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $userProfile = getenv('USERPROFILE');
            if (is_string($userProfile) && $userProfile !== '') {
                $downloads = rtrim($userProfile, '\\/').DIRECTORY_SEPARATOR.'Downloads';
                if (File::isDirectory($downloads) && is_writable($downloads)) {
                    return $downloads;
                }
            }
        }

        return storage_path('app'.DIRECTORY_SEPARATOR.'updates');
    }

    protected function downloadStatusPath(): string
    {
        return storage_path('framework'.DIRECTORY_SEPARATOR.'update-download-status.json');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function writeDownloadStatus(array $data): void
    {
        File::ensureDirectoryExists(dirname($this->downloadStatusPath()));
        File::put($this->downloadStatusPath(), json_encode($data, JSON_UNESCAPED_UNICODE) ?: '{}');
    }

    /**
     * @return array{
     *     status: 'idle',
     *     filename: null,
     *     downloaded_bytes: int,
     *     total_bytes: int,
     *     percent: int,
     *     saved_path: null,
     *     error: null,
     *     updated_at: null,
     * }
     */
    protected function emptyDownloadStatus(): array
    {
        return [
            'status' => 'idle',
            'filename' => null,
            'downloaded_bytes' => 0,
            'total_bytes' => 0,
            'percent' => 0,
            'saved_path' => null,
            'error' => null,
            'updated_at' => null,
        ];
    }

    /**
     * @return array{
     *     status: 'offline',
     *     has_update: false,
     *     current_version: string,
     *     latest_version: null,
     *     release_name: null,
     *     release_url: string,
     *     published_at: null,
     *     checked_at: string,
     *     asset_name: null,
     *     asset_download_url: null,
     *     asset_size: null,
     * }
     */
    protected function offlineResult(string $currentVersion, string $releasesUrl, string $checkedAt): array
    {
        return [
            'status' => 'offline',
            'has_update' => false,
            'current_version' => $currentVersion,
            'latest_version' => null,
            'release_name' => null,
            'release_url' => $releasesUrl,
            'published_at' => null,
            'checked_at' => $checkedAt,
            'asset_name' => null,
            'asset_download_url' => null,
            'asset_size' => null,
        ];
    }

    public function normalizeVersion(string $version): string
    {
        return ltrim(trim($version), 'vV');
    }
}
