<?php

namespace App\Actions\Awards;

use App\Enums\AwardStatus;
use App\Models\Award;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Pendiente de validación → Validado (se verificó la identidad del ganador). */
class ValidateAward
{
    public function handle(Award $award, User $by): Award
    {
        return DB::transaction(function () use ($award, $by) {
            $award = Award::query()->whereKey($award->id)->lockForUpdate()->firstOrFail();

            if ($award->status !== AwardStatus::PendingValidation) {
                throw new InvalidArgumentException('Solo se valida un comprobante pendiente de validación.');
            }

            $award->update(['status' => AwardStatus::Validated, 'validated_at' => now(), 'handled_by' => $by->id]);

            return $award;
        });
    }
}
