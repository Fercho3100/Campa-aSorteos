<?php

namespace App\Actions;

use App\Enums\AwardStatus;
use App\Events\PrizeWon;
use App\Models\Award;
use App\Models\Campaign;
use App\Models\Entry;
use App\Support\CodeFormat;

final class CreateAward
{
    public static function for(Entry $entry, Campaign $campaign): Award
    {
        do {
            $voucher = 'P'.CodeFormat::random(9);
        } while (Award::where('voucher_code', $voucher)->exists());

        $award = Award::create([
            'campaign_id' => $campaign->id,
            'entry_id' => $entry->id,
            'prize_id' => $entry->prize_id,
            'participant_id' => $entry->participant_id,
            'voucher_code' => $voucher,
            'status' => AwardStatus::PendingValidation,
            'claim_deadline' => now()->addDays($campaign->claim_window_days),
        ]);

        // Correo con el comprobante. Se emite después del commit de la transacción que asigna el premio.
        PrizeWon::dispatch($award);

        return $award;
    }
}
