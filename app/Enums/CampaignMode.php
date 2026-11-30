<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CampaignMode: string implements HasLabel
{
    /** El resultado se conoce al activar el código, según probabilidad y cupos. */
    case InstantWin = 'instant_win';

    /** Momentos ganadores: la primera participación válida después de cada momento gana. */
    case WinningMoments = 'winning_moments';

    /** Las participaciones se acumulan para un sorteo en fecha definida. */
    case ScheduledDraw = 'scheduled_draw';

    public function getLabel(): string
    {
        return match ($this) {
            self::InstantWin => 'Premio inmediato con probabilidad',
            self::WinningMoments => 'Momentos ganadores',
            self::ScheduledDraw => 'Sorteo en fecha definida',
        };
    }
}
