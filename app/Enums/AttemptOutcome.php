<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AttemptOutcome: string implements HasColor, HasLabel
{
    case Accepted = 'accepted';
    case InvalidCode = 'invalid_code';
    case AlreadyUsed = 'already_used';
    case CampaignClosed = 'campaign_closed';
    case EntryLimit = 'entry_limit';
    case RateLimited = 'rate_limited';
    case DuplicateInvoice = 'duplicate_invoice';
    case WrongMethod = 'wrong_method';

    public function getLabel(): string
    {
        return match ($this) {
            self::Accepted => 'Aceptado',
            self::InvalidCode => 'Código inválido',
            self::AlreadyUsed => 'Código ya usado',
            self::CampaignClosed => 'Campaña cerrada',
            self::EntryLimit => 'Límite de participaciones',
            self::RateLimited => 'Demasiados intentos',
            self::DuplicateInvoice => 'Factura duplicada',
            self::WrongMethod => 'Método no permitido',
        };
    }

    public function getColor(): string
    {
        return $this === self::Accepted ? 'success' : 'danger';
    }
}
