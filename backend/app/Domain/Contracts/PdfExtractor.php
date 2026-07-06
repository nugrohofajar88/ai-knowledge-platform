<?php

namespace App\Domain\Contracts;

interface PdfExtractor
{
    /**
     * @return array<int, string> Page number (1-indexed) => extracted text
     */
    public function extract(string $filePath): array;
}
