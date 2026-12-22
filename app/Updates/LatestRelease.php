<?php

namespace App\Updates;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Reads which version the published app image currently is. Nothing is downloaded or changed.
 * ARK only asks when an administrator presses the button for it.
 *
 * Checked against ghcr.io on 2026-12-22:
 *   GET /token?scope=repository:<image>:pull      anonymous token for a public image
 *   GET /v2/<image>/manifests/latest               an index with one manifest per platform
 *   GET /v2/<image>/manifests/<digest>             the manifest of one platform, names the config blob
 *   GET /v2/<image>/blobs/<digest>                 the config with the environment of the image
 */
class LatestRelease
{
    private const CACHE_KEY = 'ark.update.latest';

    private const ACCEPT = 'application/vnd.oci.image.index.v1+json, application/vnd.docker.distribution.manifest.list.v2+json, '
        .'application/vnd.oci.image.manifest.v1+json, application/vnd.docker.distribution.manifest.v2+json';

    /**
     * @return array{version: string, build_date: string}
     *
     * @throws UpdateCheckFailed
     */
    public function fetch(): array
    {
        if (preg_match('#^([a-z0-9.-]+)/([a-z0-9._/-]+)$#', (string) config('ark.update_image'), $match) !== 1) {
            throw new UpdateCheckFailed('No image is configured for the update check.');
        }

        [, $host, $image] = $match;
        $base = 'https://'.$host.'/v2/'.$image;

        try {
            $token = $this->request()->get('https://'.$host.'/token', ['scope' => 'repository:'.$image.':pull'])->throw()->json('token');
            $registry = fn (): PendingRequest => $this->request()->withToken((string) $token)->withHeaders(['Accept' => self::ACCEPT]);

            $manifest = $registry()->get($base.'/manifests/latest')->throw()->json();

            if (isset($manifest['manifests'])) {
                $platform = collect($manifest['manifests'])
                    ->first(fn (array $entry) => ($entry['platform']['os'] ?? '') === 'linux' && ($entry['platform']['architecture'] ?? 'unknown') !== 'unknown');
                $manifest = $registry()->get($base.'/manifests/'.($platform['digest'] ?? ''))->throw()->json();
            }

            $environment = $registry()->get($base.'/blobs/'.($manifest['config']['digest'] ?? ''))->throw()->json('config.Env');
        } catch (Throwable $e) {
            throw new UpdateCheckFailed('The registry could not be asked.', previous: $e);
        }

        $values = collect((array) $environment)->mapWithKeys(function ($line) {
            [$name, $value] = array_pad(explode('=', (string) $line, 2), 2, '');

            return [$name => $value];
        });

        if (preg_match('/^[0-9a-f]{7,40}$/', (string) $values->get('ARK_VERSION')) !== 1) {
            throw new UpdateCheckFailed('The published image does not name its version.');
        }

        $latest = [
            'version' => substr($values->get('ARK_VERSION'), 0, 7),
            'build_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $values->get('ARK_BUILD_DATE')) === 1 ? $values->get('ARK_BUILD_DATE') : '',
        ];

        Cache::forever(self::CACHE_KEY, $latest);

        return $latest;
    }

    /**
     * The newer version found by the last check, as long as it is not the running one.
     *
     * @return array{version: string, build_date: string}|null
     */
    public static function knownNewer(): ?array
    {
        $latest = Cache::get(self::CACHE_KEY);

        return is_array($latest) && self::isNewer($latest) ? $latest : null;
    }

    /**
     * @param  array{version: string, build_date: string}  $latest
     */
    public static function isNewer(array $latest): bool
    {
        $running = (string) config('ark.version');

        if ($running === '' || $latest['version'] === $running) {
            return false;
        }

        // Images are only ever published forwards. A day that lies behind means an old answer.
        return $latest['build_date'] === '' || config('ark.build_date') === '' || $latest['build_date'] >= config('ark.build_date');
    }

    private function request(): PendingRequest
    {
        return Http::timeout(15)->connectTimeout(5);
    }
}
