<?php

namespace App\Filament\Resources\Awards;

use App\Enums\AwardStatus;
use App\Filament\Resources\Awards\Pages\ListAwards;
use App\Filament\Resources\Awards\Tables\AwardsTable;
use App\Models\Award;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/** Comprobantes de premio. Tenancy vía Award::brand() (no hay brand_id directo). */
class AwardResource extends Resource
{
    protected static ?string $model = Award::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?string $recordTitleAttribute = 'voucher_code';

    protected static ?string $slug = 'premios-asignados';

    protected static ?string $modelLabel = 'comprobante';

    protected static ?string $pluralModelLabel = 'comprobantes';

    protected static ?string $navigationLabel = 'Premios asignados';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $n = static::getEloquentQuery()->whereIn('status', [AwardStatus::PendingValidation, AwardStatus::Validated])->count();

        return $n > 0 ? (string) $n : null;
    }

    public static function table(Table $table): Table
    {
        return AwardsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAwards::route('/'),
        ];
    }
}
