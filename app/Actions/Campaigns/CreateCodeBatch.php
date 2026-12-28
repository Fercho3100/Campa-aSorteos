<?php

namespace App\Actions\Campaigns;

use App\Enums\ActivationMethod;
use App\Jobs\GenerateCodeBatch;
use App\Models\Campaign;
use App\Models\CodeBatch;
use App\Support\CodeFormat;
use InvalidArgumentException;

/** Crea un lote de códigos y despacha su generación a la cola. */
class CreateCodeBatch
{
    /** @param array{name:string, quantity:int, prefix?:?string, length?:?int} $data */
    public function handle(Campaign $campaign, array $data): CodeBatch
    {
        if ($campaign->activation_method !== ActivationMethod::PrintedCode) {
            throw new InvalidArgumentException('La campaña no usa códigos impresos.');
        }

        $prefix = CodeFormat::normalize((string) ($data['prefix'] ?? '')) ?: null;
        $length = (int) ($data['length'] ?? 10);

        if ($length < 6 || $length > 20) {
            throw new InvalidArgumentException('El largo del código debe estar entre 6 y 20.');
        }
        if ($prefix !== null && (strlen($prefix) > 6 || strlen($prefix) + $length > 32)) {
            throw new InvalidArgumentException('El prefijo es demasiado largo.');
        }

        $batch = CodeBatch::create([
            'campaign_id' => $campaign->id,
            'name' => $data['name'],
            'quantity' => (int) $data['quantity'],
            'prefix' => $prefix,
            'length' => $length,
            'status' => 'pending',
        ]);

        GenerateCodeBatch::dispatch($batch->id);

        return $batch;
    }
}
