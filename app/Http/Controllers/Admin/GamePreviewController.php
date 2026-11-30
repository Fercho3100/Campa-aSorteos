<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EntryResult;
use App\Http\Controllers\CampaignLandingController;
use App\Http\Controllers\Controller;
use App\Models\Award;
use App\Models\Campaign;
use App\Models\Entry;
use App\Models\Prize;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Vista previa del juego para el equipo de la marca. No crea participaciones ni premios:
 * arma una participación en memoria (sin guardar) con el resultado pedido.
 */
class GamePreviewController extends Controller
{
    public function __invoke(Request $request, Campaign $campaign, string $outcome): View
    {
        Gate::authorize('view', $campaign);
        abort_unless(in_array($outcome, ['gana', 'pierde'], true), 404);

        $entry = new Entry(['result' => $outcome === 'gana' ? EntryResult::Won : EntryResult::Lost]);
        $entry->setRelation('invoice', null);
        $entry->setRelation('award', $outcome === 'gana'
            ? (new Award(['voucher_code' => 'PVISTAPREV']))->setRelation('prize', $campaign->prizes()->first() ?? new Prize(['name' => 'Premio de ejemplo']))
            : null);

        return view('landing.result', [
            'campaign' => $campaign,
            'entry' => $entry,
            'game' => CampaignLandingController::game($campaign, $request->query('juego')),
            'preview' => true,
        ]);
    }
}
