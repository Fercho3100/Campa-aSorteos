<?php

namespace App\Actions\Awards;

use App\Enums\AwardStatus;
use App\Enums\InvoiceStatus;
use App\Models\Award;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Validado → Entregado.
 *
 * Un premio ganado con factura no se entrega hasta que la factura esté aprobada
 * (CLAUDE.md › Métodos de activación). La factura se bloquea para que no se pueda
 * rechazar en paralelo mientras se entrega.
 */
class DeliverAward
{
    public function handle(Award $award, User $by, ?string $notes = null): Award
    {
        return DB::transaction(function () use ($award, $by, $notes) {
            $award = Award::query()->whereKey($award->id)->lockForUpdate()->firstOrFail();

            if ($award->status !== AwardStatus::Validated) {
                throw new InvalidArgumentException('Solo se entrega un comprobante validado.');
            }

            if ($invoiceId = $award->entry()->value('invoice_id')) {
                $invoice = Invoice::query()->whereKey($invoiceId)->lockForUpdate()->firstOrFail();

                if ($invoice->status !== InvoiceStatus::Approved) {
                    throw new InvalidArgumentException('La factura de este premio todavía no está aprobada.');
                }
            }

            $award->update([
                'status' => AwardStatus::Delivered,
                'delivered_at' => now(),
                'handled_by' => $by->id,
                'notes' => $notes ?? $award->notes,
            ]);

            return $award;
        });
    }
}
