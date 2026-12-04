<?php

namespace App\Filament\Resources\Campaigns\Tables;

use App\Enums\ActivationMethod;
use App\Enums\CampaignMode;
use App\Enums\CampaignStatus;
use App\Models\Campaign;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class CampaignsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Campaña')->searchable()->sortable()
                    ->description(fn (Campaign $record) => $record->custom_domain ?? '/c/'.$record->slug),
                TextColumn::make('status')->label('Estado')->badge()->sortable(),
                TextColumn::make('mode')->label('Modalidad')->badge()->color('gray'),
                TextColumn::make('activation_method')->label('Activación')->badge()->color('gray'),
                TextColumn::make('starts_at')->label('Inicio')->date('d/m/Y')->sortable(),
                TextColumn::make('ends_at')->label('Cierre')->date('d/m/Y')->sortable(),
                TextColumn::make('entries_count')->label('Participaciones')->counts('entries')->numeric()->sortable(),
            ])
            ->defaultSort('starts_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(CampaignStatus::class),
                SelectFilter::make('mode')->label('Modalidad')->options(CampaignMode::class),
                SelectFilter::make('activation_method')->label('Activación')->options(ActivationMethod::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('landing')
                    ->label('Ver landing')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn (Campaign $record) => $record->publicUrl(), shouldOpenInNewTab: true),
                EditAction::make(),
            ]);
    }
}
