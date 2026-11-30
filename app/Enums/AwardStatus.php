<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AwardStatus: string implements HasColor, HasLabel
{
    case PendingValidation = 'pending_validation';
    case Validated = 'validated';
    case Delivered = 'delivered';
    case Rejected = 'rejected';
    case Expired = 'expired';

    public function getLabel(): string
    {
        return match ($this) {
            self::PendingValidation => 'Pendiente de validación',
            self::Validated => 'Validado',
            self::Delivered => 'Entregado',
            self::Rejected => 'Rechazado',
            self::Expired => 'Vencido sin reclamar',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::PendingValidation => 'warning',
            self::Validated => 'info',
            self::Delivered => 'success',
            self::Rejected => 'danger',
            self::Expired => 'gray',
        };
    }
}
