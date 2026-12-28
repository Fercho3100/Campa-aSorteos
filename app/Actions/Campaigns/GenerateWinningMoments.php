<?php

namespace App\Actions\Campaigns;

use App\Models\Campaign;
use App\Models\Prize;
use App\Models\WinningMoment;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Genera N momentos ganadores en instantes aleatorios (uniformes) entre dos fechas.
 * Usa random_int (CSPRNG): los momentos no se pueden predecir desde afuera.
 */
class GenerateWinningMoments
{
    /** @return int cantidad de momentos creados */
    public function handle(Campaign $campaign, Prize $prize, int $count, CarbonInterface $from, CarbonInterface $to): int
    {
        if ((int) $prize->campaign_id !== (int) $campaign->id) {
            throw new InvalidArgumentException('El premio no pertenece a la campaña.');
        }
        if ($count < 1) {
            throw new InvalidArgumentException('La cantidad debe ser al menos 1.');
        }
        if ($from->gte($to)) {
            throw new InvalidArgumentException('La fecha final debe ser posterior a la inicial.');
        }
        if ($from->lt($campaign->starts_at) || $to->gt($campaign->ends_at)) {
            throw new InvalidArgumentException('Los momentos deben quedar dentro de las fechas de la campaña.');
        }

        $start = $from->getTimestamp();
        $end = $to->getTimestamp();
        $now = now();

        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $rows[] = [
                'campaign_id' => $campaign->id,
                'prize_id' => $prize->id,
                'moment_at' => Carbon::createFromTimestampUTC(random_int($start, $end))->toDateTimeString(),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::transaction(fn () => collect($rows)->chunk(500)->each(fn ($chunk) => WinningMoment::insert($chunk->all())));

        return $count;
    }
}
