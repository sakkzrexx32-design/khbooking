<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class ObjectStorage
{
    public const APP_NAME = 'vs18store';

    private static function url(string $path): string
    {
        $base = rtrim(trim((string) getenv('INTEGRATION_PROXY_URL')) ?: 'https://integrations.emergentagent.com', '/');

        return $base.'/objstore/api/v1/storage/objects/'.$path;
    }

    private static function key(): string
    {
        $key = getenv('EMERGENT_STORAGE_KEY');
        if (! $key) {
            throw new RuntimeException('EMERGENT_STORAGE_KEY is not set');
        }

        return $key;
    }

    // Without a cloud key (local development), files live in storage/app/uploads.
    private static function localFile(string $path): ?string
    {
        return getenv('EMERGENT_STORAGE_KEY') ? null : storage_path('app/uploads/'.ltrim(str_replace('..', '', $path), '/'));
    }

    public static function put(string $path, string $data, string $contentType): array
    {
        if (! getenv('EMERGENT_STORAGE_KEY') && \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql') {
            \Illuminate\Support\Facades\DB::table('stored_files')->updateOrInsert(['path' => $path], ['content' => base64_encode($data)]);

            return ['path' => $path];
        }
        if ($local = self::localFile($path)) {
            File::ensureDirectoryExists(dirname($local));
            File::put($local, $data);

            return ['path' => $path];
        }
        $resp = Http::timeout(55)->withHeaders(['X-Storage-Key' => self::key()])
            ->withBody($data, $contentType)->put(self::url($path));
        if (! $resp->successful()) {
            throw new RuntimeException('Storage upload failed with status '.$resp->status());
        }

        return $resp->json();
    }

    // Stores a validated image under this app's folder; returns its storage path and content type.
    public static function putImage(UploadedFile $file, string $dir): array
    {
        $types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $ext = strtolower((string) $file->extension());
        $ext = isset($types[$ext]) ? $ext : 'jpg';
        $result = self::put(self::APP_NAME.'/'.$dir.'/'.Str::uuid().'.'.$ext, file_get_contents($file->getRealPath()), $types[$ext]);

        return ['path' => $result['path'], 'type' => $types[$ext]];
    }

    // Downloads a stored file once and returns the local copy.
    public static function cachedFile(string $path): string
    {
        $cache = storage_path('app/file-cache/'.sha1($path));
        if (! File::exists($cache)) {
            File::ensureDirectoryExists(dirname($cache));
            File::put($cache, self::get($path));
        }

        return $cache;
    }

    public static function get(string $path): string
    {
        if (! getenv('EMERGENT_STORAGE_KEY') && \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql') {
            $content = \Illuminate\Support\Facades\DB::table('stored_files')->where('path', $path)->value('content');
            if ($content === null) {
                throw new RuntimeException('Stored file not found');
            }

            return base64_decode($content);
        }
        if ($local = self::localFile($path)) {
            if (! File::exists($local)) {
                throw new RuntimeException('Stored file not found');
            }

            return File::get($local);
        }
        $resp = Http::timeout(55)->withHeaders(['X-Storage-Key' => self::key()])->get(self::url($path));
        if (! $resp->successful()) {
            throw new RuntimeException('Storage download failed with status '.$resp->status());
        }

        return $resp->body();
    }
}
