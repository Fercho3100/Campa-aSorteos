<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/** Rol de un usuario dentro de una marca (pivote brand_user.role). */
enum BrandRole: string implements HasColor, HasDescription, HasLabel
{
    case Admin = 'admin';
    case Member = 'member';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Member => 'Colaborador',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Admin => 'Todo lo del colaborador, más editar la marca y administrar sus usuarios.',
            self::Member => 'Campañas, facturas, premios y reportes de la marca.',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Admin => 'primary',
            self::Member => 'gray',
        };
    }
}
