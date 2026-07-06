<?php

namespace App\Domain\Contracts;

interface StorageProvider
{
    public function put(string $path, mixed $contents): string;

    public function get(string $path): string;

    public function url(string $path): ?string;

    public function delete(string $path): void;
}
