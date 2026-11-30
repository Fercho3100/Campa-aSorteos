<?php

namespace App\Filament\Resources\Campaigns\RelationManagers;

use App\Models\Prize;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PrizesRelationManager extends RelationManager
{
    protected static string $relationship = 'prizes';

    protected static ?string $title = 'Premios';

    protected static ?string $modelLabel = 'premio';

    protected static ?string $pluralModelLabel = 'premios';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')->label('Nombre')->required()->maxLength(255),
                TextInput::make('total_quantity')
                    ->label('Cantidad total')
                    ->numeric()
                    ->integer()
                    ->required()
                    // awarded_count no se edita nunca aquí (lo mueve el motor con lock);
                    // solo se impide bajar el total por debajo de lo ya asignado.
                    ->minValue(fn (?Prize $record) => max(1, (int) $record?->awarded_count))
                    ->helperText(fn (?Prize $record) => $record ? "Ya asignados: {$record->awarded_count}" : null),
                Textarea::make('description')->label('Descripción')->rows(2)->columnSpanFull(),
                FileUpload::make('image_path')->label('Imagen')->image()->disk('public')->directory('prizes'),
                TextInput::make('sort')->label('Orden')->numeric()->integer()->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                ImageColumn::make('image_path')->label('')->disk('public')->square(),
                TextColumn::make('name')->label('Premio')->searchable(),
                TextColumn::make('total_quantity')->label('Total')->numeric(),
                TextColumn::make('awarded_count')->label('Asignados')->numeric(),
                TextColumn::make('remaining')->label('Disponibles')->state(fn (Prize $record) => $record->remaining())->numeric(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn (Prize $record) => $record->awarded_count === 0 && ! $record->awards()->exists()),
            ]);
    }
}
