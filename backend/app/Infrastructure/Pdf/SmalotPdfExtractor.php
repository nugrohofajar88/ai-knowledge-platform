<?php

namespace App\Infrastructure\Pdf;

use App\Domain\Contracts\PdfExtractor;
use Smalot\PdfParser\Parser;

class SmalotPdfExtractor implements PdfExtractor
{
    public function extract(string $filePath): array
    {
        $pdf = (new Parser)->parseFile($filePath);

        $pages = [];

        foreach ($pdf->getPages() as $index => $page) {
            $pages[$index + 1] = $page->getText();
        }

        return $pages;
    }
}
