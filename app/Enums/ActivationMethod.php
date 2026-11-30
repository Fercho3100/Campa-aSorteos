<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Cómo se gana una participación. Se define por campaña.
 * Nuevos métodos (QR único, ticket de compra por monto, etc.) se agregan aquí
 * y en App\Actions\Participation\*.
 */
enum ActivationMethod: string implements HasLabel
{
    /** Códigos únicos generados por la plataforma e impresos en el empaque. */
    case PrintedCode = 'printed_code';

    /** El participante digita el número de su factura y sube una foto. */
    case Invoice = 'invoice';

    public function getLabel(): string
    {
        return match ($this) {
            self::PrintedCode => 'Código en empaque',
            self::Invoice => 'Factura de compra (número + foto)',
        };
    }
}
