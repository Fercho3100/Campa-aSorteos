<?php

namespace App\Actions\Participation;

use App\Enums\AwardStatus;
use App\Enums\EntryResult;
use App\Enums\InvoiceStatus;
use App\Enums\LossReason;
use App\Events\InvoiceRejected;
use App\Models\Invoice;
use App\Models\Prize;
use App\Models\PrizeQuota;
use App\Models\User;
use App\Models\WinningMoment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Revisión manual de facturas desde el panel.
 *
 * Rechazar anula la participación y, si había ganado:
 *  - el Award pasa a "Rechazado",
 *  - el premio vuelve al inventario (prizes.awarded_count y el cupo del día),
 *  - en momentos ganadores, el momento se reabre: la siguiente participación válida lo gana
 *    (coherente con la regla "la primera participación válida después del momento").
 *
 * Solo se revisan facturas pendientes: una revisión es definitiva. Rechazar una factura ya
 * aprobada devolvería al inventario un premio que pudo haberse entregado (Invariante 2).
 */
class ReviewInvoice
{
    public function approve(Invoice $invoice, User $by): Invoice
    {
        return DB::transaction(function () use ($invoice, $by) {
            $invoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $this->ensurePending($invoice);

            $invoice->update([
                'status' => InvoiceStatus::Approved,
                'rejection_reason' => null,
                'reviewed_by' => $by->id,
                'reviewed_at' => now(),
            ]);

            return $invoice;
        });
    }

    public function reject(Invoice $invoice, User $by, string $reason): Invoice
    {
        return DB::transaction(function () use ($invoice, $by, $reason) {
            $invoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $this->ensurePending($invoice);
            $entry = $invoice->entry()->lockForUpdate()->first();

            if ($entry && $entry->result === EntryResult::Won) {
                $entry->award?->update(['status' => AwardStatus::Rejected, 'notes' => "Factura rechazada: {$reason}", 'handled_by' => $by->id]);

                if ($entry->prize_id) {
                    Prize::query()->whereKey($entry->prize_id)->lockForUpdate()->first()?->decrement('awarded_count');
                }
                if ($entry->prize_quota_id) {
                    PrizeQuota::query()->whereKey($entry->prize_quota_id)->lockForUpdate()->first()?->decrement('awarded_count');
                }
                if ($entry->winning_moment_id) {
                    WinningMoment::whereKey($entry->winning_moment_id)->update(['claimed_at' => null, 'claimed_by_entry_id' => null]);
                }
            }

            $entry?->update([
                'result' => EntryResult::Lost,
                'loss_reason' => LossReason::InvoiceRejected,
                'prize_id' => null,
            ]);

            $invoice->update([
                'status' => InvoiceStatus::Rejected,
                'rejection_reason' => $reason,
                'reviewed_by' => $by->id,
                'reviewed_at' => now(),
            ]);

            // Aviso al participante (después del commit). No cambia la lógica de revisión.
            InvoiceRejected::dispatch($invoice);

            return $invoice;
        });
    }

    /** Se verifica después del lock: dos revisores simultáneos no pueden revisar la misma factura. */
    private function ensurePending(Invoice $invoice): void
    {
        if ($invoice->status !== InvoiceStatus::Pending) {
            throw new InvalidArgumentException('La factura ya fue revisada ('.$invoice->status->getLabel().').');
        }
    }
}
