<?php

namespace App\Actions\Campaigns;

use App\Models\Campaign;
use App\Models\CampaignTerm;
use Illuminate\Support\Facades\DB;

/**
 * Publica una nueva versión de las bases (version + 1).
 *
 * Una versión publicada no se edita nunca: los participantes quedan ligados a la
 * versión que aceptaron (Invariante 5). Para cambiar las bases se publica otra.
 */
class PublishCampaignTerms
{
    public function handle(Campaign $campaign, string $body): CampaignTerm
    {
        return DB::transaction(function () use ($campaign, $body) {
            // Bloquear la campaña serializa dos publicaciones simultáneas (el índice único
            // (campaign_id, version) es la última barrera).
            Campaign::query()->whereKey($campaign->id)->lockForUpdate()->first();

            $next = (int) CampaignTerm::query()->where('campaign_id', $campaign->id)->max('version') + 1;

            return CampaignTerm::create([
                'campaign_id' => $campaign->id,
                'version' => $next,
                'body' => $body,
                'published_at' => now(),
            ]);
        });
    }
}
