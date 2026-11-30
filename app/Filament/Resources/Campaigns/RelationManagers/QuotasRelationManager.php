<?php

namespace App\Filament\Resources\Campaigns\RelationManagers;

use App\Actions\PlanWeeklyQuotas;
use App\Enums\CampaignMode;
use App\Models\Campaign;
use App\Models\PrizeQuota;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Cupos diarios (solo premio inmediato). */
class QuotasRelationManager extends RelationManager
{
    protected static string $relationship = 'quotas';

    protected static ?string $title = 'Cupos';

    protected static ?string $modelLabel = 'cupo';

    protected static ?string $pluralModelLabel = 'cupos';

    private const WEEKDAYS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->mode === CampaignMode::InstantWin;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('prize_id')->label('Premio')
                    ->relationship('prize', 'name', fn (Builder $query) => $query->where('campaign_id', $this->getOwnerRecord()->id))
                    ->required()
                    ->disabledOn('edit'),
                DatePicker::make('date')->label('Día (hora local de la campaña)')->required()->disabledOn('edit'),
                TextInput::make('max_awards')->label('Máximo de premios')->numeric()->integer()->required()
                    ->minValue(fn (?PrizeQuota $record) => max(0, (int) $record?->awarded_count)),
                Grid::make(2)->schema([
                    TimePicker::make('window_start')->label('Franja desde')->seconds(false),
                    TimePicker::make('window_end')->label('Franja hasta')->seconds(false)->after('window_start')
                        ->requiredWith('window_start'),
                ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('date')
            ->columns([
                TextColumn::make('date')->label('Día')->date('D d/m/Y')->sortable(),
                TextColumn::make('prize.name')->label('Premio'),
                TextColumn::make('window')->label('Franja')
                    ->state(fn (PrizeQuota $record) => $record->window_start ? substr($record->window_start, 0, 5).'–'.substr($record->window_end, 0, 5) : 'Todo el día'),
                TextColumn::make('max_awards')->label('Cupo')->numeric(),
                TextColumn::make('awarded_count')->label('Asignados')->numeric(),
            ])
            ->filters([
                SelectFilter::make('prize_id')->label('Premio')->relationship('prize', 'name', fn (Builder $query) => $query->where('campaign_id', $this->getOwnerRecord()->id)),
                Filter::make('upcoming')->label('Desde hoy')->default()
                    ->query(fn (Builder $query) => $query->whereDate('date', '>=', $this->getOwnerRecord()->localNow()->toDateString())),
            ])
            ->headerActions([
                $this->planWeekAction(),
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn (PrizeQuota $record) => $record->awarded_count === 0),
            ]);
    }

    private function planWeekAction(): Action
    {
        $dayFields = collect(self::WEEKDAYS)->map(fn ($label, $iso) => TextInput::make("days.{$iso}")
            ->label($label)->numeric()->integer()->minValue(0)->default(0))->values()->all();

        return Action::make('planWeek')
            ->label('Planificar semana')
            ->icon('heroicon-o-calendar-days')
            ->authorize(fn () => auth()->user()->can('update', $this->getOwnerRecord()))
            ->modalDescription('Crea un cupo por día, de hoy al cierre de la campaña. Reemplaza los cupos futuros de ese premio que todavía no entregaron premios.')
            ->modalWidth('3xl')
            ->schema([
                Select::make('prize_id')->label('Premio')
                    ->options(fn () => $this->getOwnerRecord()->prizes()->pluck('name', 'id'))
                    ->required(),
                Section::make('Máximo de premios por día')->columns(4)->schema($dayFields),
                Section::make('Franja horaria (opcional)')->columns(2)->schema([
                    TimePicker::make('window_start')->label('Desde')->seconds(false),
                    TimePicker::make('window_end')->label('Hasta')->seconds(false)->after('window_start')->requiredWith('window_start'),
                ]),
            ])
            ->action(function (array $data, PlanWeeklyQuotas $plan) {
                /** @var Campaign $campaign */
                $campaign = $this->getOwnerRecord();
                $prize = $campaign->prizes()->findOrFail($data['prize_id']);
                $perWeekday = array_map('intval', $data['days'] ?? []);

                $summary = $plan->handle($campaign, $prize, $perWeekday, $data['window_start'] ?? null, $data['window_end'] ?? null);

                Notification::make()->success()
                    ->title("Se crearon {$summary['days']} cupos diarios ({$summary['total']} premios en total)")
                    ->send();

                if ($summary['exceeds_stock']) {
                    Notification::make()->warning()->persistent()
                        ->title('Los cupos superan el stock del premio')
                        ->body("Los cupos suman {$summary['total']} y quedan {$prize->fresh()->remaining()} unidades de «{$prize->name}». Nunca se entregarán más que el stock: los últimos cupos quedarán sin usar.")
                        ->send();
                }
            });
    }
}
