<?php

namespace App\Filament\Resources\Campaigns\RelationManagers;

use App\Actions\Campaigns\PublishCampaignTerms;
use App\Models\Campaign;
use App\Models\CampaignTerm;
use App\Models\Participant;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\RichEditor;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Bases versionadas. No hay editar ni borrar: una versión publicada es lo que
 * aceptaron los participantes. Para cambiarlas se publica una versión nueva.
 */
class TermsRelationManager extends RelationManager
{
    protected static string $relationship = 'terms';

    protected static ?string $title = 'Bases';

    protected static ?string $modelLabel = 'versión de las bases';

    protected static ?string $pluralModelLabel = 'versiones de las bases';

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('version')->label('Versión'),
            TextEntry::make('published_at')->label('Publicada')->dateTime('d/m/Y H:i', fn () => $this->getOwnerRecord()->timezone),
            TextEntry::make('body')->label('Texto')->html()->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('version')
            ->defaultSort('version', 'desc')
            ->columns([
                TextColumn::make('version')->label('Versión')->prefix('v'),
                TextColumn::make('published_at')->label('Publicada')->dateTime('d/m/Y H:i', fn () => $this->getOwnerRecord()->timezone),
                TextColumn::make('body')->label('Texto')->html()->limit(120)->wrap(),
                TextColumn::make('participants_count')
                    ->label('Aceptada por')
                    ->state(fn (CampaignTerm $record) => Participant::where('accepted_terms_id', $record->id)->count())
                    ->suffix(' personas'),
            ])
            ->headerActions([
                Action::make('publish')
                    ->label('Publicar nueva versión')
                    ->icon('heroicon-o-document-plus')
                    ->authorize(fn () => auth()->user()->can('update', $this->getOwnerRecord()))
                    ->modalWidth('5xl')
                    ->modalDescription('Las versiones publicadas no se editan. Quienes se registren desde ahora aceptarán esta versión.')
                    ->fillForm(fn () => ['body' => $this->getOwnerRecord()->currentTerms?->body])
                    ->schema([
                        RichEditor::make('body')->label('Texto de las bases')->required(),
                    ])
                    ->action(function (array $data, PublishCampaignTerms $publish) {
                        /** @var Campaign $campaign */
                        $campaign = $this->getOwnerRecord();
                        $terms = $publish->handle($campaign, $data['body']);

                        Notification::make()->success()->title("Bases v{$terms->version} publicadas")->send();
                    }),
            ])
            ->recordActions([
                ViewAction::make()->modalWidth('5xl'),
            ]);
    }
}
