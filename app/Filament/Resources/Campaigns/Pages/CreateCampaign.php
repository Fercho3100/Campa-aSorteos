<?php

namespace App\Filament\Resources\Campaigns\Pages;

use App\Filament\Resources\Campaigns\CampaignResource;
use App\Landing\TemplateRegistry;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateCampaign extends CreateRecord
{
    protected static string $resource = CampaignResource::class;

    /** Una campaña nueva sin secciones arranca con el contenido de ejemplo de su plantilla. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['content'])) {
            $data['content'] = TemplateRegistry::sampleContent(
                $data['template'] ?? TemplateRegistry::DEFAULT,
                $data['name'],
                Filament::getTenant()?->name ?? '',
                $data['activation_method'] ?? null,
            );
        }

        return $data;
    }
}
