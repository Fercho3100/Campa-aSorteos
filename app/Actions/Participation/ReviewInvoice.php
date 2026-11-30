<?php

namespace App\Actions\Participation;

use App\Enums\AwardStatus;
use App\Enums\EntryResult;
use App\Enums\InvoiceStatus;
use App\Enums\LossReason;
use App\Models\Invoice;
use App\Models\Prize;
use App\Models\PrizeQuota;
use App\Models\User;
use App\Models\WinningMoment;
use Illuminate\Support\Facades\DB;

/**
 * Revisión manual de facturas desde el panel.
 *
 * Rechazar anula la participación y, si había ganado:
 *  - el Award pasa a "Rechazado",
 *  - el premio vuelve al inventario (prizes.awarded_count y el cupo del día),
 *  - en momentos ganadores, el momento se reabre: la siguiente participación válida lo gana
 *    (coherente con la regla "la primera participación válida después del momento").
 */
class ReviewInvoice
{
    public function approve(Invoice $invoice, User $by): Invoice
    {
        $invoice->update([
            'status' => InvoiceStatus::Approved,
            'rejection_reason' => null,
            'reviewed_by' => $by->id,
            'reviewed_at' => now(),
        ]);

        return $invoice;
    }

    public function reject(Invoice $invoice, User $by, string $reason): Invoice
    {
        return DB::transaction(function () use ($invoice, $by, $reason) {
            $invoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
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

            return $invoice;
        });
    }
}
