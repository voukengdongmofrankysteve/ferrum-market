<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** The newest Ferrum release on GitHub, so the download buttons never need editing. */
class Releases
{
    public const REPO = 'voukengdongmofrankysteve/vylocode-releases';

    /** Where people go when GitHub cannot be asked. */
    public const PAGE = 'https://github.com/'.self::REPO.'/releases/latest';

    /** kind => how its file name ends */
    public const FILES = [
        'windows' => '/_x64-setup\.exe$/',
        'msi' => '/_x64_en-US\.msi$/',
        'portable' => '/_portable\.zip$/',
        'appimage' => '/\.AppImage$/',
        'deb' => '/\.deb$/',
        'mac' => '/\.dmg$/',
    ];

    /** @return array{version: string, files: array<string, array{url: string, mb: int}>}|null */
    public static function latest(): ?array
    {
        if ($known = Cache::get('ferrum.release')) {
            return $known;
        }

        // after a failure, wait a little so every visitor does not wait for GitHub
        if (Cache::get('ferrum.release.failed')) {
            return null;
        }

        try {
            $r = Http::timeout(4)->withHeaders(['Accept' => 'application/vnd.github+json', 'User-Agent' => 'ferrum-market'])
                ->get('https://api.github.com/repos/'.self::REPO.'/releases/latest');

            if ($r->successful() && is_string($r->json('tag_name'))) {
                $files = [];

                foreach ((array) $r->json('assets') as $asset) {
                    foreach (self::FILES as $kind => $pattern) {
                        $url = (string) ($asset['browser_download_url'] ?? '');

                        if (preg_match($pattern, (string) ($asset['name'] ?? '')) && str_starts_with($url, 'https://github.com/'.self::REPO.'/')) {
                            $files[$kind] = ['url' => $url, 'mb' => (int) round(($asset['size'] ?? 0) / 1048576)];
                        }
                    }
                }

                $release = ['version' => ltrim($r->json('tag_name'), 'v'), 'files' => $files];
                Cache::put('ferrum.release', $release, 900);

                return $release;
            }
        } catch (Throwable $e) {
            report($e);
        }

        Cache::put('ferrum.release.failed', true, 120);

        return null;
    }
}
