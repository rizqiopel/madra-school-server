<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class AppUpdateService
{
    public const CACHE_KEY = 'madra_app_update_check';

    public const DEFAULT_RELEASE_TAG = 'v0.1.0';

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
     * }
     */
    public function checkForUpdate(bool $force = false): array
    {
        if ($force) {
            Cache::forget(self::CACHE_KEY);
        }

        /** @var array{status: 'up_to_date'|'update_available'|'offline', has_update: bool, current_version: string, latest_version: string|null, release_name: string|null, release_url: string, published_at: string|null, checked_at: string} $result */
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
                ];
            }

            $bestVersion = $best['version'];
            $bestRelease = $best['release'];
            $hasUpdate = version_compare($bestVersion, $currentVersion, '>');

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
            ];
        } catch (\Throwable) {
            return $this->offlineResult($currentVersion, $meta['releases_url'], $checkedAt);
        }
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
        ];
    }

    public function normalizeVersion(string $version): string
    {
        return ltrim(trim($version), 'vV');
    }
}
