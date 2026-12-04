<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Sugerencia del OCR para quien revisa. Nunca aprueba ni rechaza sola. */
enum OcrSuggestion: string implements HasColor, HasLabel
{
    case Approve = 'approve';
    case Review = 'review';
    case Unreadable = 'unreadable';

    public function getLabel(): string
    {
        return match ($this) {
            self::Approve => 'Parece aprobable',
            self::Review => 'Revisar con atención',
            self::Unreadable => 'No se pudo leer',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Approve => 'success',
            self::Review => 'warning',
            self::Unreadable => 'gray',
        };
    }
}
