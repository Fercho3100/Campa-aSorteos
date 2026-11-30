<?php

namespace App\Exceptions;

use App\Enums\AttemptOutcome;
use RuntimeException;

class RedemptionException extends RuntimeException
{
    public function __construct(public readonly AttemptOutcome $outcome)
    {
        parent::__construct(self::messageFor($outcome));
    }

    /** Mensajes que se muestran al participante. */
    public static function messageFor(AttemptOutcome $outcome): string
    {
        return match ($outcome) {
            AttemptOutcome::InvalidCode => 'El código no es válido. Revisalo e intentá de nuevo.',
            AttemptOutcome::AlreadyUsed => 'Este código ya fue utilizado.',
            AttemptOutcome::CampaignClosed => 'La promoción no está activa en este momento.',
            AttemptOutcome::EntryLimit => 'Alcanzaste el máximo de participaciones permitidas.',
            AttemptOutcome::RateLimited => 'Demasiados intentos. Esperá unos minutos.',
            AttemptOutcome::DuplicateInvoice => 'Esta factura ya fue registrada en la promoción.',
            AttemptOutcome::WrongMethod => 'Esta promoción no acepta ese tipo de participación.',
            AttemptOutcome::Accepted => '',
        };
    }
}
