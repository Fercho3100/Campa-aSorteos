<?php

namespace App\Services\Ocr;

use App\Contracts\InvoiceOcr;

/** OCR desactivado (OCR_DRIVER=none). */
class NullOcr implements InvoiceOcr
{
    public function enabled(): bool
    {
        return false;
    }

    public function read(string $absolutePath): string
    {
        return '';
    }
}
