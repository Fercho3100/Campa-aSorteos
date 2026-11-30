<?php

namespace App\Filament\Resources\Campaigns\Pages;

use App\Actions\ExecuteDraw;
use App\Enums\CampaignMode;
use App\Filament\Resources\Campaigns\CampaignResource;
use App\Models\Campaign;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\HtmlString;
use InvalidArgumentException;

/** @property Campaign $record */
class EditCampaign extends EditRecord
{
    protected static string $resource = CampaignResource::class;

    /** Las pestañas del formulario y los relation managers (Bases, Premios…) van juntas. */
    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Campaña';
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->executeDrawAction(),
            ActionGroup::make([
                Action::make('previewWin')
                    ->label('Cuando gana')
                    ->url(fn () => route('campaign.game-preview', [$this->record, 'gana']), shouldOpenInNewTab: true),
                Action::make('previewLose')
                    ->label('Cuando no gana')
                    ->url(fn () => route('campaign.game-preview', [$this->record, 'pierde']), shouldOpenInNewTab: true),
            ])
                ->label('Vista previa del juego')
                ->icon('heroicon-o-play-circle')
                ->color('gray')
                ->button(),
            Action::make('landing')
                ->label('Ver landing')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn () => route('campaign.show', $this->record), shouldOpenInNewTab: true),
            DeleteAction::make()->label('Archivar'),
            RestoreAction::make(),
        ];
    }

    private function executeDrawAction(): Action
    {
        return Action::make('executeDraw')
            ->label('Ejecutar sorteo')
            ->icon('heroicon-o-sparkles')
            ->color('warning')
            ->visible(fn () => $this->record->mode === CampaignMode::ScheduledDraw)
            ->authorize('update', $this->record)
            ->requiresConfirmation()
            ->modalHeading('Ejecutar sorteo')
            ->modalDescription('El resultado es definitivo y queda registrado con su semilla para que cualquiera pueda reproducirlo.')
            ->modalSubmitActionLabel('Sortear')
            ->schema([
                Select::make('prize_id')
                    ->label('Premio')
                    ->options(fn () => $this->record->prizes()->get()
                        ->mapWithKeys(fn ($p) => [$p->id => "{$p->name} ({$p->remaining()} disponibles)"]))
                    ->required(),
                TextInput::make('winners')->label('Ganadores')->numeric()->integer()->minValue(1)->default(1)->required(),
                TextInput::make('alternates')->label('Suplentes')->numeric()->integer()->minValue(0)->default(0)->required(),
                Toggle::make('close_remaining')
                    ->label('Cerrar las participaciones restantes como "no salió en el sorteo"')
                    ->helperText('Activalo en el último sorteo de la campaña.'),
            ])
            ->action(function (array $data, Action $action, ExecuteDraw $executeDraw) {
                try {
                    $draw = $executeDraw->handle(
                        $this->record,
                        $this->record->prizes()->findOrFail($data['prize_id']),
                        winners: (int) $data['winners'],
                        alternates: (int) $data['alternates'],
                        by: auth()->user(),
                        closeRemaining: (bool) $data['close_remaining'],
                    );
                } catch (InvalidArgumentException $e) {
                    Notification::make()->danger()->title('No se pudo ejecutar el sorteo')->body($e->getMessage())->send();
                    $action->halt();

                    return;
                }

                $lines = $draw->results()->with('entry.participant')->get()->map(fn ($r) => sprintf(
                    '%d. %s%s',
                    $r->position,
                    e($r->entry->participant->full_name),
                    $r->is_alternate ? ' (suplente)' : '',
                ));

                Notification::make()
                    ->success()
                    ->persistent()
                    ->title("Sorteo ejecutado: {$draw->winners_count} ganador(es) entre {$draw->eligible_count} participaciones")
                    ->body(new HtmlString('<p>Semilla: <code style="word-break:break-all">'.e($draw->seed).'</code></p><p>'.$lines->implode('<br>').'</p>'))
                    ->send();
            });
    }
}
