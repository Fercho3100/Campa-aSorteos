<?php

namespace Tests\Support;

use App\Enums\ActivationMethod;
use App\Enums\CampaignMode;
use App\Enums\CampaignStatus;
use App\Models\Brand;
use App\Models\Campaign;
use App\Models\Code;
use App\Models\CodeBatch;
use App\Models\Participant;
use App\Models\Prize;
use App\Models\PrizeQuota;

trait BuildsCampaigns
{
    protected function campaign(array $attrs = []): Campaign
    {
        $brand = Brand::create(['name' => 'Tortillas Demo', 'slug' => 'tortillas-'.uniqid()]);

        $campaign = Campaign::create(array_merge([
            'brand_id' => $brand->id,
            'name' => 'Campaña demo',
            'slug' => 'demo-'.uniqid(),
            'status' => CampaignStatus::Active,
            'mode' => CampaignMode::InstantWin,
            'activation_method' => ActivationMethod::PrintedCode,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(30),
            'win_probability' => 1,
            'max_wins_per_participant' => null,
        ], $attrs));

        $campaign->terms()->create(['version' => 1, 'body' => 'Bases de prueba', 'published_at' => now()]);

        return $campaign->fresh();
    }

    protected function prize(Campaign $campaign, int $total = 10, ?int $todayQuota = null): Prize
    {
        $prize = Prize::create(['campaign_id' => $campaign->id, 'name' => 'Premio', 'total_quantity' => $total]);

        if ($todayQuota !== null) {
            PrizeQuota::create([
                'campaign_id' => $campaign->id,
                'prize_id' => $prize->id,
                'date' => $campaign->localNow()->toDateString(),
                'max_awards' => $todayQuota,
            ]);
        }

        return $prize;
    }

    /** @return array<int,string> */
    protected function codes(Campaign $campaign, int $n): array
    {
        $batch = CodeBatch::create(['campaign_id' => $campaign->id, 'name' => 'Lote', 'quantity' => $n]);
        $out = [];
        for ($i = 1; $i <= $n; $i++) {
            $code = sprintf('TEST%06d', $i);
            Code::create(['campaign_id' => $campaign->id, 'code_batch_id' => $batch->id, 'code' => $code]);
            $out[] = $code;
        }

        return $out;
    }

    /** Devuelve el participante existente si ya hay uno con esa identificación (único por campaña). */
    protected function participant(Campaign $campaign, string $id = '101110111'): Participant
    {
        return Participant::firstOrCreate([
            'campaign_id' => $campaign->id,
            'id_number' => $id,
        ], [
            'full_name' => 'Persona '.$id,
            'email' => "p{$id}@example.com",
            'accepted_terms_id' => $campaign->currentTerms->id,
            'accepted_terms_at' => now(),
        ]);
    }
}
