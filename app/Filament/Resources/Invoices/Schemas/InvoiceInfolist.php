<?php

namespace App\Filament\Resources\Invoices\Schemas;

use App\Http\Controllers\Admin\InvoicePhotoController;
use App\Models\Invoice;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class InvoiceInfolist
{
    public static function isPdf(Invoice $invoice): bool
    {
        return Str::lower(pathinfo($invoice->photo_path, PATHINFO_EXTENSION)) === 'pdf';
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Foto de la factura')
                    ->columnSpan(2)
                    ->schema([
                        ImageEntry::make('photo')
                            ->hiddenLabel()
                            ->state(fn (Invoice $record) => InvoicePhotoController::url($record))
                            ->visible(fn (Invoice $record) => ! self::isPdf($record))
                            ->imageHeight('auto')
                            ->extraImgAttributes(['style' => 'max-height:80vh;width:auto;max-width:100%', 'alt' => 'Factura'])
                            ->url(fn (Invoice $record) => InvoicePhotoController::url($record), shouldOpenInNewTab: true),
                        TextEntry::make('pdf')
                            ->hiddenLabel()
                            ->state('Abrir PDF de la factura')
                            ->icon('heroicon-o-document-arrow-down')
                            ->color('primary')
                            ->visible(fn (Invoice $record) => self::isPdf($record))
                            ->url(fn (Invoice $record) => InvoicePhotoController::url($record), shouldOpenInNewTab: true),
                    ]),
                Grid::make(1)
                    ->columnSpan(1)
                    ->schema([
                        Section::make('Factura')->schema([
                            TextEntry::make('status')->label('Estado')->badge(),
                            TextEntry::make('invoice_number')->label('Número')->copyable()->fontFamily('mono'),
                            TextEntry::make('store_name')->label('Comercio')->placeholder('—'),
                            TextEntry::make('purchase_date')->label('Fecha de compra')->date('d/m/Y')->placeholder('—'),
                            TextEntry::make('amount')->label('Monto')->money('CRC')->placeholder('—'),
                            TextEntry::make('created_at')->label('Recibida')->dateTime('d/m/Y H:i', 'America/Costa_Rica'),
                            TextEntry::make('rejection_reason')->label('Motivo del rechazo')->visible(fn ($state) => filled($state)),
                            TextEntry::make('reviewer.name')->label('Revisó')->visible(fn ($state) => filled($state)),
                        ]),
                        Section::make('Lectura automática')
                            ->icon('heroicon-o-eye')
                            ->visible(fn (Invoice $record) => $record->ocr_status !== null)
                            ->headerActions([])
                            ->schema([
                                TextEntry::make('ocr_suggestion')->label('Sugerencia')->hiddenLabel()->badge()->placeholder('Sin sugerencia'),
                                ViewEntry::make('ocr')->hiddenLabel()->view('filament.invoices.ocr'),
                                TextEntry::make('ocr_text')->label('Texto leído')->fontFamily('mono')->size('xs')
                                    ->extraAttributes(['style' => 'white-space:pre-wrap;max-height:16rem;overflow:auto'])
                                    ->visible(fn ($state) => filled($state)),
                            ]),
                        Section::make('Participación')->schema([
                            TextEntry::make('campaign.name')->label('Campaña'),
                            TextEntry::make('participant.full_name')->label('Participante'),
                            TextEntry::make('participant.id_number')->label('Identificación'),
                            TextEntry::make('entry.result')->label('Resultado')->badge(),
                            TextEntry::make('entry.prize.name')->label('Premio')->placeholder('—'),
                            TextEntry::make('entry.award.voucher_code')->label('Comprobante')->placeholder('—'),
                            TextEntry::make('same_photo')
                                ->label('Antifraude')
                                ->state(fn (Invoice $record) => Invoice::where('campaign_id', $record->campaign_id)
                                    ->where('participant_id', $record->participant_id)->count().' factura(s) de esta persona en la campaña'),
                        ]),
                    ]),
            ]);
    }
}
