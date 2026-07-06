<?php

namespace App\Infrastructure\Storage;

use App\Domain\Contracts\StorageProvider;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

class SupabaseStorageProvider implements StorageProvider
{
    public function put(string $path, mixed $contents): string
    {
        $this->disk()->put($path, $contents);

        return $path;
    }

    public function get(string $path): string
    {
        return $this->disk()->get($path);
    }

    public function url(string $path): ?string
    {
        return $this->disk()->url($path);
    }

    public function delete(string $path): void
    {
        $this->disk()->delete($path);
    }

    private function disk(): Filesystem
    {
        return Storage::disk('supabase');
    }
}
