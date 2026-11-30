<?php

namespace App\Jobs;

use App\Models\Code;
use App\Models\CodeBatch;
use App\Support\CodeFormat;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Genera los códigos de un lote y exporta un CSV para la imprenta.
 * insertOrIgnore + índice único (campaign_id, code) garantizan unicidad sin
 * consultar código por código.
 */
class GenerateCodeBatch implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public function __construct(public readonly int $batchId) {}

    public function handle(): void
    {
        $batch = CodeBatch::findOrFail($this->batchId);
        $batch->update(['status' => 'generating']);

        $chunk = 1000;
        $inserted = $batch->codes()->count();

        while ($inserted < $batch->quantity) {
            $n = min($chunk, $batch->quantity - $inserted);
            $rows = [];
            for ($i = 0; $i < $n; $i++) {
                $rows[] = [
                    'campaign_id' => $batch->campaign_id,
                    'code_batch_id' => $batch->id,
                    'code' => CodeFormat::random($batch->length, (string) $batch->prefix),
                ];
            }
            $inserted += Code::insertOrIgnore($rows);
        }

        $path = "batches/campaign-{$batch->campaign_id}-batch-{$batch->id}.csv";
        $stream = fopen('php://temp', 'w+');
        fputcsv($stream, ['codigo', 'codigo_impresion']);
        $batch->codes()->select('code')->orderBy('id')->chunk(5000, function ($codes) use ($stream) {
            foreach ($codes as $c) {
                fputcsv($stream, [$c->code, CodeFormat::display($c->code)]);
            }
        });
        rewind($stream);
        Storage::disk('local')->put($path, $stream);
        fclose($stream);

        $batch->update(['status' => 'ready', 'export_path' => $path, 'generated_at' => now()]);
    }

    public function failed(?Throwable $e): void
    {
        CodeBatch::whereKey($this->batchId)->update(['status' => 'failed']);
    }
}
