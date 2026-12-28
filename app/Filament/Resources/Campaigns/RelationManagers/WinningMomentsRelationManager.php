<?php

namespace App\Filament\Resources\Campaigns\RelationManagers;

use App\Actions\Campaigns\GenerateWinningMoments;
use App\Enums\CampaignMode;
use App\Models\Campaign;
use App\Models\WinningMoment;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class WinningMomentsRelationManager extends RelationManager
{
    protected static string $relationship = 'winningMoments';

    protected static ?string $title = 'Momentos ganadores';

    protected static ?string $modelLabel = 'momento ganador';

    protected static ?string $pluralModelLabel = 'momentos ganadores';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->mode === CampaignMode::WinningMoments;
    }

    public function table(Table $table): Table
    {
        $tz = $this->getOwnerRecord()->timezone;

        return $table
            ->defaultSort('moment_at')
            ->columns([
                TextColumn::make('moment_at')->label('Momento')->dateTime('d/m/Y H:i:s', $tz)->sortable(),
                TextColumn::make('prize.name')->label('Premio'),
                TextColumn::make('claimed_at')->label('Reclamado')->dateTime('d/m/Y H:i:s', $tz)->placeholder('Abierto'),
                TextColumn::make('claimed_by_entry_id')->label('Participación')->prefix('#')->placeholder('—'),
            ])
            ->filters([
                TernaryFilter::make('claimed')->label('Reclamado')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('claimed_at'),
                        false: fn (Builder $query) => $query->whereNull('claimed_at'),
                    ),
            ])
            ->headerActions([
                Action::make('generate')
                    ->label('Generar momentos aleatorios')
                    ->icon('heroicon-o-sparkles')
                    ->authorize(fn () => auth()->user()->can('update', $this->getOwnerRecord()))
                    ->fillForm(fn () => [
                        'from' => $this->getOwnerRecord()->starts_at->max(now()),
                        'to' => $this->getOwnerRecord()->ends_at,
                    ])
                    ->schema([
                        Select::make('prize_id')->label('Premio')
                            ->options(fn () => $this->getOwnerRecord()->prizes()->pluck('name', 'id'))->required(),
                        TextInput::make('count')->label('Cantidad (N)')->numeric()->integer()->minValue(1)->maxValue(10000)->required(),
                        DateTimePicker::make('from')->label('Desde')->timezone($tz)->seconds(false)->required(),
                        DateTimePicker::make('to')->label('Hasta')->timezone($tz)->seconds(false)->after('from')->required(),
                    ])
                    ->action(function (array $data, Action $action, GenerateWinningMoments $generate) {
                        /** @var Campaign $campaign */
                        $campaign = $this->getOwnerRecord();

                        try {
                            $n = $generate->handle(
                                $campaign,
                                $campaign->prizes()->findOrFail($data['prize_id']),
                                (int) $data['count'],
                                CarbonImmutable::parse($data['from'], 'UTC'),
                                CarbonImmutable::parse($data['to'], 'UTC'),
                            );
                        } catch (InvalidArgumentException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                            $action->halt();

                            return;
                        }

                        Notification::make()->success()->title("Se generaron {$n} momentos ganadores")->send();
                    }),
            ])
            ->recordActions([
                // Solo se borra un momento que nadie ganó; uno reclamado es auditoría.
                DeleteAction::make()->visible(fn (WinningMoment $record) => $record->claimed_at === null),
            ]);
    }
}
