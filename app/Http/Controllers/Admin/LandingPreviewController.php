<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivationMethod;
use App\Enums\EntryResult;
use App\Http\Controllers\Controller;
use App\Landing\LandingDraft;
use App\Landing\SampleCampaign;
use App\Landing\TemplateRegistry;
use App\Models\Award;
use App\Models\Campaign;
use App\Models\Entry;
use App\Models\Participant;
use App\Support\CustomFields;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Vistas previas de la landing para usuarios del panel. Nunca crean ni modifican nada.
 *
 *  /plantillas/{plantilla}/vista-previa/{pantalla}  → plantilla con datos de ejemplo
 *  /c/{campaign}/vista-previa/{pantalla}?plantilla=  → campaña real (también en borrador)
 *
 * Pantallas: inicio · participar · gana · pierde · bases · factura (formulario de factura)
 */
class LandingPreviewController extends Controller
{
    private const SCREENS = ['inicio', 'participar', 'gana', 'pierde', 'bases', 'factura'];

    public function template(Request $request, string $template, string $screen = 'inicio'): View
    {
        abort_unless(array_key_exists($template, TemplateRegistry::all()), 404);
        $method = $screen === 'factura' ? ActivationMethod::Invoice : ActivationMethod::PrintedCode;
        $campaign = SampleCampaign::make($template, $method);

        // Probar la plantilla con otros colores/tipografía: ?primary=%23e11d48&secondary=…&bg=…&text=…&font=…&radius=…
        // (Theme valida los valores; lo inválido se ignora.)
        $campaign->branding = array_filter([
            'primary_color' => $request->query('primary'),
            'secondary_color' => $request->query('secondary'),
            'background_color' => $request->query('bg'),
            'text_color' => $request->query('text'),
            'font_pair' => $request->query('font'),
            'radius' => $request->query('radius'),
        ]);

        if ($request->boolean('imagenes')) {
            SampleCampaign::withImages($campaign);
        }

        return $this->render($campaign, $screen, banner: false);
    }

    public function campaign(Request $request, Campaign $campaign, string $screen = 'inicio'): View
    {
        Gate::authorize('view', $campaign);

        // Diseñador: superpone lo que se está editando (sin guardar) a la campaña, solo en memoria.
        if ($request->boolean('borrador') && ($draft = LandingDraft::get($request->user(), $campaign))) {
            LandingDraft::apply($campaign, $draft);
        }

        if ($override = $request->query('plantilla')) {
            abort_unless(array_key_exists($override, TemplateRegistry::all()), 404);
            $campaign->template = $override; // solo en memoria
        }

        // Dentro del diseñador (iframe) no hace falta el aviso: el panel ya dice que es una vista previa.
        $embed = $request->boolean('embed');

        return $this->render($campaign->load('prizes', 'brand'), $screen, banner: ! $embed, templateOverride: (bool) $override, embed: $embed);
    }

    private function render(Campaign $campaign, string $screen, bool $banner, bool $templateOverride = false, bool $embed = false): View
    {
        view()->share('designerEmbed', $embed);

        abort_unless(in_array($screen, self::SCREENS, true), 404);

        $tpl = TemplateRegistry::for($campaign);
        $participant = new Participant(['full_name' => 'Ana Rodríguez']);

        return match ($screen) {
            'inicio', 'participar', 'factura' => view('landing.show', [
                'campaign' => $campaign,
                'tpl' => $tpl,
                'participant' => $screen === 'inicio' ? null : $participant,
                'registrationFields' => CustomFields::for($campaign, 'registration'),
                'entryFields' => CustomFields::for($campaign, 'entry'),
                'previewBanner' => $banner,
                'previewTemplate' => $templateOverride,
            ]),
            'bases' => view('landing.terms', ['campaign' => $campaign, 'tpl' => $tpl, 'terms' => $campaign->currentTerms]),
            'gana', 'pierde' => view('landing.result', [
                'campaign' => $campaign,
                'tpl' => $tpl,
                'entry' => $this->fakeEntry($campaign, $screen === 'gana'),
                'game' => in_array($campaign->game_type, ['tombola', 'ruleta', 'raspadita'], true) ? $campaign->game_type : 'tombola',
                'preview' => true,
                'hideBanner' => ! $banner,
            ]),
        };
    }

    private function fakeEntry(Campaign $campaign, bool $won): Entry
    {
        $entry = new Entry(['result' => $won ? EntryResult::Won : EntryResult::Lost]);
        $entry->setRelation('invoice', null);
        $entry->setRelation('award', $won
            ? (new Award(['voucher_code' => 'PVISTAPREV']))->setRelation('prize', $campaign->prizes->first())
            : null);

        return $entry;
    }
}
