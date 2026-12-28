<?php

namespace App\Actions\Participation;

use App\Enums\ActivationMethod;
use App\Enums\AttemptOutcome;
use App\Exceptions\RedemptionException;
use App\Models\Campaign;
use App\Models\Code;
use App\Models\Participant;
use App\Support\CodeFormat;
use App\Support\CustomFields;
use App\Support\RedemptionResult;
use Illuminate\Support\Facades\DB;

/** Método 1: código único preimpreso en el empaque. */
class RedeemCode
{
    public function __construct(private readonly RecordEntry $recordEntry) {}

    public function handle(Campaign $campaign, Participant $participant, string $rawCode, array $answers = [], ?string $ip = null): RedemptionResult
    {
        $method = ActivationMethod::PrintedCode;
        $code = CodeFormat::normalize($rawCode);

        // Las preguntas por participación se validan antes de tocar el código.
        $answers = CustomFields::validate($campaign, 'entry', $answers);

        try {
            if ($campaign->activation_method !== $method) {
                throw new RedemptionException(AttemptOutcome::WrongMethod);
            }
            if (! $campaign->isOpen()) {
                throw new RedemptionException(AttemptOutcome::CampaignClosed);
            }

            $result = DB::transaction(function () use ($campaign, $participant, $code, $answers, $ip, $method) {
                // Orden de locks: participante → código → cupo → premio. El participante va PRIMERO:
                // guardar codes.participant_id toma un FOR KEY SHARE sobre el participante, y si dos
                // transacciones de la misma persona lo bloqueaban después (en RecordEntry) se producía
                // un deadlock en PostgreSQL (encontrado con tests/Concurrency).
                Participant::query()->whereKey($participant->id)->lockForUpdate()->first();

                $row = Code::query()
                    ->where('campaign_id', $campaign->id)
                    ->where('code', $code)
                    ->lockForUpdate()
                    ->first();

                if (! $row) {
                    throw new RedemptionException(AttemptOutcome::InvalidCode);
                }
                if ($row->redeemed_at !== null) {
                    throw new RedemptionException(AttemptOutcome::AlreadyUsed);
                }

                $row->update(['redeemed_at' => now(), 'participant_id' => $participant->id]);

                return $this->recordEntry->handle($campaign, $participant, $method, ['code_id' => $row->id], $answers, $ip);
            }, attempts: 3);
        } catch (RedemptionException $e) {
            AttemptLogger::log($campaign, $participant, $method, $code, $e->outcome, $ip);

            throw $e;
        }

        AttemptLogger::log($campaign, $participant, $method, $code, AttemptOutcome::Accepted, $ip);

        return $result;
    }
}
