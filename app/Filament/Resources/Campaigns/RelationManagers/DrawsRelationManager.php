<?php

namespace App\Filament\Resources\Campaigns\RelationManagers;

use App\Enums\CampaignMode;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Sorteos ejecutados (solo lectura): semilla y resultados para auditoría. */
class DrawsRelationManager extends RelationManager
{
    protected static string $relationship = 'draws';

    protected static ?string $title = 'Sorteos';

    protected static ?string $modelLabel = 'sorteo';

    protected static ?string $pluralModelLabel = 'sorteos';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->mode === CampaignMode::ScheduledDraw;
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            TextEntry::make('executed_at')->label('Ejecutado')->dateTime('d/m/Y H:i:s', fn () => $this->getOwnerRecord()->timezone),
            TextEntry::make('prize.name')->label('Premio'),
            TextEntry::make('eligible_count')->label('Participaciones elegibles'),
            TextEntry::make('seed')->label('Semilla')->copyable()->fontFamily('mono')->columnSpanFull(),
            RepeatableEntry::make('results')->label('Resultado')->columnSpanFull()->columns(4)->schema([
                TextEntry::make('position')->label('Posición'),
                TextEntry::make('entry.participant.full_name')->label('Participante'),
                TextEntry::make('entry_id')->label('Participación')->prefix('#'),
                IconEntry::make('is_alternate')->label('Suplente')->boolean(),
            ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('executed_at', 'desc')
            ->columns([
                TextColumn::make('executed_at')->label('Ejecutado')->dateTime('d/m/Y H:i', fn () => $this->getOwnerRecord()->timezone),
                TextColumn::make('prize.name')->label('Premio'),
                TextColumn::make('winners_count')->label('Ganadores'),
                TextColumn::make('alternates_count')->label('Suplentes'),
                TextColumn::make('eligible_count')->label('Elegibles'),
                TextColumn::make('seed')->label('Semilla')->limit(16)->copyable()->fontFamily('mono'),
            ])
            ->recordActions([ViewAction::make()->modalWidth('4xl')]);
    }
}
