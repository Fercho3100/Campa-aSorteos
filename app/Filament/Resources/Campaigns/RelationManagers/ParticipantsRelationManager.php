<?php

namespace App\Filament\Resources\Campaigns\RelationManagers;

use App\Filament\Exports\ParticipantExporter;
use Filament\Actions\ExportAction;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ParticipantsRelationManager extends RelationManager
{
    protected static string $relationship = 'participants';

    protected static ?string $title = 'Participantes';

    protected static ?string $modelLabel = 'participante';

    protected static ?string $pluralModelLabel = 'participantes';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('full_name')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('full_name')->label('Nombre')->searchable(),
                TextColumn::make('id_number')->label('Identificación')->searchable(),
                TextColumn::make('email')->label('Correo')->searchable(),
                TextColumn::make('phone')->label('Teléfono')->toggleable(),
                IconColumn::make('marketing_opt_in')->label('Publicidad')->boolean(),
                TextColumn::make('entries_count')->label('Participaciones')->counts('entries')->sortable(),
                TextColumn::make('created_at')->label('Registro')->dateTime('d/m/Y H:i', fn () => $this->getOwnerRecord()->timezone)->sortable(),
            ])
            ->filters([
                TernaryFilter::make('marketing_opt_in')->label('Acepta publicidad'),
                self::dateFilter('created_at', 'Registro'),
            ])
            ->headerActions([
                ExportAction::make()->label('Exportar')->exporter(ParticipantExporter::class),
            ]);
    }

    public static function dateFilter(string $column, string $label): Filter
    {
        return Filter::make($column)
            ->label($label)
            ->schema([
                DatePicker::make('from')->label("{$label} desde"),
                DatePicker::make('until')->label("{$label} hasta"),
            ])
            ->query(fn (Builder $query, array $data) => $query
                ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate($column, '>=', $d))
                ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate($column, '<=', $d)));
    }
}
