<?php

namespace App\Filament\Resources\VerificationRequests\Schemas;

use App\Enums\VerificationStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class VerificationRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('listing_id')
                    ->relationship('listing', 'title')
                    ->required(),
                TextInput::make('user_id')
                    ->required()
                    ->numeric(),
                Select::make('payment_id')
                    ->relationship('payment', 'id'),
                TextInput::make('assigned_verifier_id')
                    ->numeric(),
                Select::make('status')
                    ->options(VerificationStatus::class)
                    ->default('pending_payment')
                    ->required(),
                Textarea::make('checklist')
                    ->columnSpanFull(),
                Textarea::make('documents')
                    ->columnSpanFull(),
                Textarea::make('notes')
                    ->columnSpanFull(),
                Textarea::make('rejection_reason')
                    ->columnSpanFull(),
                DateTimePicker::make('reviewed_at'),
                DateTimePicker::make('verified_from'),
                DateTimePicker::make('verified_until'),
            ]);
    }
}
