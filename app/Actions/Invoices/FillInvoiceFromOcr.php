<?php

namespace App\Actions\Invoices;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Pre-llenado: completa SOLO los campos que el participante dejó vacíos (monto, fecha,
 * comercio) con lo leído por el OCR. Lo dispara una persona desde el panel y queda
 * registrado quién y qué se completó. Nunca reemplaza lo declarado.
 */
class FillInvoiceFromOcr
{
    /** @return string[] campos completados */
    public function handle(Invoice $invoice, User $by): array
    {
        return DB::transaction(function () use ($invoice, $by) {
            $invoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            $values = self::fillable($invoice);
            if ($values === []) {
                return [];
            }

            $data = $invoice->ocr_data ?? [];
            $data['filled'][] = ['fields' => array_keys($values), 'by' => $by->id, 'at' => now()->toIso8601String()];

            $invoice->forceFill([...$values, 'ocr_data' => $data])->save();

            return array_keys($values);
        });
    }

    /** @return array<string,mixed> campo → valor leído, solo para campos vacíos */
    public static function fillable(Invoice $invoice): array
    {
        $read = $invoice->ocr_data['read'] ?? [];

        return array_filter([
            'amount' => $invoice->amount === null ? ($read['total'] ?? null) : null,
            'purchase_date' => $invoice->purchase_date === null ? ($read['date'] ?? null) : null,
            'store_name' => blank($invoice->store_name) ? ($read['store'] ?? null) : null,
        ], fn ($v) => $v !== null);
    }
}
