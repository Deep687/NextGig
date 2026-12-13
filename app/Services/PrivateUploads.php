<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class PrivateUploads
{
    private const UNAVAILABLE = 'File storage is temporarily unavailable. Please try again in a moment.';

    // Only wrap disk operations. Never log object paths, file content or provider messages.
    private static function run(string $operation, callable $callback): mixed
    {
        try {
            return $callback(Storage::disk('uploads'));
        } catch (Exception $e) {
            Log::warning('uploads.failed', ['operation' => $operation, 'exception' => $e::class]);
            throw new RuntimeException(self::UNAVAILABLE, 0, $e);
        }
    }

    public static function lastModified(string $path): ?int
    {
        try {
            return self::run('metadata', fn ($disk) => $disk->exists($path) ? $disk->lastModified($path) : null);
        } catch (RuntimeException) {
            // A missing resume preview must not prevent browsing a job.
            return null;
        }
    }

    public static function exists(string $path): bool
    {
        try {
            return self::run('exists', fn ($disk) => $disk->exists($path));
        } catch (RuntimeException) {
            throw ValidationException::withMessages(['resume' => self::UNAVAILABLE]);
        }
    }

    public static function write(string $field, string $path, string $contents): void
    {
        self::persist($field, 'write', fn ($disk) => $contents !== '' && $disk->put($path, $contents));
    }

    public static function copyResume(string $source, string $destination): void
    {
        self::persist('resume', 'copy', fn ($disk) => $disk->copy($source, $destination));
    }

    private static function persist(string $field, string $operation, callable $callback): void
    {
        try {
            self::run($operation, function ($disk) use ($callback) {
                if (! $callback($disk)) {
                    throw new RuntimeException('Write failed');
                }
            });
        } catch (RuntimeException) {
            throw ValidationException::withMessages([$field => self::UNAVAILABLE]);
        }
    }

    public static function discard(string $path): void
    {
        try {
            self::run('delete', function ($disk) use ($path) {
                if (! $disk->delete($path)) {
                    throw new RuntimeException('Delete failed');
                }
            });
        } catch (RuntimeException) {
            // Already logged. A cleanup failure should not undo a successful save.
        }
    }

    public static function download(?string $path): string
    {
        abort_if(blank($path), 404);
        try {
            // Read the bounded PDF or avatar before sending headers or marking it viewed.
            $bytes = self::run('read', function ($disk) use ($path) {
                if (! $disk->exists($path)) {
                    return null;
                }
                $data = $disk->get($path);
                if (! is_string($data) || $data === '') {
                    throw new RuntimeException('Read failed');
                }

                return $data;
            });
        } catch (RuntimeException) {
            abort(503, self::UNAVAILABLE);
        }
        abort_if($bytes === null, 404);

        return $bytes;
    }
}
