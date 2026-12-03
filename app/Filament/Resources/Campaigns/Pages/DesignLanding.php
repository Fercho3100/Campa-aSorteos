<?php

namespace App\Filament\Resources\Campaigns\Pages;

use App\Filament\Resources\Campaigns\CampaignResource;
use App\Filament\Resources\Campaigns\Schemas\CampaignForm;
use App\Landing\LandingDraft;
use App\Models\Campaign;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;

/**
 * Diseñador de la landing: formulario de diseño a la izquierda y vista previa en vivo a la derecha.
 *
 * Cada cambio deja un borrador en caché (LandingDraft) y la vista previa lo muestra sin guardar.
 * Lo público cambia solo al guardar. Solo edita los campos de diseño de la campaña.
 *
 * @property Campaign $record
 */
class DesignLanding extends EditRecord
{
    protected static string $resource = CampaignResource::class;

    protected static ?string $title = 'Diseñar landing';

    protected static ?string $breadcrumb = 'Diseñar landing';

    /** Versión del borrador que muestra la vista previa (cambia con cada edición). */
    public string $previewVersion = '';

    public function getMaxContentWidth(): Width
    {
        return Width::Full;
    }

    public function getTitle(): string
    {
        return 'Diseñar: '.$this->record->name;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components(CampaignForm::landingComponents(designer: true));
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'xl' => 12])->schema([
                Group::make([$this->getFormContentComponent()])
                    // Los campos no son "live". Cada medio segundo se compara el estado del formulario en
                    // el navegador (sirve para cualquier campo, también los anidados en columnas, que
                    // $wire.$watch no detecta) y, si cambió, se envían los cambios: el render actualiza
                    // el borrador y la vista previa se recarga.
                    ->extraAttributes([
                        'x-data' => <<<'JS'
                            {
                                timer: null,
                                last: null,
                                init() {
                                    this.last = JSON.stringify(this.$wire.data)
                                    this.timer = setInterval(() => {
                                        const now = JSON.stringify(this.$wire.data)
                                        if (now === this.last) return
                                        this.last = now
                                        this.$wire.$commit()
                                    }, 500)
                                },
                                destroy() { clearInterval(this.timer) },
                            }
                            JS,
                    ])
                    ->columnSpan(['default' => 1, 'xl' => 5]),
                View::make('filament.campaigns.landing-designer-preview')
                    ->viewData(fn () => [
                        'baseUrl' => route('landing.campaign-preview', [$this->record, 'inicio']),
                        'screensUrl' => route('landing.campaign-preview', [$this->record, '__screen__']),
                        'version' => $this->previewVersion,
                    ])
                    ->columnSpan(['default' => 1, 'xl' => 7]),
            ]),
        ]);
    }

    protected function afterFill(): void
    {
        $this->storeDraft();
    }

    /**
     * Antes de cada render de Livewire (escribir, agregar o mover un bloque, subir una imagen…)
     * se actualiza el borrador; si cambió, la vista previa se recarga.
     * (En dehydrate() sería tarde: los eventos ya se recolectaron.)
     */
    public function rendering(): void
    {
        $this->storeDraft();
    }

    protected function afterSave(): void
    {
        $this->storeDraft();
    }

    private function storeDraft(): void
    {
        $version = LandingDraft::put(auth()->user(), $this->record, $this->data ?? []);

        if ($version !== $this->previewVersion) {
            $this->previewVersion = $version;
            $this->dispatch('landing-draft-updated', version: $version);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('landing')
                ->label('Ver landing publicada')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn () => $this->record->publicUrl(), shouldOpenInNewTab: true),
            Action::make('campaign')
                ->label('Volver a la campaña')
                ->color('gray')
                ->url(fn () => CampaignResource::getUrl('edit', ['record' => $this->record])),
        ];
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->label('Guardar y publicar cambios');
    }

    public function areFormActionsSticky(): bool
    {
        return true;
    }

    protected function getRedirectUrl(): ?string
    {
        return null; // quedarse en el diseñador
    }
}
