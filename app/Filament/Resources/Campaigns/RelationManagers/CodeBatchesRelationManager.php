<?php

namespace App\Filament\Resources\Campaigns\RelationManagers;

use App\Actions\Campaigns\CreateCodeBatch;
use App\Enums\ActivationMethod;
use App\Models\Campaign;
use App\Models\CodeBatch;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CodeBatchesRelationManager extends RelationManager
{
    protected static string $relationship = 'codeBatches';

    protected static ?string $title = 'Lotes de códigos';

    protected static ?string $modelLabel = 'lote';

    protected static ?string $pluralModelLabel = 'lotes';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->activation_method === ActivationMethod::PrintedCode;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')->label('Nombre')->required()->maxLength(120)->placeholder('Imprenta – enero'),
                TextInput::make('quantity')->label('Cantidad de códigos')->numeric()->integer()->minValue(1)->maxValue(5_000_000)->required(),
                TextInput::make('prefix')->label('Prefijo (opcional)')->maxLength(6)->alphaNum(),
                TextInput::make('length')->label('Largo (sin prefijo)')->numeric()->integer()->minValue(6)->maxValue(20)->default(10)->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->poll(fn () => $this->getOwnerRecord()->codeBatches()->whereIn('status', ['pending', 'generating'])->exists() ? '5s' : null)
            ->columns([
                TextColumn::make('name')->label('Lote'),
                TextColumn::make('quantity')->label('Cantidad')->numeric(),
                TextColumn::make('prefix')->label('Prefijo')->placeholder('—'),
                TextColumn::make('status')->label('Estado')->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'pending' => 'En cola', 'generating' => 'Generando', 'ready' => 'Listo', 'failed' => 'Falló', default => $state,
                    })
                    ->color(fn (string $state) => match ($state) {
                        'ready' => 'success', 'failed' => 'danger', default => 'warning',
                    }),
                TextColumn::make('redeemed')->label('Activados')
                    ->state(fn (CodeBatch $record) => $record->codes()->whereNotNull('redeemed_at')->count())->numeric(),
                TextColumn::make('generated_at')->label('Generado')->dateTime('d/m/Y H:i', fn () => $this->getOwnerRecord()->timezone),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Nuevo lote')
                    ->modalDescription('Los códigos se generan en segundo plano. Cuando el lote esté listo vas a poder descargar el CSV para la imprenta.')
                    // La creación pasa por la Action (valida y despacha el job).
                    ->using(function (array $data, CreateCodeBatch $create): Model {
                        /** @var Campaign $campaign */
                        $campaign = $this->getOwnerRecord();

                        return $create->handle($campaign, $data);
                    }),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('Descargar CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->visible(fn (CodeBatch $record) => $record->status === 'ready' && $record->export_path)
                    ->authorize(fn () => auth()->user()->can('update', $this->getOwnerRecord()))
                    ->action(fn (CodeBatch $record) => Storage::disk('local')->download(
                        $record->export_path,
                        "codigos-{$this->getOwnerRecord()->slug}-lote-{$record->id}.csv",
                    )),
            ]);
    }
}
