<?php

namespace App\Actions;

use App\Models\Campaign;
use App\Models\Participant;
use App\Support\CustomFields;
use RuntimeException;

/**
 * Registra (o recupera) al participante de una campaña por su número de identificación.
 * La aceptación de bases y la autorización de publicidad se guardan por separado.
 */
class RegisterParticipant
{
    /** @param array{full_name:string,id_type?:string,id_number:string,email:string,phone?:string,birthdate?:string,province?:string,marketing_opt_in?:bool,answers?:array} $data */
    public function handle(Campaign $campaign, array $data, ?string $ip = null, ?string $userAgent = null): Participant
    {
        $terms = $campaign->currentTerms;

        if (! $terms) {
            throw new RuntimeException('La campaña no tiene bases publicadas.');
        }

        // Preguntas personalizadas de registro (lanza ValidationException si no cumplen).
        $answers = CustomFields::validate($campaign, 'registration', $data['answers'] ?? []);

        $optIn = (bool) ($data['marketing_opt_in'] ?? false);
        $idNumber = preg_replace('/[^0-9A-Za-z]/', '', $data['id_number']);

        $participant = Participant::firstOrNew([
            'campaign_id' => $campaign->id,
            'id_number' => $idNumber,
        ]);

        $participant->fill([
            'full_name' => $data['full_name'],
            'id_type' => $data['id_type'] ?? 'cedula_fisica',
            'email' => mb_strtolower($data['email']),
            'phone' => $data['phone'] ?? null,
            'birthdate' => $data['birthdate'] ?? null,
            'province' => $data['province'] ?? null,
            'answers' => $answers ?: null,
            'accepted_terms_id' => $terms->id,
            'accepted_terms_at' => now(),
            'ip' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 255) : null,
        ]);

        if ($optIn && ! $participant->marketing_opt_in) {
            $participant->marketing_opt_in = true;
            $participant->marketing_opt_in_at = now();
        }

        $participant->save();

        return $participant;
    }
}
