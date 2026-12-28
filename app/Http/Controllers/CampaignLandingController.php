<?php

namespace App\Http\Controllers;

use App\Actions\Participation\RedeemCode;
use App\Actions\Participation\SubmitInvoice;
use App\Actions\RegisterParticipant;
use App\Enums\ActivationMethod;
use App\Enums\AttemptOutcome;
use App\Enums\CampaignStatus;
use App\Exceptions\RedemptionException;
use App\Models\Campaign;
use App\Models\Entry;
use App\Models\Participant;
use App\Models\RedemptionAttempt;
use App\Support\CustomFields;
use App\Support\Turnstile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Landing pública de una campaña: /c/{slug}
 *
 * Flujo: ver landing → registrarse (una vez; queda en sesión) → participar
 * (código o factura según la campaña) → ver resultado.
 * La experiencia de juego (tómbola animada) se monta sobre la vista de resultado (fase 3).
 */
class CampaignLandingController extends Controller
{
    public function show(Campaign $campaign): View
    {
        abort_if($campaign->status === CampaignStatus::Draft, 404);

        return view('landing.show', [
            'campaign' => $campaign->load('prizes'),
            'participant' => $this->currentParticipant($campaign),
            'registrationFields' => CustomFields::for($campaign, 'registration'),
            'entryFields' => CustomFields::for($campaign, 'entry'),
        ]);
    }

    public function terms(Campaign $campaign): View
    {
        return view('landing.terms', ['campaign' => $campaign, 'terms' => $campaign->currentTerms]);
    }

    public function register(Request $request, Campaign $campaign, RegisterParticipant $register): RedirectResponse
    {
        try {
            return $this->doRegister($request, $campaign, $register);
        } catch (ValidationException $e) {
            return $this->backToForm($e->errors());
        }
    }

    private function doRegister(Request $request, Campaign $campaign, RegisterParticipant $register): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'id_type' => ['nullable', 'in:cedula_fisica,dimex,pasaporte'],
            'id_number' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'birthdate' => ['nullable', 'date', 'before:today'],
            'province' => ['nullable', 'string', 'max:50'],
            'accept_terms' => ['accepted'],
            'marketing_opt_in' => ['nullable', 'boolean'],
            'answers' => ['nullable', 'array'],
            ...Turnstile::rules($request->ip()),
        ], Turnstile::messages());

        $participant = $register->handle($campaign, $data, $request->ip(), $request->userAgent());
        $request->session()->put($this->sessionKey($campaign), $participant->id);

        return redirect()->route('campaign.show', $campaign)->withFragment('participar');
    }

    public function participate(Request $request, Campaign $campaign, RedeemCode $redeemCode, SubmitInvoice $submitInvoice): RedirectResponse
    {
        try {
            return $this->doParticipate($request, $campaign, $redeemCode, $submitInvoice);
        } catch (ValidationException $e) {
            return $this->backToForm($e->errors());
        }
    }

    private function doParticipate(Request $request, Campaign $campaign, RedeemCode $redeemCode, SubmitInvoice $submitInvoice): RedirectResponse
    {
        $participant = $this->currentParticipant($campaign);
        abort_unless($participant, 403, 'Registrate antes de participar.');

        if ($this->tooManyAttempts($request, $campaign, $participant)) {
            return $this->backToForm(['activation' => RedemptionException::messageFor(AttemptOutcome::RateLimited)]);
        }

        // Captcha antes de tocar códigos o facturas (desactivado si no hay claves).
        $request->validate(Turnstile::rules($request->ip()), Turnstile::messages());

        try {
            if ($campaign->activation_method === ActivationMethod::PrintedCode) {
                $request->validate(['code' => ['required', 'string', 'max:40']]);
                $result = $redeemCode->handle($campaign, $participant, $request->input('code'), $request->input('answers', []), $request->ip());
            } else {
                $data = $request->validate([
                    'invoice_number' => ['required', 'string', 'max:60'],
                    'store_name' => ['nullable', 'string', 'max:120'],
                    'purchase_date' => ['nullable', 'date', 'before_or_equal:today'],
                    'amount' => ['nullable', 'numeric', 'min:0'],
                    'invoice_photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,heic,pdf', 'max:8192'],
                ]);
                $result = $submitInvoice->handle($campaign, $participant, $data, $request->file('invoice_photo'), $request->input('answers', []), $request->ip());
            }
        } catch (RedemptionException $e) {
            return $this->backToForm(['activation' => $e->getMessage()]);
        }

        return redirect()->route('campaign.result', [$campaign, $result->entry]);
    }

    public function result(Campaign $campaign, Entry $entry): View
    {
        $participant = $this->currentParticipant($campaign);
        abort_unless($participant && (int) $entry->participant_id === (int) $participant->id && (int) $entry->campaign_id === (int) $campaign->id, 404);

        return view('landing.result', [
            'campaign' => $campaign,
            'entry' => $entry->load('award.prize', 'invoice'),
            'game' => self::game($campaign),
        ]);
    }

    /** Juego de presentación del resultado según la campaña (por defecto, tómbola). */
    public static function game(Campaign $campaign, ?string $override = null): string
    {
        $games = ['tombola', 'ruleta', 'raspadita'];

        return in_array($override, $games, true) ? $override
            : (in_array($campaign->game_type, $games, true) ? $campaign->game_type : 'tombola');
    }

    /**
     * Vuelve al formulario (#participar) con TODOS los errores: sin el fragmento la página
     * volvía arriba y el error quedaba fuera de la vista (revisión UX).
     */
    private function backToForm(array $errors): RedirectResponse
    {
        return redirect()->to(strtok(url()->previous(), '#').'#participar')
            ->withInput(request()->except(['invoice_photo', 'cf-turnstile-response']))
            ->withErrors($errors);
    }

    private function currentParticipant(Campaign $campaign): ?Participant
    {
        $id = session($this->sessionKey($campaign));

        return $id ? $campaign->participants()->find($id) : null;
    }

    private function sessionKey(Campaign $campaign): string
    {
        return "campaign.{$campaign->id}.participant";
    }

    /** 10 intentos/minuto por IP y máximo 5 fallidos cada 15 min por participante. */
    private function tooManyAttempts(Request $request, Campaign $campaign, Participant $participant): bool
    {
        $ipKey = "participate:{$campaign->id}:".$request->ip();
        if (RateLimiter::tooManyAttempts($ipKey, 10)) {
            return true;
        }
        RateLimiter::hit($ipKey, 60);

        return RedemptionAttempt::query()
            ->where('participant_id', $participant->id)
            ->whereNotIn('outcome', [AttemptOutcome::Accepted->value])
            ->where('created_at', '>=', now()->subMinutes(15))
            ->count() >= 5;
    }
}
