<?php

namespace App\Filament\Resources\Invoices\Schemas;

use App\Enums\InvoiceStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('campaign_id')
                    ->relationship('campaign', 'name')
                    ->required(),
                Select::make('participant_id')
                    ->relationship('participant', 'id')
                    ->required(),
                TextInput::make('invoice_number')
                    ->required(),
                TextInput::make('store_name'),
                DatePicker::make('purchase_date'),
                TextInput::make('amount')
                    ->numeric(),
                TextInput::make('photo_path')
                    ->required(),
                TextInput::make('photo_hash')
                    ->required(),
                Select::make('status')
                    ->options(InvoiceStatus::class)
                    ->default('pending')
                    ->required(),
                TextInput::make('rejection_reason'),
                TextInput::make('reviewed_by')
                    ->numeric(),
                DateTimePicker::make('reviewed_at'),
            ]);
    }
}
