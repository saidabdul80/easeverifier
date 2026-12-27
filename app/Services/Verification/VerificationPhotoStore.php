<?php

namespace App\Services\Verification;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Moves base64 images found in verification response payloads to private object
 * storage, leaving a small marker in the database, and turns markers back into
 * short-lived signed URLs when the payload is read.
 */
class VerificationPhotoStore
{
    public const MARKER_PREFIX = 'verification-photo:';

    /** Smallest decoded payload treated as a photo, in bytes. */
    private const MIN_IMAGE_BYTES = 100;

    private const SIGNATURES = [
        "\xFF\xD8\xFF" => ['image/jpeg', 'jpg'],
        "\x89PNG\r\n\x1A\n" => ['image/png', 'png'],
        'GIF87a' => ['image/gif', 'gif'],
        'GIF89a' => ['image/gif', 'gif'],
    ];

    /**
     * Photos are only moved when the configured Laravel disk exists and can sign
     * temporary URLs (s3 and S3-compatible disks, or a local disk with 'serve' => true).
     */
    public function enabled(): bool
    {
        $disk = (string) config('services.verification_photos.disk');

        if ($disk === '' || ! is_array($config = config("filesystems.disks.{$disk}"))) {
            return false;
        }

        if (array_key_exists('bucket', $config) && blank($config['bucket'])) {
            return false;
        }

        try {
            return $this->disk()->providesTemporaryUrls();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Upload inline base64 images to storage and replace them with markers.
     *
     * @return array{0: array, 1: list<string>} the new payload and the paths uploaded
     */
    public function extract(array $data, ?string $reference = null, int|string|null $clientId = null): array
    {
        if (! $this->enabled()) {
            return [$data, []];
        }

        $uploaded = [];
        // One folder per client, by month: {prefix}/client-{id}/{Y}/{m}/{reference}-{field}-{random}.{ext}
        $client = filled($clientId) ? 'client-'.Str::slug((string) $clientId) : 'client-unassigned';
        $basename = $this->prefix().'/'.$client.'/'.now()->format('Y/m').'/'.Str::slug($reference ?: (string) Str::uuid());

        $data = $this->walk($data, function (string $value, string $keyPath) use ($basename, &$uploaded): string {
            if (! $image = $this->decodeImage($value)) {
                return $value;
            }

            [$bytes, $mime, $extension] = $image;
            $path = $basename.'-'.(Str::slug($keyPath) ?: 'photo').'-'.Str::lower(Str::random(10)).'.'.$extension;

            try {
                // 'mimetype' and 'visibility' are driver-neutral Flysystem options.
                if (! $this->disk()->put($path, $bytes, ['mimetype' => $mime, 'visibility' => 'private'])) {
                    throw new \RuntimeException('Storage put returned false.');
                }
            } catch (Throwable $exception) {
                Log::warning('Unable to move verification photo to storage; keeping it inline.', [
                    'key' => $keyPath,
                    'exception' => $exception->getMessage(),
                ]);

                return $value;
            }

            $uploaded[] = $path;

            return self::MARKER_PREFIX.$path;
        });

        return [$data, $uploaded];
    }

    /**
     * Replace stored markers with signed URLs that expire after the configured TTL.
     */
    public function hydrate(array $data): array
    {
        return $this->walk($data, function (string $value): ?string {
            if (! str_starts_with($value, self::MARKER_PREFIX)) {
                return $value;
            }

            try {
                return $this->disk()->temporaryUrl(
                    substr($value, strlen(self::MARKER_PREFIX)),
                    now()->addMinutes(max(1, (int) config('services.verification_photos.url_ttl_minutes', 15))),
                );
            } catch (Throwable $exception) {
                Log::warning('Unable to sign verification photo URL.', ['exception' => $exception->getMessage()]);

                return null;
            }
        });
    }

    /**
     * Turn signed URLs produced by hydrate() back into markers, so a hydrated
     * payload that is saved again never persists an expiring URL. Matches any
     * disk's signed URL for a file under the photo prefix.
     */
    public function dehydrate(array $data): array
    {
        $pattern = '#^https?://[^?\#]*?/('.preg_quote($this->prefix(), '#').'/[^?\#]+\.(?:jpg|png|gif|webp))\?.+#i';

        return $this->walk($data, function (string $value) use ($pattern): string {
            return preg_match($pattern, $value, $matches)
                ? self::MARKER_PREFIX.rawurldecode($matches[1])
                : $value;
        });
    }

    /**
     * Count inline images and their decoded size without uploading anything.
     *
     * @return array{count: int, bytes: int}
     */
    public function scan(array $data): array
    {
        $count = 0;
        $bytes = 0;

        $this->walk($data, function (string $value) use (&$count, &$bytes): string {
            if ($image = $this->decodeImage($value)) {
                $count++;
                $bytes += strlen($image[0]);
            }

            return $value;
        });

        return ['count' => $count, 'bytes' => $bytes];
    }

    public function delete(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        try {
            $this->disk()->delete($paths);
        } catch (Throwable $exception) {
            Log::warning('Unable to delete orphaned verification photos.', ['paths' => $paths, 'exception' => $exception->getMessage()]);
        }
    }

    /**
     * @return array{0: string, 1: string, 2: string}|null decoded bytes, mime type and extension
     */
    public function decodeImage(string $value): ?array
    {
        if (strlen($value) < self::MIN_IMAGE_BYTES) {
            return null;
        }

        if (preg_match('#^data:image/[a-z0-9.+-]+;base64,#i', $value, $matches)) {
            $value = substr($value, strlen($matches[0]));
        }

        $value = preg_replace('/\s+/', '', $value) ?? '';

        if ($value === '' || ! preg_match('#^[A-Za-z0-9+/]+={0,2}$#', $value)) {
            return null;
        }

        $bytes = base64_decode($value, true);

        if ($bytes === false || strlen($bytes) < self::MIN_IMAGE_BYTES) {
            return null;
        }

        foreach (self::SIGNATURES as $signature => [$mime, $extension]) {
            if (str_starts_with($bytes, $signature)) {
                return [$bytes, $mime, $extension];
            }
        }

        if (str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP') {
            return [$bytes, 'image/webp', 'webp'];
        }

        return null;
    }

    private function walk(array $data, callable $callback, string $path = ''): array
    {
        foreach ($data as $key => $value) {
            $keyPath = $path === '' ? (string) $key : $path.'.'.$key;

            if (is_array($value)) {
                $data[$key] = $this->walk($value, $callback, $keyPath);
            } elseif (is_string($value)) {
                $data[$key] = $callback($value, $keyPath);
            }
        }

        return $data;
    }

    private function prefix(): string
    {
        return trim((string) config('services.verification_photos.prefix', 'verification-photos'), '/');
    }

    private function disk(): FilesystemAdapter
    {
        return Storage::disk((string) config('services.verification_photos.disk'));
    }
}
