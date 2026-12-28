<?php

namespace App\Contracts;

use App\Exceptions\OcrUnsupportedFile;

/** Motor de OCR: imagen o PDF → texto plano. */
interface InvoiceOcr
{
    public function enabled(): bool;

    /**
     * @param  string  $absolutePath  archivo local
     *
     * @throws OcrUnsupportedFile si el formato no se puede leer (p. ej. HEIC)
     * @throws \RuntimeException si el motor falla
     */
    public function read(string $absolutePath): string;
}
