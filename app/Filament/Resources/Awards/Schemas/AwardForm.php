<?php

namespace App\Filament\Resources\Awards\Schemas;

use App\Enums\AwardStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class AwardForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('campaign_id')
                    ->relationship('campaign', 'name')
                    ->required(),
                Select::make('entry_id')
                    ->relationship('entry', 'id')
                    ->required(),
                Select::make('prize_id')
                    ->relationship('prize', 'name')
                    ->required(),
                Select::make('participant_id')
                    ->relationship('participant', 'id')
                    ->required(),
                TextInput::make('voucher_code')
                    ->required(),
                Select::make('status')
                    ->options(AwardStatus::class)
                    ->default('pending_validation')
                    ->required(),
                DateTimePicker::make('claim_deadline'),
                DateTimePicker::make('validated_at'),
                DateTimePicker::make('delivered_at'),
                TextInput::make('handled_by')
                    ->numeric(),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }
}
