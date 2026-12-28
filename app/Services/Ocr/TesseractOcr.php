<?php

namespace App\Services\Ocr;

use App\Contracts\InvoiceOcr;
use App\Exceptions\OcrUnsupportedFile;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * OCR local con Tesseract. Las fotos de facturas tienen datos personales: con este
 * motor nunca salen del servidor. PDF: se rasteriza la primera página con pdftoppm.
 */
class TesseractOcr implements InvoiceOcr
{
    public function __construct(
        private readonly string $binary = 'tesseract',
        private readonly string $languages = 'spa',
        private readonly string $pdftoppm = 'pdftoppm',
    ) {}

    public function enabled(): bool
    {
        return true;
    }

    public function read(string $absolutePath): string
    {
        $extension = Str::lower(pathinfo($absolutePath, PATHINFO_EXTENSION));

        if (in_array($extension, ['heic', 'heif'], true)) {
            throw new OcrUnsupportedFile('HEIC no es compatible con Tesseract.');
        }

        if ($extension === 'pdf') {
            return $this->readPdf($absolutePath);
        }

        // --psm 4: una columna de texto de tamaños variables (típico de un tiquete de compra).
        return $this->run([$this->binary, $absolutePath, 'stdout', '-l', $this->languages, '--psm', '4']);
    }

    private function readPdf(string $path): string
    {
        $prefix = tempnam(sys_get_temp_dir(), 'ocr-pdf-');

        try {
            $this->run([$this->pdftoppm, '-r', '200', '-f', '1', '-l', '1', '-png', '-singlefile', $path, $prefix]);

            return $this->read($prefix.'.png');
        } finally {
            @unlink($prefix);
            @unlink($prefix.'.png');
        }
    }

    private function run(array $command): string
    {
        $process = new Process($command, timeout: 60);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException(trim($process->getErrorOutput()) ?: 'El OCR falló.');
        }

        return $process->getOutput();
    }
}
