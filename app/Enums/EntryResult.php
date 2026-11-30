<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EntryResult: string implements HasColor, HasLabel
{
    case Won = 'won';
    case Lost = 'lost';
    case PendingDraw = 'pending_draw';

    public function getLabel(): string
    {
        return match ($this) {
            self::Won => 'Ganó',
            self::Lost => 'No ganó',
            self::PendingDraw => 'Participa en sorteo',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Won => 'success',
            self::Lost => 'gray',
            self::PendingDraw => 'info',
        };
    }
}
